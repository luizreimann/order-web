<?php

namespace App\Services;

use App\Enums\FulfillmentType;
use App\Enums\OrderStatus;
use App\Exceptions\CartStockLimitException;
use App\Models\Coupon;
use App\Models\OrderCoupon;
use App\Models\Product;
use App\Models\Tenant;
use App\Support\Phone;
use Illuminate\Support\Str;

/**
 * ÚNICA fonte de verdade do carrinho (ARC-008).
 *
 * - Armazenamento: sessão, chave `cart.{tenant_id}`, lista de `{product_id, qty}`.
 *   Códigos aplicados: `cart.coupons.{tenant_id}`, maiúsculas, na ordem.
 *   Preço, nome e estoque são SEMPRE lidos do banco. `clear()` esquece as duas.
 * - Linha resolvida ({@see resolveLines()}): só entram produtos do tenant, ativos e
 *   não excluídos. Produto inexistente, inativo, excluído ou de outro tenant é
 *   descartado (nunca precificado).
 * - Totais em centavos, calculados aqui; o total NUNCA vem do frontend e o
 *   `OrderService::createFromCart` o recalcula no servidor com esta mesma lógica.
 * - Estoque: com `track_inventory`, `add`/`increment` não passam do saldo
 *   ({@see CartStockLimitException}). Sem controle, não há limite.
 *
 * Forma de uma linha resolvida:
 * `array{product_id: string, product: Product, qty: int, unit_cents: int, total_cents: int, available: int|null}`
 * (`available` null = sem controle de estoque / sob encomenda).
 *
 * Não confie em estado de componente Livewire (`public` é editável pelo cliente): toda
 * operação aqui parte da sessão e do banco.
 */
class CartService
{
    /**
     * Sem recebimento escolhido, a cotação é entrega com taxa maior que zero.
     * Assim um cupom só de frete grátis pode ficar na sessão. Não é a taxa da loja.
     */
    public const UNCHOSEN_DELIVERY_FEE_CENTS = 1;

    public static function sessionKey(Tenant|string $tenant): string
    {
        return 'cart.'.($tenant instanceof Tenant ? $tenant->id : $tenant);
    }

    public static function couponsKey(Tenant|string $tenant): string
    {
        return 'cart.coupons.'.($tenant instanceof Tenant ? $tenant->id : $tenant);
    }

    // ------------------------------------------------------------------ leitura

    /**
     * Itens da sessão, saneados: `product_id` UUID e `qty` inteiro >= 1.
     *
     * @return list<array{product_id: string, qty: int}>
     */
    public function items(Tenant $tenant): array
    {
        return $this->sanitize(session()->get(self::sessionKey($tenant), []));
    }

    /**
     * Códigos aplicados, na ordem. Carrinho e checkout leem esta chave.
     *
     * @return list<string>
     */
    public function coupons(Tenant $tenant): array
    {
        $raw = session()->get(self::couponsKey($tenant), []);

        if (! is_array($raw)) {
            return [];
        }

        $codes = [];

        foreach ($raw as $code) {
            if (! is_string($code)) {
                continue;
            }

            $code = strtoupper(trim($code));

            if ($code === '') {
                continue;
            }

            $codes[] = $code;
        }

        return $codes;
    }

    /**
     * Linhas do carrinho da sessão.
     *
     * @return list<array{product_id: string, product: Product, qty: int, unit_cents: int, total_cents: int, available: int|null}>
     */
    public function lines(Tenant $tenant): array
    {
        return $this->resolveLines($tenant, $this->items($tenant));
    }

    /**
     * Resolve itens arbitrários (ex.: o carrinho recebido por `OrderService::createFromCart`).
     * Uma única consulta; a ordem dos itens é preservada.
     *
     * @param  array<mixed>  $items
     * @return list<array{product_id: string, product: Product, qty: int, unit_cents: int, total_cents: int, available: int|null}>
     */
    public function resolveLines(Tenant $tenant, array $items): array
    {
        $items = $this->sanitize($items);

        if ($items === []) {
            return [];
        }

        $products = Product::query()
            ->forTenant($tenant->id)
            ->active()
            ->whereIn('id', array_values(array_unique(array_column($items, 'product_id'))))
            ->get()
            ->keyBy('id');

        $lines = [];

        foreach ($items as $item) {
            $product = $products->get($item['product_id']);

            if (! $product instanceof Product) {
                continue;
            }

            $unitCents = (int) $product->price_cents;

            $lines[] = [
                'product_id' => $product->id,
                'product' => $product,
                'qty' => $item['qty'],
                'unit_cents' => $unitCents,
                'total_cents' => $unitCents * $item['qty'],
                'available' => $product->availableQuantity(),
            ];
        }

        return $lines;
    }

