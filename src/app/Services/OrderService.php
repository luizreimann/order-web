<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\BelowMinimumOrderException;
use App\Exceptions\CouponException;
use App\Exceptions\EmptyCartException;
use App\Exceptions\FulfillmentException;
use App\Exceptions\InsufficientStockException;
use App\Exceptions\SchedulingException;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderCoupon;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Tenant;
use App\Support\CpfCnpj;
use App\Support\Phone;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    private CartService $cart;

    private FulfillmentService $fulfillment;

    private SchedulingService $scheduling;

    private CouponService $coupons;

    public function __construct(
        ?CartService $cart = null,
        ?FulfillmentService $fulfillment = null,
        ?SchedulingService $scheduling = null,
        ?CouponService $coupons = null,
    ) {
        $this->cart = $cart ?? new CartService;
        $this->fulfillment = $fulfillment ?? new FulfillmentService;
        $this->scheduling = $scheduling ?? new SchedulingService;
        $this->coupons = $coupons ?? new CouponService;
    }

    /**
     * Fecha o pedido numa ÚNICA transação: cliente, estoque, número do pedido, pedido e
     * itens. Se qualquer passo falhar (inclusive estoque insuficiente), nada é gravado.
     *
     * `$fulfillment`: `type` (pickup|delivery), `region_id` e `address` (line1, line2, city, state,
     * postal_code). SÓ isso vem do cliente: taxa, mínimo e total são sempre recalculados aqui.
     * `$schedule`: `date` e `option` (`kind`, `start`, `end`). O `label` do cliente não é gravado.
     * Com o agendamento desligado, a data enviada é ignorada.
     * `$couponCodes`: códigos que o chamador leu em `CartService`, na ordem da sessão. Não vêm
     * do array de cliente.
     * `$customerData` traz `name`, `email`, `phone` e `document` (CPF). O documento gravado é o
     * canônico de 11 dígitos. CNPJ, inválido e vazio lançam no campo `customer_document`.
     *
     * @param  array{type?: string|null, region_id?: string|null, address?: array<string, mixed>}  $fulfillment
     * @param  array<string, mixed>  $schedule
     * @param  list<string>  $couponCodes
     *
     * @throws EmptyCartException carrinho sem nada para comprar
     * @throws BelowMinimumOrderException subtotal abaixo do pedido mínimo da loja
     * @throws FulfillmentException tipo não oferecido, bairro ou endereço inválidos
     * @throws SchedulingException dia ausente, fechado, sem vaga ou opção que não está cadastrada
     * @throws CouponException código recusado; nada do pedido fica gravado
     * @throws ValidationException CPF ausente ou que não tem 11 dígitos canônicos; nada é gravado
     * @throws InsufficientStockException produto com `track_inventory` sem saldo
     */
    public function createFromCart(
        Tenant $tenant,
        array $customerData,
        array $cart,
        string $paymentMethod,
        array $paymentMeta = [],
        array $fulfillment = [],
        array $schedule = [],
        array $couponCodes = [],
    ): Order {
        return DB::transaction(function () use ($tenant, $customerData, $cart, $paymentMethod, $paymentMeta, $fulfillment, $schedule, $couponCodes) {
            // ANTES de resolver o cliente (que grava): carrinho sem nada para comprar não vira pedido.
            $lines = $this->resolveCartLines($tenant, $cart);

            if ($lines === []) {
                throw new EmptyCartException;
            }

            $subtotalCents = $this->calculateSubtotal($lines);

            // Retirada/entrega, taxa, mínimo e endereço: validados ANTES de qualquer escrita (cliente,
            // estoque, número do pedido).
            $quote = $this->fulfillment->quote($tenant, $subtotalCents, $fulfillment['type'] ?? null, $fulfillment['region_id'] ?? null);

            if (! $quote->meetsMinimum()) {
                throw new BelowMinimumOrderException($quote->minimumCents, $quote->shortfallCents);
            }

            $address = $quote->type->isDelivery()
                ? $this->fulfillment->validateAddress((array) ($fulfillment['address'] ?? []))
                : [];

            // Dia e opção, ainda antes de qualquer escrita. Desligado não grava dia.
            $products = [];

            foreach ($lines as $line) {
                $products[] = $line['product'];
            }

            $confirmed = $this->scheduling->confirm($tenant, $products, $schedule);

            // Cupom depois do dia e antes de qualquer escrita. Trava as linhas em ordem de id
            // e conta de novo; o lock do produto fica depois, na baixa. A cotação da loja não
            // é mutada: `meta.fulfillment` continua o snapshot de antes do desconto.
            $rawPhone = trim((string) ($customerData['phone'] ?? ''));
            $orderPhone = $rawPhone === '' ? null : $rawPhone;
            $canonicalPhone = Phone::isValid($orderPhone) ? Phone::normalize($orderPhone) : null;
            $lockedCouponIds = $this->lockCouponIdsByCode($tenant, $couponCodes);
            $phoneByCoupon = [];

            foreach ($lockedCouponIds as $couponId) {
                $phoneByCoupon[$couponId] = $canonicalPhone;
            }

            $couponQuote = $this->coupons->quote(
                $tenant,
                $lines,
                $couponCodes,
                $quote->type,
                $quote->feeCents,
                $orderPhone,
                $this->couponUseCounts($tenant->id, $phoneByCoupon),
            );

            if ($couponQuote['rejected'] !== []) {
                $rejected = $couponQuote['rejected'][0];
                throw CouponException::field('coupon', $rejected['message'], $rejected['code']);
            }

            $couponIds = $this->couponIdsByCode($tenant, $couponQuote['coupons']);
            $discountCents = $couponQuote['discount_cents'];
            $chargedFeeCents = $couponQuote['fee_cents'];
            $totalCents = $subtotalCents - $discountCents + $chargedFeeCents;

            // CPF antes de qualquer escrita. CNPJ, inválido e vazio não criam cliente nem pedido.
            $customerDocument = $this->customerDocument($customerData);

            $customer = $this->resolveCustomer($tenant, $customerData);

            // ANTES de Order::create: se faltar estoque falha cedo e o contador de pedidos
            // nem é tocado (e, se fosse, voltaria junto com o rollback).
            $trackedProductIds = $this->reserveStock($tenant, $lines);

            $meta = [
                'payment' => $paymentMeta,
                'fulfillment' => $quote->snapshot(),
            ];
            $scheduledFor = null;
            $scheduledOn = null;

            if ($confirmed !== null) {
                $scheduledFor = $confirmed['scheduled_for'];
                $scheduledOn = $confirmed['scheduled_on'];
                $meta['scheduling'] = $confirmed['snapshot'];
            }

            $order = Order::create([
                'tenant_id' => $tenant->id,
                'customer_id' => $customer->id,
                'status' => OrderStatus::PENDING,
                // Total zero nasce pago: não há o que cobrar. Acima de zero segue unpaid.
                'payment_status' => $totalCents === 0 ? PaymentStatus::PAID : PaymentStatus::UNPAID,
                'payment_method' => $paymentMethod,
                'customer_name' => $customerData['name'] ?? $customer->name,
                'customer_document' => $customerDocument,
                'customer_phone' => $customerData['phone'] ?? $customer->phone,
                'fulfillment_type' => $quote->type,
                'scheduled_for' => $scheduledFor,
                'scheduled_on' => $scheduledOn,
                'subtotal_cents' => $subtotalCents,
                'discount_cents' => $discountCents,
                // Taxa já com frete grátis do cupom. A origem, antes do cupom, fica em `meta.fulfillment`.
                'delivery_fee_cents' => $chargedFeeCents,
                'total_cents' => $totalCents,
                'meta' => $meta,
            ] + $address);

            $this->storeOrderCoupons($tenant, $order, $couponQuote['coupons'], $couponIds, $canonicalPhone);
            $this->createOrderItems($tenant, $order, $lines, $trackedProductIds);

            return $order;
        });
    }

    /**
     * CPF de quem paga, a partir da chave `document` do array de cliente.
     * Não lê `settings.store`. Só grava os 11 dígitos de {@see CpfCnpj::canonical}.
     *
     * @param  array<string, mixed>  $customerData
     *
     * @throws ValidationException campo `customer_document`; a transação não cria pedido
     */
    private function customerDocument(array $customerData): string
    {
        $raw = $customerData['document'] ?? null;
        $canonical = is_string($raw) ? CpfCnpj::canonical($raw) : null;

        if ($canonical === null || strlen($canonical) !== 11) {
            throw ValidationException::withMessages([
                'customer_document' => 'Informe um CPF válido.',
            ]);
        }

        return $canonical;
    }

    /**
     * Resolve o cliente do pedido pelo telefone (formato canônico, {@see Phone}).
     *
     * DECISÃO DE PRODUTO (E3.2b, variante conservadora): o checkout é público, então
     * quem conhecer o telefone de um cliente NÃO pode reescrever os dados dele. Ao
     * encontrar um cliente existente, só PREENCHEMOS campos vazios (nome/e-mail);
     * nome, e-mail e telefone já preenchidos nunca são sobrescritos aqui (o cliente
     * edita o próprio perfil em `Account/Profile`, e o admin em `Admin/Customers`).
     * O pedido guarda o snapshot informado (`customer_name`/`customer_phone`).
     *
     * Telefone vazio ou inválido não identifica ninguém: cria um cliente sem telefone
     * (nunca agrupa pedidos de pessoas diferentes sob um número lixo).
     */
    public function resolveCustomer(Tenant $tenant, array $customerData): Customer
    {
        $name = trim((string) ($customerData['name'] ?? ''));
        $email = trim((string) ($customerData['email'] ?? ''));
        $rawPhone = trim((string) ($customerData['phone'] ?? ''));
        $phone = Phone::isValid($rawPhone) ? Phone::normalize($rawPhone) : null;

        $attributes = [
            'name' => $name,
            'email' => $email,
            'is_active' => true,
            'meta' => [],
        ];

        if ($phone === null) {
            return Customer::create(array_merge($attributes, ['tenant_id' => $tenant->id, 'phone' => null]));
        }

        $customer = Customer::firstOrCreateByPhone($tenant->id, $phone, $attributes);

        if ($customer->wasRecentlyCreated) {
            return $customer;
        }

        // Cliente existente: preenche apenas o que está vazio.
        if ($name !== '' && blank($customer->name)) {
            $customer->name = $name;
        }
        if ($email !== '' && blank($customer->email)) {
            $customer->email = $email;
        }
        if ($customer->isDirty()) {
            $customer->save();
        }

        return $customer;
    }

    /**
     * Linhas do carrinho — delega ao {@see CartService} (única fonte de verdade).
     *
     * @param  array<mixed>  $cart
     * @return list<array{product_id: string, product: Product, qty: int, unit_cents: int, total_cents: int, available: int|null}>
     */
    public function resolveCartLines(Tenant $tenant, array $cart): array
    {
        return $this->cart->resolveLines($tenant, $cart);
    }

    /**
     * @param  list<array{total_cents: int}>  $lines
     */
    public function calculateSubtotal(array $lines): int
    {
        return $this->cart->subtotalCents($lines);
    }

    /**
     * Valida e baixa o estoque dos produtos com `track_inventory = true`.
     * Deve rodar DENTRO da transação do pedido.
     *
     * - quantidades de linhas repetidas do mesmo produto são SOMADAS antes de validar;
     * - os produtos são travados num único `SELECT ... FOR UPDATE ORDER BY id`: a ordem
     *   estável impede deadlock entre pedidos concorrentes com produtos em comum;
     * - o saldo é lido da linha TRAVADA (valor commitado mais recente), não do model
     *   carregado antes — é isso que impede a venda dupla do último item;
     * - produto com `track_inventory = false` não é validado nem travado.
     *
     * @param  list<array{product: Product, qty: int}>  $lines
     * @return array<string, true> ids dos produtos que tiveram baixa
     *
     * @throws InsufficientStockException
     */
    protected function reserveStock(Tenant $tenant, array $lines): array
    {
        $needed = [];
        foreach ($lines as $line) {
            if ($line['product']->track_inventory) {
                $id = $line['product']->id;
                $needed[$id] = ($needed[$id] ?? 0) + $line['qty'];
            }
        }

        if ($needed === []) {
            return [];
        }

        $locked = Product::query()
            ->forTenant($tenant->id)
            ->whereIn('id', array_keys($needed))
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        $reserved = [];

        foreach ($needed as $productId => $qty) {
            /** @var Product|null $product */
            $product = $locked->get($productId);

            if ($product === null) {
                // Excluído entre a leitura do carrinho e o lock: não há o que vender.
                $name = collect($lines)->first(fn ($l) => $l['product']->id === $productId)['product']->name;

                throw new InsufficientStockException($productId, $name, $qty, 0);
            }

            if (! $product->track_inventory) {
                continue; // controle desligado no meio do caminho: vira "sob encomenda"
            }

            $available = (int) $product->stock_quantity;

            if ($available < $qty) {
                throw new InsufficientStockException($productId, $product->name, $qty, max(0, $available));
            }

            $reserved[$productId] = true;
        }

        foreach ($reserved as $productId => $_) {
            Product::query()
                ->forTenant($tenant->id)
                ->whereKey($productId)
                ->update(['stock_quantity' => (int) $locked->get($productId)->stock_quantity - $needed[$productId]]);
        }

        return $reserved;
    }

    /**
     * Atualiza status/pagamento do pedido e mantém o estoque coerente, tudo numa transação.
     *
     * - Entrar em `cancelled`: devolve ao estoque o que o pedido baixou (uma única vez).
     * - Sair de `cancelled` (reativar): baixa de novo; sem saldo, lança e NADA muda.
     * - Salvar `cancelled` de novo não faz nada no estoque (idempotente).
     *
     * A linha do pedido é travada e relida: duas telas de admin abertas com o mesmo
     * pedido não conseguem devolver o estoque duas vezes (a 2ª já enxerga `cancelled`).
     *
     * Com `scheduled_on`, entrar ou sair de `cancelled` toma o lock da vaga. Reabrir
     * no limite lança antes do estoque e antes do `save`. Sem dia, a vaga não entra.
     *
     * Ao sair de `cancelled`, depois do lock do pedido e antes do estoque, trava os
     * cupons que ainda têm `coupon_id`, em ordem de id. A contagem não inclui este
     * pedido cancelado. No limite do cupom ou do telefone, lança no campo `status`
     * e nada muda. `coupon_id` null não bloqueia. Não refaz vigência, rascunho,
     * gasto, oferta, produto, categoria nem telefone: o desconto gravado fica.
     *
     * O aviso de status sai daqui, depois do commit, com `sender=tenant`. Falha não desfaz o status.
     *
     * @throws CouponException ao reabrir acima do limite do cupom ou do telefone
     * @throws SchedulingException ao reabrir um dia que já está no limite
     * @throws InsufficientStockException ao reativar sem saldo
     */
    public function updateOrder(Order $order, OrderStatus $status, PaymentStatus $paymentStatus, ?string $paymentMethod): Order
    {
        return DB::transaction(function () use ($order, $status, $paymentStatus, $paymentMethod) {
            $current = Order::query()
                ->forTenant($order->tenant_id)
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            $previous = $current->status;
            $wasCancelled = $current->status === OrderStatus::CANCELLED;
            $willBeCancelled = $status === OrderStatus::CANCELLED;
            $scheduledOn = $current->scheduled_on?->toDateString();

            if ($scheduledOn !== null && $wasCancelled !== $willBeCancelled) {
                $this->scheduling->lockCancelledTransition(
                    Tenant::query()->findOrFail($current->tenant_id),
                    $scheduledOn,
                    $wasCancelled && ! $willBeCancelled,
                );
            }

            if ($wasCancelled && ! $willBeCancelled) {
                $this->guardCouponLimitsOnReopen($current);
            }

            if (! $wasCancelled && $willBeCancelled) {
                $this->releaseStock($current);
            } elseif ($wasCancelled && ! $willBeCancelled) {
                $this->reacquireStock($current);
            }

            $current->status = $status;
            $current->payment_status = $paymentStatus;
            $current->payment_method = $paymentMethod;
            $current->save();

            if ($previous !== $status && in_array($status, [OrderStatus::CONFIRMED, OrderStatus::DONE, OrderStatus::CANCELLED], true)) {
                DB::afterCommit(function () use ($current, $status) {
                    app(WhatsAppNotifier::class)->notifyStatus($current, $status);
                });
            }

            return $order->refresh();
        });
    }

    /**
     * Itens do pedido que baixaram estoque, agrupados por produto (ordenados por id).
     *
     * @return Collection<int|string, Collection<int, OrderItem>>
     */
    private function stockItemsByProduct(Order $order, bool $released): Collection
    {
        return OrderItem::query()
            ->forTenant($order->tenant_id)
            ->where('order_id', $order->id)
            ->whereNotNull('product_id')
            ->where('stock_deducted_quantity', '>', 0)
            ->when($released, fn ($q) => $q->whereNotNull('stock_released_at'), fn ($q) => $q->whereNull('stock_released_at'))
            ->get()
            ->toBase()
            ->groupBy('product_id')
            ->sortKeys();
    }

    private function releaseStock(Order $order): void
    {
        foreach ($this->stockItemsByProduct($order, released: false) as $productId => $items) {
            // Só devolve se o produto ainda controla estoque (e não, se foi desligado/excluído).
            Product::query()
                ->forTenant($order->tenant_id)
                ->whereKey($productId)
                ->where('track_inventory', true)
                ->update(['stock_quantity' => DB::raw('stock_quantity + '.(int) $items->sum('stock_deducted_quantity'))]);

            OrderItem::query()
                ->forTenant($order->tenant_id)
                ->whereIn('id', $items->pluck('id'))
                ->update(['stock_released_at' => now()]);
        }
    }

    private function reacquireStock(Order $order): void
    {
        $groups = $this->stockItemsByProduct($order, released: true);

        if ($groups->isEmpty()) {
            return;
        }

        $locked = Product::query()
            ->forTenant($order->tenant_id)
            ->whereIn('id', $groups->keys()->all())
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        foreach ($groups as $productId => $items) {
            /** @var Product|null $product */
            $product = $locked->get($productId);

            if ($product === null || ! $product->track_inventory) {
                continue; // sem controle hoje: nada a rebaixar (a marca de devolução fica)
            }

            $qty = (int) $items->sum('stock_deducted_quantity');

            if ((int) $product->stock_quantity < $qty) {
                throw new InsufficientStockException($productId, $product->name, $qty, max(0, (int) $product->stock_quantity));
            }

            Product::query()
                ->forTenant($order->tenant_id)
                ->whereKey($productId)
                ->update(['stock_quantity' => (int) $product->stock_quantity - $qty]);

            OrderItem::query()
                ->forTenant($order->tenant_id)
                ->whereIn('id', $items->pluck('id'))
                ->update(['stock_released_at' => null]);
        }
    }

    /**
     * Trava os cupons dos códigos, em ordem de id, para a contagem do limite caber
     * na mesma transação do pedido. Quem não existe não trava: a cotação recusa.
     *
     * @param  list<string>  $codes
     * @return list<string>
     */
    private function lockCouponIdsByCode(Tenant $tenant, array $codes): array
    {
        $codes = $this->normalizedCouponCodes($codes);

        if ($codes === []) {
            return [];
        }

        $ids = [];

        foreach (Coupon::query()
            ->forTenant($tenant->id)
            ->whereIn('code', $codes)
            ->orderBy('id')
            ->lockForUpdate()
            ->pluck('id') as $id) {
            $ids[] = (string) $id;
        }

        return $ids;
    }

    /**
     * @param  list<string>  $codes
     * @return list<string>
     */
    private function normalizedCouponCodes(array $codes): array
    {
        $normalized = [];

        foreach ($codes as $code) {
            $code = strtoupper(trim($code));

            if ($code !== '') {
                $normalized[$code] = $code;
            }
        }

        return array_values($normalized);
    }

    /**
     * Pedidos não cancelados, por id do cupom. Chame depois do `lockForUpdate`.
     * `uses` é o total; `phone` é o daquele telefone canônico, se houver.
     *
     * @param  array<string, string|null>  $phoneByCouponId
     * @return array<string, array{uses: int, phone: int}>
     */
    private function couponUseCounts(string $tenantId, array $phoneByCouponId): array
    {
        if ($phoneByCouponId === []) {
            return [];
        }

        $lines = OrderCoupon::query()
            ->forTenant($tenantId)
            ->whereIn('coupon_id', array_keys($phoneByCouponId))
            ->whereHas('order', fn ($query) => $query->where('status', '!=', OrderStatus::CANCELLED->value))
            ->get(['coupon_id', 'customer_phone']);

        $usages = [];

        foreach ($lines as $line) {
            $id = $line->coupon_id;

            if (! is_string($id) || $id === '' || ! array_key_exists($id, $phoneByCouponId)) {
                continue;
            }

            $uses = ($usages[$id]['uses'] ?? 0) + 1;
            $phoneUses = $usages[$id]['phone'] ?? 0;
            $phone = $phoneByCouponId[$id];

            if ($phone !== null && $line->customer_phone === $phone) {
                $phoneUses++;
            }

            $usages[$id] = ['uses' => $uses, 'phone' => $phoneUses];
        }

        return $usages;
    }

    /**
     * Reabrir só cabe se o limite do cupom e o daquele telefone ainda comportam
     * este pedido. Cupom já apagado (`coupon_id` null) não entra.
     *
     * @throws CouponException
     */
    private function guardCouponLimitsOnReopen(Order $order): void
    {
        $lines = OrderCoupon::query()
            ->forTenant($order->tenant_id)
            ->where('order_id', $order->id)
            ->whereNotNull('coupon_id')
            ->get(['coupon_id', 'customer_phone']);

        /** @var array<string, string|null> $phoneByCoupon */
        $phoneByCoupon = [];

        foreach ($lines as $line) {
            $id = $line->coupon_id;

            if (! is_string($id) || $id === '') {
                continue;
            }

            $stored = $line->customer_phone;
            $phoneByCoupon[$id] = is_string($stored) && $stored !== '' ? $stored : null;
        }

        if ($phoneByCoupon === []) {
            return;
        }

        $coupons = Coupon::query()
            ->forTenant($order->tenant_id)
            ->whereIn('id', array_keys($phoneByCoupon))
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        $counts = $this->couponUseCounts($order->tenant_id, $phoneByCoupon);

        foreach ($coupons as $coupon) {
            $id = (string) $coupon->id;
            $message = $this->coupons->limitMessage($coupon, $counts[$id] ?? ['uses' => 0, 'phone' => 0]);

            if ($message !== null) {
                throw CouponException::field('status', $message);
            }
        }
    }

    /**
     * @param  list<array{code: string, discount_cents: int, free_shipping: bool}>  $accepted
     * @return array<string, string>
     *
     * @throws CouponException o código aceito não está mais na loja
     */
    private function couponIdsByCode(Tenant $tenant, array $accepted): array
    {
        if ($accepted === []) {
            return [];
        }

        $codes = [];

        foreach ($accepted as $row) {
            $codes[] = $row['code'];
        }

        $ids = Coupon::query()
            ->forTenant($tenant->id)
            ->whereIn('code', array_values(array_unique($codes)))
            ->pluck('id', 'code');

        $map = [];

        foreach ($codes as $code) {
            $id = $ids->get($code);

            if (! is_string($id) || $id === '') {
                throw CouponException::field('coupon', 'não encontrado', $code);
            }

            $map[$code] = $id;
        }

        return $map;
    }

    /**
     * @param  list<array{code: string, discount_cents: int, free_shipping: bool}>  $accepted
     * @param  array<string, string>  $couponIds
     */
    private function storeOrderCoupons(Tenant $tenant, Order $order, array $accepted, array $couponIds, ?string $phone): void
    {
        foreach ($accepted as $position => $row) {
            OrderCoupon::create([
                'tenant_id' => $tenant->id,
                'order_id' => $order->id,
                'coupon_id' => $couponIds[$row['code']],
                'code' => $row['code'],
                'discount_cents' => $row['discount_cents'],
                'free_shipping' => $row['free_shipping'],
                'customer_phone' => $phone,
                'position' => $position,
            ]);
        }
    }

    /**
     * @param  array<string, true>  $trackedProductIds
     */
    protected function createOrderItems(Tenant $tenant, Order $order, array $lines, array $trackedProductIds = []): void
    {
        foreach ($lines as $line) {
            /** @var Product $product */
            $product = $line['product'];

            OrderItem::create([
                'tenant_id' => $tenant->id,
                'order_id' => $order->id,
                'product_id' => $product->id,
                'name' => $product->name,
                'sku' => $product->sku,
                'quantity' => $line['qty'],
                'stock_deducted_quantity' => isset($trackedProductIds[$product->id]) ? $line['qty'] : 0,
                'unit_price_cents' => $line['unit_cents'],
                'total_cents' => $line['total_cents'],
                'notes' => null,
                'meta' => [],
            ]);
        }
    }
}
