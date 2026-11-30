<?php

namespace App\Services;

use App\Enums\CouponDiscountType;
use App\Enums\CouponStatus;
use App\Enums\FulfillmentType;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\Tenant;
use App\Support\Phone;
use Carbon\Carbon;

/**
 * Código do cupom ({@see self::generateCode()} não grava) e a cotação do desconto.
 */
class CouponService
{
    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';

    private const LENGTH = 6;

    /**
     * Sorteia 6 caracteres de A–Z e 0–9. Se já existe na loja, sorteia outro. Não grava.
     *
     * @param  null|callable(): string  $generator
     */
    public function generateCode(Tenant $tenant, ?callable $generator = null): string
    {
        $draw = $generator ?? $this->draw(...);

        do {
            $code = strtoupper($draw());
        } while (Coupon::query()->forTenant($tenant->id)->where('code', $code)->exists());

        return $code;
    }

    /**
     * Desconto dos códigos, na ordem, sobre o preço de venda vezes a quantidade.
     * Cada cupom usa o preço original. A soma não passa do subtotal: o excedente
     * sai do último. Desconto zero que não zera entrega ainda maior que zero não
     * entra, e os anteriores ficam como estavam.
     *
     * Rascunho, vencido, gasto, oferta, telefone e uso já contado recusam antes
     * dessa conta. `$usages` chega pronto, por id do cupom; esta cotação não lê
     * pedido e não trava linha.
     *
     * @param  list<array{product: Product, qty: int}>  $lines
     * @param  list<string>  $codes
     * @param  array<string, array{uses?: int, phone?: int}>  $usages  por id: `uses` do cupom, `phone` daquele telefone
     * @return array{
     *     subtotal_cents: int,
     *     discount_cents: int,
     *     fee_cents: int,
     *     total_cents: int,
     *     coupons: list<array{code: string, discount_cents: int, free_shipping: bool}>,
     *     rejected: list<array{code: string, message: string}>
     * }
     */
    public function quote(
        Tenant $tenant,
        array $lines,
        array $codes,
        FulfillmentType $type,
        int $feeCents,
        ?string $phone = null,
        array $usages = [],
    ): array {
        $subtotalCents = $this->subtotalCents($lines);
        $hasSaleItem = $this->hasSaleItem($lines);
        $today = Carbon::now((new SchedulingService)->timezone($tenant))->toDateString();
        $normalized = [];

        foreach ($codes as $code) {
            $normalized[] = $this->normalizeCode($code);
        }

        $coupons = Coupon::query()
            ->forTenant($tenant->id)
            ->whereIn('code', array_values(array_unique($normalized)))
            ->get()
            ->keyBy('code');

        $accepted = [];
        $rejected = [];
        $discountCents = 0;

        foreach ($normalized as $code) {
            $coupon = $coupons->get($code);

            if (! $coupon instanceof Coupon) {
                $rejected[] = ['code' => $code, 'message' => 'não encontrado'];

                continue;
            }

            if ($coupon->status !== CouponStatus::PUBLISHED) {
                $rejected[] = ['code' => $code, 'message' => 'não está disponível'];

                continue;
            }

            if ($this->isExpired($coupon, $today)) {
                $rejected[] = ['code' => $code, 'message' => 'vencido'];

                continue;
            }

            $minimum = $coupon->minimum_subtotal_cents;

            if ($minimum !== null && $subtotalCents < (int) $minimum) {
                $rejected[] = ['code' => $code, 'message' => 'não atingiu o gasto mínimo'];

                continue;
            }

            $maximum = $coupon->maximum_subtotal_cents;

            if ($maximum !== null && $subtotalCents > (int) $maximum) {
                $rejected[] = ['code' => $code, 'message' => 'passou do gasto máximo'];

                continue;
            }

            if ($this->blocksCombination($coupon, $accepted)) {
                $rejected[] = ['code' => $code, 'message' => 'não pode combinar'];

                continue;
            }

            if ($coupon->exclude_sale_items && $hasSaleItem) {
                $rejected[] = ['code' => $code, 'message' => 'não vale com item em oferta'];

                continue;
            }

            [$productIds, $categoryIds] = $this->restrictionIds($coupon);
            $eligible = $this->eligibleCents($lines, $productIds, $categoryIds);

            if ($eligible['restricted'] && ! $eligible['any']) {
                $rejected[] = ['code' => $code, 'message' => 'não vale para estes itens'];

                continue;
            }

            $phoneMessage = $this->phoneMessage($coupon, $phone);

            if ($phoneMessage !== null) {
                $rejected[] = ['code' => $code, 'message' => $phoneMessage];

                continue;
            }

            $usageMessage = $this->usageMessage($coupon, $usages);

            if ($usageMessage !== null) {
                $rejected[] = ['code' => $code, 'message' => $usageMessage];

                continue;
            }

            $applied = min($this->discountCents($coupon, $eligible['cents']), max(0, $subtotalCents - $discountCents));
            $zeroesFee = $coupon->free_shipping && $type === FulfillmentType::Delivery && $feeCents > 0;

            if ($applied === 0 && ! $zeroesFee) {
                $rejected[] = ['code' => $code, 'message' => 'não altera este pedido'];

                continue;
            }

            $accepted[] = ['coupon' => $coupon, 'discount_cents' => $applied];
            $discountCents += $applied;

            if ($zeroesFee) {
                $feeCents = 0;
            }
        }

        return [
            'subtotal_cents' => $subtotalCents,
            'discount_cents' => $discountCents,
            'fee_cents' => $feeCents,
            'total_cents' => $subtotalCents - $discountCents + $feeCents,
            'coupons' => array_map(fn (array $row): array => [
                'code' => $row['coupon']->code,
                'discount_cents' => $row['discount_cents'],
                'free_shipping' => (bool) $row['coupon']->free_shipping,
            ], $accepted),
            'rejected' => $rejected,
        ];
    }