    /**
     * @param  list<array{total_cents: int}>  $lines
     */
    public function subtotalCents(array $lines): int
    {
        return (int) array_sum(array_column($lines, 'total_cents'));
    }

    /**
     * Total a pagar em centavos. Hoje igual ao subtotal (sem frete/desconto no carrinho);
     * existe para que ninguém some linhas por conta própria.
     *
     * @param  list<array{total_cents: int}>  $lines
     */
    public function totalCents(array $lines): int
    {
        return $this->subtotalCents($lines);
    }

    /**
     * Quantidade de linhas VÁLIDAS (badge do header). Produto inativo/excluído não conta.
     */
    public function count(Tenant $tenant): int
    {
        return count($this->lines($tenant));
    }

    // ------------------------------------------------------------------ escrita

    /**
     * Adiciona `$qty` do produto, somando à linha existente.
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException produto inexistente, inativo ou de outro tenant
     * @throws CartStockLimitException
     */
    public function add(Tenant $tenant, string $productId, int $qty = 1): void
    {
        $qty = max(1, $qty);

        $product = $this->activeProduct($tenant, $productId);
        $items = $this->items($tenant);

        $available = $product->availableQuantity();

        if ($available !== null) {
            $inCart = $this->quantityInCart($items, $product->id);

            if ($available <= 0) {
                throw new CartStockLimitException('Produto esgotado.', $product->id, 0);
            }

            if ($inCart + $qty > $available) {
                $remaining = max(0, $available - $inCart);

                throw new CartStockLimitException(
                    $remaining === 0
                        ? "Você já tem todas as {$available} unidade(s) disponíveis no carrinho."
                        : "Só é possível adicionar mais {$remaining} unidade(s) deste produto.",
                    $product->id,
                    $available,
                );
            }
        }

        $found = false;
        foreach ($items as &$item) {
            if ($item['product_id'] === $product->id) {
                $item['qty'] += $qty;
                $found = true;
                break;
            }
        }
        unset($item);

        if (! $found) {
            $items[] = ['product_id' => $product->id, 'qty' => $qty];
        }

        $this->store($tenant, $items);
    }

    /**
     * +1 numa linha existente, limitado ao estoque (lido do banco, não do estado do componente).
     * Produto que não está mais disponível (inativo/excluído) ou fora do carrinho: não faz nada.
     *
     * @throws CartStockLimitException
     */
    public function increment(Tenant $tenant, string $productId): void
    {
        $items = $this->items($tenant);

        if ($this->quantityInCart($items, $productId) === 0) {
            return;
        }

        $product = Product::query()->forTenant($tenant->id)->active()->whereKey($productId)->first();

        if (! $product instanceof Product) {
            return;
        }

        $available = $product->availableQuantity();

        foreach ($items as &$item) {
            if ($item['product_id'] === $productId) {
                $next = $item['qty'] + 1;

                if ($available !== null && $next > $available) {
                    throw new CartStockLimitException(
                        "Só temos {$available} unidade(s) de \"{$product->name}\" disponíveis.",
                        $productId,
                        $available,
                    );
                }

                $item['qty'] = $next;
                break;
            }
        }
        unset($item);

        $this->store($tenant, $items);
    }

    /**
     * -1 numa linha existente, no mínimo 1 (para remover use {@see remove()}).
     */
    public function decrement(Tenant $tenant, string $productId): void
    {
        $items = $this->items($tenant);

        foreach ($items as &$item) {
            if ($item['product_id'] === $productId) {
                $item['qty'] = max(1, $item['qty'] - 1);
                break;
            }
        }
        unset($item);

        $this->store($tenant, $items);
    }

    public function remove(Tenant $tenant, string $productId): void
    {
        $this->store($tenant, array_values(array_filter(
            $this->items($tenant),
            fn (array $item) => $item['product_id'] !== $productId
        )));
    }

    /**
     * Usos não cancelados dos códigos, para a cotação da tela. Sem lock.
     * Com telefone, `phone` é a contagem daquele número canônico.
     *
     * @param  list<string>  $codes
     * @return array<string, array{uses: int, phone: int}>
     */
    public function couponUsages(Tenant $tenant, array $codes, ?string $phone = null): array
    {
        return $this->usages($tenant, $codes, $phone);
    }

