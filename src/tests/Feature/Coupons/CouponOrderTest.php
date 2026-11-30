<?php

namespace Tests\Feature\Coupons;

use App\Enums\CouponDiscountType;
use App\Enums\CouponStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\CouponException;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderCoupon;
use App\Models\Product;
use App\Models\Tenant;
use App\Services\CartService;
use App\Services\OrderService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * O pedido manual grava o cupom que a sessão já aplicou. O chamador lê `CartService` e passa os códigos.
 */
class CouponOrderTest extends TestCase
{
    use RefreshDatabase;

    private OrderService $orders;

    private CartService $cart;

    private Tenant $tenant;

    private const CUSTOMER = [
        'name' => 'Ana',
        'email' => 'ana@example.com',
        'phone' => '(11) 98888-7777',
        'coupon' => 'NAO',
    ];

    private const ADDRESS = [
        'line1' => 'Rua das Flores, 120',
        'line2' => 'Apto 3',
        'city' => 'Curitiba',
        'state' => 'PR',
        'postal_code' => '80010-000',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->orders = new OrderService;
        $this->cart = new CartService;
        $this->tenant = Tenant::factory()->create(['settings' => $this->settings()]);
    }

    public function test_manual_order_stores_each_code_discount_the_sum_and_the_charged_fee(): void
    {
        $product = Product::factory()->create([
            'tenant_id' => $this->tenant->id,
            'price_cents' => 5000,
        ]);
        $this->cart->add($this->tenant, $product->id);
        $this->percentCoupon('DEZ');
        $this->fixedCoupon('FIXO', 300);
        $this->freeShippingCoupon('FRETE');

        $this->assertNull($this->cart->applyCoupon($this->tenant, 'dez'));
        $this->assertNull($this->cart->applyCoupon($this->tenant, 'fixo'));
        $this->assertNull($this->cart->applyCoupon($this->tenant, 'frete'));

        $order = $this->place($product, $this->cart->coupons($this->tenant));
        $fresh = Order::withoutTenantScope()->findOrFail($order->id);

        $this->assertSame(OrderStatus::PENDING, $fresh->status);
        $this->assertSame(PaymentStatus::UNPAID, $fresh->payment_status);
        $this->assertSame(5000, $fresh->subtotal_cents);
        $this->assertSame(800, $fresh->discount_cents);
        $this->assertSame(0, $fresh->delivery_fee_cents);
        $this->assertSame(4200, $fresh->total_cents);
        $this->assertSame(800, data_get($fresh->meta, 'fulfillment.fee_cents'));
        $this->assertSame('default', data_get($fresh->meta, 'fulfillment.fee_kind'));
        $this->assertSame(['DEZ', 'FIXO', 'FRETE'], $this->cart->coupons($this->tenant));

        $rows = OrderCoupon::query()->where('order_id', $fresh->id)->orderBy('position')->get();

        $this->assertCount(3, $rows);
        $this->assertSame('DEZ', $rows[0]->code);
        $this->assertSame(500, $rows[0]->discount_cents);
        $this->assertFalse($rows[0]->free_shipping);
        $this->assertSame(0, $rows[0]->position);
        $this->assertSame('FIXO', $rows[1]->code);
        $this->assertSame(300, $rows[1]->discount_cents);
        $this->assertFalse($rows[1]->free_shipping);
        $this->assertSame(1, $rows[1]->position);
        $this->assertSame('FRETE', $rows[2]->code);
        $this->assertSame(0, $rows[2]->discount_cents);
        $this->assertTrue($rows[2]->free_shipping);
        $this->assertSame(2, $rows[2]->position);

        foreach ($rows as $row) {
            $this->assertSame('11988887777', $row->customer_phone);
        }

        $this->assertSame(Coupon::query()->where('code', 'DEZ')->value('id'), $rows[0]->coupon_id);
        $this->assertSame(Coupon::query()->where('code', 'FIXO')->value('id'), $rows[1]->coupon_id);
        $this->assertSame(Coupon::query()->where('code', 'FRETE')->value('id'), $rows[2]->coupon_id);
    }

    public function test_editing_the_coupon_percent_does_not_change_the_stored_numbers(): void
    {
        $product = Product::factory()->create([
            'tenant_id' => $this->tenant->id,
            'price_cents' => 5000,
        ]);
        $this->cart->add($this->tenant, $product->id);
        $coupon = $this->percentCoupon('DEZ');
        $this->assertNull($this->cart->applyCoupon($this->tenant, 'dez'));

        $order = $this->place($product, $this->cart->coupons($this->tenant));

        $coupon->percent_bps = 5000;
        $coupon->save();

        $fresh = Order::withoutTenantScope()->findOrFail($order->id);
        $row = OrderCoupon::query()->where('order_id', $fresh->id)->firstOrFail();

        $this->assertSame(500, $fresh->discount_cents);
        $this->assertSame(800, $fresh->delivery_fee_cents);
        $this->assertSame(5300, $fresh->total_cents);
        $this->assertSame(500, $row->discount_cents);
        $this->assertSame('DEZ', $row->code);
        $this->assertSame($coupon->id, $row->coupon_id);
    }