    /**
     * Só o limite do cupom e o do telefone. Reabrir não refaz vigência, rascunho,
     * gasto, oferta, produto, categoria nem telefone: o desconto gravado fica.
     *
     * @param  array{uses?: int, phone?: int}  $usage
     */
    public function limitMessage(Coupon $coupon, array $usage): ?string
    {
        return $this->usageMessage($coupon, [(string) $coupon->id => $usage]);
    }

    private function draw(): string
    {
        $alphabet = self::ALPHABET;
        $last = strlen($alphabet) - 1;
        $code = '';

        for ($i = 0; $i < self::LENGTH; $i++) {
            $code .= $alphabet[random_int(0, $last)];
        }

        return $code;
    }

    private function normalizeCode(string $code): string
    {
        return strtoupper(trim($code));
    }

    /**
     * Já há cupom aceito e este, ou algum aceito, não combina.
     *
     * @param  list<array{coupon: Coupon, discount_cents: int}>  $accepted
     */
    private function blocksCombination(Coupon $coupon, array $accepted): bool
    {
        if ($accepted === []) {
            return false;
        }

        if ($coupon->individual_use) {
            return true;
        }

        foreach ($accepted as $row) {
            if ($row['coupon']->individual_use) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array{list<string>, list<string>}
     */
    private function restrictionIds(Coupon $coupon): array
    {
        $products = $coupon->products()->pluck('products.id')->map(fn ($id): string => (string) $id)->all();
        $categories = $coupon->categories()->pluck('categories.id')->map(fn ($id): string => (string) $id)->all();

        return [$products, $categories];
    }

    /**
     * @param  list<array{product?: mixed, qty?: mixed}>  $lines
     * @param  list<string>  $productIds
     * @param  list<string>  $categoryIds
     * @return array{cents: int, any: bool, restricted: bool}
     */
    private function eligibleCents(array $lines, array $productIds, array $categoryIds): array
    {
        $restricted = $productIds !== [] || $categoryIds !== [];
        $cents = 0;
        $any = false;

        foreach ($lines as $line) {
            $product = $line['product'] ?? null;

            if (! $product instanceof Product || ! $this->lineIsEligible($product, $productIds, $categoryIds)) {
                continue;
            }

            $any = true;
            $cents += (int) $product->price_cents * max(0, (int) ($line['qty'] ?? 0));
        }

        return ['cents' => $cents, 'any' => $any, 'restricted' => $restricted];
    }

    /**
     * Listas vazias: todos. Uma lista: só ela. As duas: produto ou categoria.
     *
     * @param  list<string>  $productIds
     * @param  list<string>  $categoryIds
     */
    private function lineIsEligible(Product $product, array $productIds, array $categoryIds): bool
    {
        if ($productIds === [] && $categoryIds === []) {
            return true;
        }

        if ($productIds !== [] && in_array($product->id, $productIds, true)) {
            return true;
        }

        if ($categoryIds === []) {
            return false;
        }

        return $product->categories()->whereIn('categories.id', $categoryIds)->exists();
    }

    /**
     * Porcentagem: meio centavo sobe, sem float. Fixo sai uma vez, no máximo o elegível.
     */
    private function discountCents(Coupon $coupon, int $eligibleCents): int
    {
        if ($eligibleCents <= 0) {
            return 0;
        }

        if ($coupon->discount_type === CouponDiscountType::PERCENT) {
            $bps = (int) ($coupon->percent_bps ?? 0);

            if ($bps <= 0) {
                return 0;
            }

            return intdiv($eligibleCents * $bps + 5000, 10000);
        }

        $amount = (int) ($coupon->amount_cents ?? 0);

        if ($amount <= 0) {
            return 0;
        }

        return min($amount, $eligibleCents);
    }

    /**
     * @param  list<array{product?: mixed, qty?: mixed}>  $lines
     */
    private function subtotalCents(array $lines): int
    {
        $cents = 0;

        foreach ($lines as $line) {
            $product = $line['product'] ?? null;

            if (! $product instanceof Product) {
                continue;
            }

            $cents += (int) $product->price_cents * max(0, (int) ($line['qty'] ?? 0));
        }

        return $cents;
    }

    /**
     * Oferta é preço riscado preenchido e maior que o de venda, em qualquer item.
     *
     * @param  list<array{product?: mixed, qty?: mixed}>  $lines
     */
    private function hasSaleItem(array $lines): bool
    {
        foreach ($lines as $line) {
            $product = $line['product'] ?? null;

            if (! $product instanceof Product) {
                continue;
            }

            $compare = $product->compare_at_cents;

            if ($compare !== null && (int) $compare > (int) $product->price_cents) {
                return true;
            }
        }

        return false;
    }

    /** O dia `expires_on` vale até o fim, no fuso da loja. No dia seguinte, recusa. */
    private function isExpired(Coupon $coupon, string $today): bool
    {
        $expiresOn = $coupon->expires_on;

        if ($expiresOn === null) {
            return false;
        }

        $day = $expiresOn instanceof Carbon
            ? $expiresOn->toDateString()
            : substr((string) $expiresOn, 0, 10);

        return $day < $today;
    }

    private function phoneMessage(Coupon $coupon, ?string $phone): ?string
    {
        $allow = $this->phoneAllowlist($coupon);
        $canonical = Phone::isValid($phone) ? Phone::normalize($phone) : null;
        $needsPhone = $allow !== [] || $coupon->usage_limit_per_customer !== null;

        if ($canonical === null && $needsPhone) {
            return 'informe o telefone';
        }

        if ($allow !== [] && $canonical !== null && ! isset($allow[$canonical])) {
            return 'não é para este telefone';
        }

        return null;
    }

    /**
     * Grafias do mesmo número viram o canônico de {@see Phone}.
     *
     * @return array<string, true>
     */
    private function phoneAllowlist(Coupon $coupon): array
    {
        $phones = $coupon->phones;

        if (! is_array($phones)) {
            return [];
        }

        $allow = [];

        foreach ($phones as $phone) {
            if (! is_string($phone) && ! is_int($phone)) {
                continue;
            }

            $canonical = Phone::normalize((string) $phone);

            if ($canonical !== '') {
                $allow[$canonical] = true;
            }
        }

        return $allow;
    }

    /**
     * Limite vazio não limita. A contagem pronta que já chegou no limite recusa.
     *
     * @param  array<string, array{uses?: int, phone?: int}>  $usages
     */
    private function usageMessage(Coupon $coupon, array $usages): ?string
    {
        $limit = $coupon->usage_limit;

        if ($limit !== null && $this->usageCount($usages, (string) $coupon->id, 'uses') >= (int) $limit) {
            return 'esgotado';
        }

        $perCustomer = $coupon->usage_limit_per_customer;

        if ($perCustomer !== null && $this->usageCount($usages, (string) $coupon->id, 'phone') >= (int) $perCustomer) {
            return 'você já usou';
        }

        return null;
    }

    /**
     * @param  array<string, array{uses?: int, phone?: int}>  $usages
     */
    private function usageCount(array $usages, string $couponId, string $key): int
    {
        $row = $usages[$couponId] ?? null;

        if (! is_array($row) || ! array_key_exists($key, $row)) {
            return 0;
        }

        return max(0, (int) $row[$key]);
    }
}
