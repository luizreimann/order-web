<?php

namespace App\Livewire\Tenant\Concerns;

use App\Services\CartService;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * Código digitado no carrinho e no checkout. O desconto não é propriedade pública:
 * a cotação é relida de `CartService` e `CouponService`.
 *
 * @phpstan-require-extends Component
 *
 * @property \App\Models\Tenant $tenant
 * @property-read list<array{product_id: string, product: \App\Models\Product, qty: int, unit_cents: int, total_cents: int, available: int|null}> $lines
 * @property-read array{
 *     subtotal_cents: int,
 *     discount_cents: int,
 *     fee_cents: int,
 *     total_cents: int,
 *     coupons: list<array{code: string, discount_cents: int, free_shipping: bool}>,
 *     rejected: list<array{code: string, message: string}>
 * } $couponQuote
 */
trait ManagesCouponCode
{
    public string $coupon = '';

    public function applyCoupon(): void
    {
        $this->resetErrorBag('coupon');

        if (trim($this->coupon) === '') {
            $this->addError('coupon', 'Informe o código.');

            return;
        }

        $message = app(CartService::class)->applyCoupon($this->tenant, $this->coupon, $this->couponPhone());

        if ($message !== null) {
            $this->addError('coupon', $message);
        } else {
            $this->coupon = '';
        }

        $this->afterCouponsChanged();
    }

    public function removeCoupon(string $code): void
    {
        $this->resetErrorBag('coupon');
        app(CartService::class)->removeCoupon($this->tenant, $code);
        $this->afterCouponsChanged();
    }

    /**
     * Código que deixou de valer sai da sessão, com a mensagem no campo `coupon`.
     */
    protected function dropRejectedCoupons(): void
    {
        $quote = $this->makeCouponQuote();
        $cart = app(CartService::class);
        $message = null;

        foreach ($quote['rejected'] as $rejected) {
            if ($this->keepsRejectedCoupon($rejected['message'])) {
                continue;
            }

            $cart->removeCoupon($this->tenant, $rejected['code']);
            $message ??= $rejected['message'];
        }

        if ($message !== null && ! $this->getErrorBag()->has('coupon')) {
            $this->addError('coupon', $message);
        }

        $this->unsetCouponComputeds();
    }

    /**
     * @return list<array{product: \App\Models\Product, qty: int}>
     */
    protected function couponLines(): array
    {
        $lines = [];

        foreach ($this->lines as $line) {
            $lines[] = ['product' => $line['product'], 'qty' => $line['qty']];
        }

        return $lines;
    }

    #[Computed]
    public function couponQuote(): array
    {
        return $this->makeCouponQuote();
    }

    #[Computed]
    public function discountCents(): int
    {
        return $this->couponQuote['discount_cents'];
    }

    /**
     * Cupom aceito, ou ainda na sessão só porque o carrinho não tem o telefone do pedido.
     *
     * @return list<array{code: string, discount_cents: int|null, free_shipping: bool}>
     */
    #[Computed]
    public function visibleCoupons(): array
    {
        $accepted = [];

        foreach ($this->couponQuote['coupons'] as $row) {
            $accepted[$row['code']] = $row;
        }

        $rows = [];

        foreach (app(CartService::class)->coupons($this->tenant) as $code) {
            $row = $accepted[$code] ?? null;
            $rows[] = [
                'code' => $code,
                'discount_cents' => $row['discount_cents'] ?? null,
                'free_shipping' => (bool) ($row['free_shipping'] ?? false),
            ];
        }

        return $rows;
    }

    /** Algum cupom aceito dá frete grátis. No carrinho o recebimento ainda não foi escolhido. */
    #[Computed]
    public function warnsFreeShipping(): bool
    {
        foreach ($this->couponQuote['coupons'] as $row) {
            if ($row['free_shipping']) {
                return true;
            }
        }

        return false;
    }

    abstract protected function couponPhone(): ?string;

    /**
     * @return array{
     *     subtotal_cents: int,
     *     discount_cents: int,
     *     fee_cents: int,
     *     total_cents: int,
     *     coupons: list<array{code: string, discount_cents: int, free_shipping: bool}>,
     *     rejected: list<array{code: string, message: string}>
     * }
     */
    abstract protected function makeCouponQuote(): array;

    abstract protected function keepsRejectedCoupon(string $message): bool;

    abstract protected function afterCouponsChanged(): void;

    abstract protected function unsetCouponComputeds(): void;
}
