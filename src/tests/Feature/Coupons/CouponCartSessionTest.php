<?php

namespace Tests\Feature\Coupons;

use App\Enums\CouponDiscountType;
use App\Enums\CouponStatus;
use App\Enums\OrderStatus;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderCoupon;
use App\Models\Product;
use App\Models\Tenant;
use App\Services\CartService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Códigos do carrinho na sessão `cart.coupons.{tenant_id}`.
 */
class CouponCartSessionTest extends TestCase
{
    use RefreshDatabase;

    private CartService $cart;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->cart = new CartService;
        $this->tenant = Tenant::factory()->create();
    }

    public function test_applied_codes_stay_in_order_on_the_single_session_key(): void
    {
        $product = $this->product();
        $this->cart->add($this->tenant, $product->id);
        $this->percentCoupon('VINTE');
        $this->percentCoupon('DEZ');
        $this->percentCoupon('TRINTA');

        $this->assertNull($this->cart->applyCoupon($this->tenant, '  vinte'));
        $this->assertNull($this->cart->applyCoupon($this->tenant, 'dez'));

        $this->assertSame('cart.coupons.'.$this->tenant->id, CartService::couponsKey($this->tenant));
        $this->assertSame(['VINTE', 'DEZ'], $this->cart->coupons($this->tenant));
        $this->assertSame(['VINTE', 'DEZ'], session()->get(CartService::couponsKey($this->tenant)));
        $this->assertSame(
            [['product_id' => $product->id, 'qty' => 1]],
            session()->get(CartService::sessionKey($this->tenant)),
        );

        $bag = session()->get('cart');
        $this->assertIsArray($bag);
        $this->assertSame([$this->tenant->id], array_keys($bag['coupons']));
        $this->assertSame([], array_values(array_diff(array_keys($bag), [$this->tenant->id, 'coupons'])));
        $this->assertNull(session()->get('checkout.coupons.'.$this->tenant->id));
        $this->assertNull(session()->get('checkout.retry_coupons.'.$this->tenant->id));
        $this->assertNull(session()->get('cart.coupon.'.$this->tenant->id));

        $this->cart->removeCoupon($this->tenant, ' vinte ');
        $this->assertSame(['DEZ'], $this->cart->coupons($this->tenant));

        $this->assertNull($this->cart->applyCoupon($this->tenant, 'trinta'));
        $this->cart->removeCoupon($this->tenant, 'DEZ');

        $this->assertSame(['TRINTA'], $this->cart->coupons($this->tenant));
        $this->assertSame(['TRINTA'], session()->get(CartService::couponsKey($this->tenant)));
    }

    public function test_the_same_code_twice_does_not_duplicate(): void
    {
        $this->cart->add($this->tenant, $this->product()->id);
        $this->percentCoupon('DEZ');

        $this->assertNull($this->cart->applyCoupon($this->tenant, 'dez'));
        $this->assertNull($this->cart->applyCoupon($this->tenant, ' DEZ '));
        $this->assertNull($this->cart->applyCoupon($this->tenant, 'dez'));

        $this->assertSame(['DEZ'], $this->cart->coupons($this->tenant));
    }

    public function test_clear_forgets_lines_and_codes(): void
    {
        $other = Tenant::factory()->create();
        $product = $this->product();
        $otherProduct = $this->product($other);
        $this->cart->add($this->tenant, $product->id);
        $this->cart->add($other, $otherProduct->id);
        $this->percentCoupon('DEZ');
        $this->assertNull($this->cart->applyCoupon($this->tenant, 'DEZ'));
        session()->put(CartService::couponsKey($other), ['OUTRO']);

        $this->cart->clear($this->tenant);

        $this->assertFalse(session()->has(CartService::sessionKey($this->tenant)));
        $this->assertFalse(session()->has(CartService::couponsKey($this->tenant)));
        $this->assertSame([], $this->cart->items($this->tenant));
        $this->assertSame([], $this->cart->coupons($this->tenant));
        $this->assertSame(
            [['product_id' => $otherProduct->id, 'qty' => 1]],
            session()->get(CartService::sessionKey($other)),
        );
        $this->assertSame(['OUTRO'], session()->get(CartService::couponsKey($other)));
    }

    public function test_a_refused_code_is_not_stored(): void
    {
        $this->cart->add($this->tenant, $this->product()->id);
        $this->percentCoupon('DEZ');
        Coupon::factory()->create([
            'tenant_id' => $this->tenant->id,
            'code' => 'RASCUNHO',
        ]);

        $this->assertSame('não encontrado', $this->cart->applyCoupon($this->tenant, 'naoexiste'));
        $this->assertFalse(session()->has(CartService::couponsKey($this->tenant)));
        $this->assertSame([], $this->cart->coupons($this->tenant));

        $this->assertNull($this->cart->applyCoupon($this->tenant, 'dez'));
        $this->assertSame('não está disponível', $this->cart->applyCoupon($this->tenant, ' rascunho '));
        $this->assertSame('não encontrado', $this->cart->applyCoupon($this->tenant, 'SUMIU'));

        $this->assertSame(['DEZ'], $this->cart->coupons($this->tenant));
        $this->assertSame(['DEZ'], session()->get(CartService::couponsKey($this->tenant)));
        $this->assertSame(0, Order::query()->count());
    }

    public function test_total_cents_stays_the_subtotal_when_a_coupon_is_applied(): void
    {
        $product = $this->product(priceCents: 5000);
        $this->cart->add($this->tenant, $product->id, 2);
        $this->percentCoupon('DEZ');

        $this->assertNull($this->cart->applyCoupon($this->tenant, 'dez'));

        $lines = $this->cart->lines($this->tenant);

        $this->assertSame(10000, $this->cart->subtotalCents($lines));
        $this->assertSame(10000, $this->cart->totalCents($lines));
        $this->assertSame(['DEZ'], $this->cart->coupons($this->tenant));
    }

    public function test_free_shipping_only_coupon_stays_without_a_chosen_fulfillment(): void
    {
        $product = $this->product(priceCents: 2500);
        $this->cart->add($this->tenant, $product->id);
        Coupon::factory()->create([
            'tenant_id' => $this->tenant->id,
            'code' => 'SOFRETE',
            'status' => CouponStatus::PUBLISHED,
            'discount_type' => CouponDiscountType::FIXED,
            'percent_bps' => null,
            'amount_cents' => null,
            'free_shipping' => true,
        ]);

        $this->assertNull($this->cart->applyCoupon($this->tenant, 'sofrete'));
        $this->assertSame(['SOFRETE'], $this->cart->coupons($this->tenant));
        $this->assertSame(2500, $this->cart->totalCents($this->cart->lines($this->tenant)));
    }

    public function test_an_exhausted_coupon_is_not_stored_and_a_cancelled_order_does_not_count(): void
    {
        $this->cart->add($this->tenant, $this->product()->id);
        $coupon = $this->percentCoupon('ESGOTADO', ['usage_limit' => 1]);

        $this->orderCoupon($coupon, OrderStatus::CANCELLED);

        $this->assertNull($this->cart->applyCoupon($this->tenant, 'esgotado'));
        $this->assertSame(['ESGOTADO'], $this->cart->coupons($this->tenant));

        $this->cart->removeCoupon($this->tenant, 'ESGOTADO');
        $this->orderCoupon($coupon, OrderStatus::PENDING);

        $this->assertSame('esgotado', $this->cart->applyCoupon($this->tenant, 'ESGOTADO'));
        $this->assertSame([], $this->cart->coupons($this->tenant));
        $this->assertSame([], session()->get(CartService::couponsKey($this->tenant)));
    }

    private function product(?Tenant $tenant = null, int $priceCents = 1000): Product
    {
        return Product::factory()->create([
            'tenant_id' => ($tenant ?? $this->tenant)->id,
            'price_cents' => $priceCents,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function percentCoupon(string $code, array $overrides = []): Coupon
    {
        return Coupon::factory()->create(array_merge([
            'tenant_id' => $this->tenant->id,
            'code' => $code,
            'status' => CouponStatus::PUBLISHED,
        ], $overrides));
    }

    private function orderCoupon(Coupon $coupon, OrderStatus $status): void
    {
        $order = Order::factory()->create([
            'tenant_id' => $this->tenant->id,
            'status' => $status,
        ]);

        OrderCoupon::query()->create([
            'tenant_id' => $this->tenant->id,
            'order_id' => $order->id,
            'coupon_id' => $coupon->id,
            'code' => $coupon->code,
            'discount_cents' => 100,
            'free_shipping' => false,
            'position' => 0,
        ]);
    }
}
