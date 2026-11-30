<?php

namespace App\Livewire\Tenant;

use App\Enums\FulfillmentType;
use App\Exceptions\CartStockLimitException;
use App\Livewire\Tenant\Concerns\ManagesCouponCode;
use App\Models\Tenant;
use App\Services\CartService;
use App\Services\CouponService;
use App\Services\FulfillmentService;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Tela do carrinho. Sem lógica de carrinho aqui: leitura, limites de estoque, totais e
 * escrita são do {@see CartService}. As linhas e o subtotal são propriedades computadas
 * (lidas da sessão/banco a cada request), nunca estado público editável pelo cliente.
 *
 * @property-read list<array{product_id: string, product: \App\Models\Product, qty: int, unit_cents: int, total_cents: int, available: int|null}> $lines
 * @property-read int $subtotalCents
 * @property-read int $shortfallCents
 * @property-read int $discountCents
 * @property-read int $productTotalCents
 */
#[Layout('layouts.app')]
#[Title('Carrinho')]
class Cart extends Component
{
    use ManagesCouponCode;

    public Tenant $tenant;

    public function mount(Tenant $tenant): void
    {
        $this->tenant = $tenant;
    }

    #[Computed]
    public function lines(): array
    {
        return app(CartService::class)->lines($this->tenant);
    }

    #[Computed]
    public function subtotalCents(): int
    {
        return app(CartService::class)->subtotalCents($this->lines);
    }

    /** Quanto falta para o pedido mínimo da loja (0 = atingido ou sem mínimo). Não usa o desconto. */
    #[Computed]
    public function shortfallCents(): int
    {
        return max(0, app(FulfillmentService::class)->minimumCents($this->tenant) - $this->subtotalCents);
    }

    /** Valor dos produtos depois do desconto. A taxa não entra nesta tela. */
    #[Computed]
    public function productTotalCents(): int
    {
        return $this->subtotalCents - $this->discountCents;
    }

    public function increment(string $productId): void
    {
        $this->resetErrorBag();

        try {
            app(CartService::class)->increment($this->tenant, $productId);
        } catch (CartStockLimitException $e) {
            $this->addError('stock', $e->getMessage());
        }

        $this->refreshCart();
    }

    public function decrement(string $productId): void
    {
        app(CartService::class)->decrement($this->tenant, $productId);

        $this->refreshCart();
    }

    public function remove(string $productId): void
    {
        app(CartService::class)->remove($this->tenant, $productId);

        $this->refreshCart();
    }

    public function clear(): void
    {
        app(CartService::class)->clear($this->tenant);

        $this->refreshCart();
    }

    /** Descarta o cache por request das computadas depois de mudar o carrinho. */
    private function refreshCart(): void
    {
        $this->unsetCouponComputeds();
    }

    protected function couponPhone(): ?string
    {
        return null;
    }

    protected function makeCouponQuote(): array
    {
        $cart = app(CartService::class);
        $codes = $cart->coupons($this->tenant);

        return app(CouponService::class)->quote(
            $this->tenant,
            $this->couponLines(),
            $codes,
            FulfillmentType::Delivery,
            CartService::UNCHOSEN_DELIVERY_FEE_CENTS,
            null,
            $cart->couponUsages($this->tenant, $codes),
        );
    }

    /** Sem o telefone do pedido, o cupom fica na sessão até o checkout. */
    protected function keepsRejectedCoupon(string $message): bool
    {
        return $message === 'informe o telefone';
    }

    protected function afterCouponsChanged(): void
    {
        $this->refreshCart();
    }

    protected function unsetCouponComputeds(): void
    {
        unset(
            $this->lines,
            $this->subtotalCents,
            $this->shortfallCents,
            $this->couponQuote,
            $this->discountCents,
            $this->productTotalCents,
            $this->visibleCoupons,
            $this->warnsFreeShipping,
        );
    }

    public function render()
    {
        $this->dropRejectedCoupons();

        return view('livewire.tenant.cart');
    }
}