    public function test_a_coupon_that_expires_before_close_does_not_save_the_order_and_leaves_the_session(): void
    {
        $product = Product::factory()->create([
            'tenant_id' => $this->tenant->id,
            'price_cents' => 5000,
        ]);
        $this->cart->add($this->tenant, $product->id);
        $coupon = $this->percentCoupon('DEZ');
        $this->assertNull($this->cart->applyCoupon($this->tenant, 'dez'));

        $coupon->update([
            'expires_on' => Carbon::now('America/Sao_Paulo')->subDay()->toDateString(),
        ]);

        try {
            $this->place($product, $this->cart->coupons($this->tenant));
            $this->fail('cupom vencido não pode gravar o pedido');
        } catch (CouponException $e) {
            $this->assertSame('vencido', $e->getMessage());
            $this->assertSame(['coupon' => 'vencido'], $e->errors);
            $this->cart->removeCoupon($this->tenant, 'DEZ');
        }

        $this->assertSame([], $this->cart->coupons($this->tenant));
        $this->assertSame([], session()->get(CartService::couponsKey($this->tenant)));
        $this->assertSame(0, Order::withoutTenantScope()->count());
        $this->assertSame(0, OrderCoupon::query()->count());
        $this->assertSame(0, Customer::withoutTenantScope()->count());
    }

    public function test_an_exhausted_coupon_does_not_save_and_a_cancelled_use_does_not_count(): void
    {
        $product = Product::factory()->create([
            'tenant_id' => $this->tenant->id,
            'price_cents' => 5000,
        ]);
        $coupon = $this->percentCoupon('ESGOTADO', ['usage_limit' => 1]);
        $this->orderCoupon($coupon, OrderStatus::CANCELLED);
        $this->cart->add($this->tenant, $product->id);
        $this->assertNull($this->cart->applyCoupon($this->tenant, 'esgotado'));

        $order = $this->place($product, $this->cart->coupons($this->tenant));

        $this->assertSame(500, $order->discount_cents);
        $this->assertSame(2, Order::withoutTenantScope()->count());

        try {
            $this->place($product, $this->cart->coupons($this->tenant));
            $this->fail('cupom esgotado não pode gravar outro pedido');
        } catch (CouponException $e) {
            $this->assertSame('esgotado', $e->getMessage());
            $this->assertSame(['coupon' => 'esgotado'], $e->errors);
            $this->cart->removeCoupon($this->tenant, 'ESGOTADO');
        }

        $this->assertSame(2, Order::withoutTenantScope()->count());
        $this->assertSame(500, $order->fresh()->discount_cents);
        $this->assertSame([], $this->cart->coupons($this->tenant));
        $this->assertSame([], session()->get(CartService::couponsKey($this->tenant)));
    }

    public function test_a_zero_total_is_pending_and_paid(): void
    {
        $this->tenant->update(['settings' => []]);
        $this->tenant->refresh();

        $product = Product::factory()->create([
            'tenant_id' => $this->tenant->id,
            'price_cents' => 2000,
        ]);
        $this->cart->add($this->tenant, $product->id);
        $this->percentCoupon('TOTAL', ['percent_bps' => 10000]);
        $this->assertNull($this->cart->applyCoupon($this->tenant, 'total'));

        $order = $this->orders->createFromCart(
            $this->tenant,
            ['name' => 'Ana', 'email' => 'ana@example.com', 'phone' => ''],
            [['product_id' => $product->id, 'qty' => 1]],
            'cash_on_delivery',
            [],
            [],
            [],
            $this->cart->coupons($this->tenant),
        );

        $this->assertSame(OrderStatus::PENDING, $order->status);
        $this->assertSame(PaymentStatus::PAID, $order->payment_status);
        $this->assertSame(2000, $order->discount_cents);
        $this->assertSame(0, $order->delivery_fee_cents);
        $this->assertSame(0, $order->total_cents);
        $this->assertSame(0, DB::table('payments')->count());
        $this->assertNull(OrderCoupon::query()->where('order_id', $order->id)->firstOrFail()->customer_phone);
    }

    /**
     * @param  list<string>  $codes
     */
    private function place(Product $product, array $codes): Order
    {
        return $this->orders->createFromCart(
            $this->tenant,
            self::CUSTOMER,
            [['product_id' => $product->id, 'qty' => 1]],
            'cash_on_delivery',
            ['provider' => 'manual'],
            ['type' => 'delivery', 'address' => self::ADDRESS],
            [],
            $codes,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function settings(): array
    {
        return [
            'pickup' => ['enabled' => true, 'fee_cents' => 0],
            'delivery' => [
                'enabled' => true,
                'minimum_order_cents' => 0,
                'default_fee_cents' => 800,
                'free_delivery_above_cents' => 0,
                'regions' => [],
            ],
        ];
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

    private function fixedCoupon(string $code, int $amountCents): Coupon
    {
        return Coupon::factory()->create([
            'tenant_id' => $this->tenant->id,
            'code' => $code,
            'status' => CouponStatus::PUBLISHED,
            'discount_type' => CouponDiscountType::FIXED,
            'percent_bps' => null,
            'amount_cents' => $amountCents,
        ]);
    }

    private function freeShippingCoupon(string $code): Coupon
    {
        return Coupon::factory()->create([
            'tenant_id' => $this->tenant->id,
            'code' => $code,
            'status' => CouponStatus::PUBLISHED,
            'discount_type' => CouponDiscountType::FIXED,
            'percent_bps' => null,
            'amount_cents' => null,
            'free_shipping' => true,
        ]);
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