    /**
     * Recusado: não grava e devolve a mensagem da cotação. Aceito: entra no fim.
     * O mesmo código não duplica. Sem recebimento, cota entrega com taxa > 0.
     * O telefone é o do chamador (o do pedido, no checkout); sem ele, null.
     */
    public function applyCoupon(Tenant $tenant, string $code, ?string $phone = null): ?string
    {
        $code = strtoupper(trim($code));
        $codes = $this->coupons($tenant);

        if (in_array($code, $codes, true)) {
            return null;
        }

        $candidate = [...$codes, $code];
        $quote = (new CouponService)->quote(
            $tenant,
            $this->lines($tenant),
            $candidate,
            FulfillmentType::Delivery,
            self::UNCHOSEN_DELIVERY_FEE_CENTS,
            $phone,
            $this->usages($tenant, $candidate, $phone),
        );

        foreach ($quote['rejected'] as $rejected) {
            if ($rejected['code'] === $code) {
                return $rejected['message'];
            }
        }

        foreach ($quote['coupons'] as $accepted) {
            if ($accepted['code'] !== $code) {
                continue;
            }

            $codes[] = $accepted['code'];
            $this->storeCoupons($tenant, $codes);

            return null;
        }

        return 'não altera este pedido';
    }

    public function removeCoupon(Tenant $tenant, string $code): void
    {
        $code = strtoupper(trim($code));
        $codes = $this->coupons($tenant);
        $remaining = array_values(array_filter(
            $codes,
            fn (string $current): bool => $current !== $code,
        ));

        if ($remaining === $codes) {
            return;
        }

        $this->storeCoupons($tenant, $remaining);
    }

    public function clear(Tenant $tenant): void
    {
        session()->forget([
            self::sessionKey($tenant),
            self::couponsKey($tenant),
        ]);
    }

    // ------------------------------------------------------------------ internos

    /**
     * @param  list<array{product_id: string, qty: int}>  $items
     */
    private function store(Tenant $tenant, array $items): void
    {
        session()->put(self::sessionKey($tenant), $items);
    }

    /**
     * @param  list<string>  $codes
     */
    private function storeCoupons(Tenant $tenant, array $codes): void
    {
        session()->put(self::couponsKey($tenant), $codes);
    }

    /**
     * Pedidos não cancelados, por id do cupom. Sem lock: a trava é a do pedido.
     * `phone` conta o telefone canônico passado, ou fica 0.
     *
     * @param  list<string>  $codes
     * @return array<string, array{uses: int, phone: int}>
     */
    private function usages(Tenant $tenant, array $codes, ?string $phone = null): array
    {
        if ($codes === []) {
            return [];
        }

        $ids = Coupon::query()
            ->forTenant($tenant->id)
            ->whereIn('code', $codes)
            ->pluck('id');

        if ($ids->isEmpty()) {
            return [];
        }

        $lines = OrderCoupon::query()
            ->forTenant($tenant->id)
            ->whereIn('coupon_id', $ids->all())
            ->whereHas('order', fn ($query) => $query->where('status', '!=', OrderStatus::CANCELLED->value))
            ->get(['coupon_id', 'customer_phone']);

        $canonical = Phone::isValid($phone) ? Phone::normalize($phone) : null;
        $usages = [];

        foreach ($lines as $line) {
            $id = $line->coupon_id;

            if (! is_string($id) || $id === '') {
                continue;
            }

            $uses = ($usages[$id]['uses'] ?? 0) + 1;
            $phoneUses = $usages[$id]['phone'] ?? 0;

            if ($canonical !== null && $line->customer_phone === $canonical) {
                $phoneUses++;
            }

            $usages[$id] = ['uses' => $uses, 'phone' => $phoneUses];
        }

        return $usages;
    }

    /**
     * @param  list<array{product_id: string, qty: int}>  $items
     */
    private function quantityInCart(array $items, string $productId): int
    {
        return (int) array_sum(array_map(
            fn (array $item) => $item['product_id'] === $productId ? $item['qty'] : 0,
            $items
        ));
    }

    private function activeProduct(Tenant $tenant, string $productId): Product
    {
        return Product::query()
            ->forTenant($tenant->id)
            ->active()
            ->whereKey($productId)
            ->firstOrFail();
    }

    /**
     * Descarta o que não é item válido: sem `product_id` UUID (a coluna é uuid no
     * PostgreSQL; outro valor estouraria na consulta) ou com `qty` < 1.
     *
     * @return list<array{product_id: string, qty: int}>
     */
    private function sanitize(mixed $raw): array
    {
        if (! is_array($raw)) {
            return [];
        }

        $items = [];

        foreach ($raw as $line) {
            if (! is_array($line)) {
                continue;
            }

            $productId = strtolower((string) ($line['product_id'] ?? ''));
            $qty = (int) ($line['qty'] ?? 0);

            if (! Str::isUuid($productId) || $qty < 1) {
                continue;
            }

            $items[] = ['product_id' => $productId, 'qty' => $qty];
        }

        return $items;
    }
}
