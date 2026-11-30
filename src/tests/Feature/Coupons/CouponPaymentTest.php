<?php

namespace Tests\Feature\Coupons;

use App\Enums\CouponDiscountType;
use App\Enums\CouponStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Gateways\MercadoPagoGateway;
use App\Gateways\PaymentGatewayManager;
use App\Http\Controllers\TenantPaymentController;
use App\Livewire\Tenant\Checkout;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderCoupon;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Tenant;
use App\Services\CartService;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Tests\Feature\Payments\Support\InteractsWithMercadoPago;
use Tests\Support\Gateways\FakeGateway;
use Tests\TestCase;

/**
 * O total cobrado é o do pedido: subtotal − desconto + a taxa que sobrou.
 * O gateway é o falso. O Mercado Pago não entra.
 */
class CouponPaymentTest extends TestCase
{
    use InteractsWithMercadoPago, RefreshDatabase;

    private const ADDRESS = [
        'line1' => 'Rua das Flores, 120',
        'line2' => 'Apto 3',
        'city' => 'Curitiba',
        'state' => 'PR',
        'postal_code' => '80010-000',
    ];

    private FakeGateway $fake;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->app->bind(MercadoPagoGateway::class, fn () => $this->fail('o pagamento com cupom instanciou o MercadoPagoGateway'));
        Http::preventStrayRequests();

        $this->fake = new FakeGateway;
        app(PaymentGatewayManager::class)->extend('fake', fn () => $this->fake);

        $this->tenant = Tenant::factory()->create([
            'slug' => 'loja-cupom',
            'is_active' => true,
            'settings' => [
                'pickup' => ['enabled' => true, 'fee_cents' => 0],
                'delivery' => [
                    'enabled' => true,
                    'minimum_order_cents' => 0,
                    'default_fee_cents' => 800,
                    'free_delivery_above_cents' => 0,
                    'regions' => [],
                ],
                'payment' => [
                    'fake' => ['secret' => 'fake-secret'],
                    'methods' => [
                        ['id' => 'mp_pix', 'provider' => 'fake', 'label' => 'PIX', 'enabled' => true],
                        ['id' => 'mp_credit_card', 'provider' => 'fake', 'label' => 'Cartão', 'enabled' => true],
                        ['id' => 'cash_on_delivery', 'provider' => 'manual', 'label' => 'Dinheiro', 'enabled' => true],
                    ],
                ],
            ],
        ]);
    }

    public function test_the_checkout_key_keeps_the_session_order_and_leaves_method_and_customer_out(): void
    {
        $product = $this->product($this->tenant, 5000);
        $this->percentCoupon('ZZZ');
        $this->percentCoupon('AAA');
        $cart = [['product_id' => $product->id, 'qty' => 1]];
        $payments = app(PaymentService::class);
        $ordered = $payments->checkoutKey($this->tenant, 'nonce-fixo', $cart, [], [], ['ZZZ', 'AAA']);
        $swapped = $payments->checkoutKey($this->tenant, 'nonce-fixo', $cart, [], [], ['AAA', 'ZZZ']);

        $this->assertNotSame($ordered, $swapped);
        $this->assertNotSame($ordered, $payments->checkoutKey($this->tenant, 'nonce-fixo', $cart, [], [], ['ZZZ']));
        $this->assertNotSame($ordered, $payments->checkoutKey($this->tenant, 'nonce-fixo', $cart));
        $this->assertSame($ordered, $payments->checkoutKey($this->tenant, 'nonce-fixo', $cart, [], [], ['ZZZ', 'AAA']));

        $first = $this->pay($product, ['ZZZ', 'AAA'])->assertOk();
        $this->pay($product, ['ZZZ', 'AAA'], [
            'mp_method' => 'mp_credit_card',
            'customer' => ['name' => 'João', 'email' => 'joao@example.com', 'phone' => '11988887777'],
        ])->assertOk();

        $this->assertSame($first->json('order_id'), Order::withoutTenantScope()->sole()->id);
        $this->assertCount(1, $this->fake->charges);
        $this->assertSame($ordered, Payment::withoutTenantScope()->sole()->idempotency_key);
        $this->assertSame(4000, $this->fake->charges[0]['amount_cents']);

        $this->pay($product, ['AAA', 'ZZZ'])->assertOk();

        $firstPayment = Payment::withoutTenantScope()->where('order_id', $first->json('order_id'))->sole();
        $secondPayment = Payment::withoutTenantScope()->where('order_id', '!=', $first->json('order_id'))->sole();
        $this->assertSame($ordered, $firstPayment->idempotency_key);
        $this->assertSame($swapped, $secondPayment->idempotency_key);
        $this->assertCount(2, $this->fake->charges);
        $this->assertSame(2, Order::withoutTenantScope()->count());
    }

    public function test_manual_and_online_charge_subtotal_minus_discount_plus_the_fee_that_remains(): void
    {
        $product = $this->product($this->tenant, 5000);
        $this->percentCoupon('DEZ');
        app(CartService::class)->add($this->tenant, $product->id);
        session()->put(CartService::couponsKey($this->tenant), ['DEZ']);

        Livewire::test(Checkout::class, ['tenant' => $this->tenant])
            ->set('customer_name', 'Maria')
            ->set('customer_phone', '(11) 99999-9999')
            ->set('customer_email', 'maria@example.com')
            ->set('payment_method', 'cash_on_delivery')
            ->set('fulfillment_type', 'delivery')
            ->set('address_line1', self::ADDRESS['line1'])
            ->set('address_line2', self::ADDRESS['line2'])
            ->set('address_city', self::ADDRESS['city'])
            ->set('address_state', self::ADDRESS['state'])
            ->set('address_postal_code', self::ADDRESS['postal_code'])
            ->call('placeOrderManual')
            ->assertHasNoErrors()
            ->assertRedirectToRoute('tenant.home', ['tenant' => 'loja-cupom']);

        $manual = Order::withoutTenantScope()->sole();
        $this->assertSame(5000, $manual->subtotal_cents);
        $this->assertSame(500, $manual->discount_cents);
        $this->assertSame(800, $manual->delivery_fee_cents);
        $this->assertSame(5300, $manual->total_cents);
        $this->assertSame(OrderStatus::PENDING, $manual->status);
        $this->assertSame(PaymentStatus::UNPAID, $manual->payment_status);
        $this->assertSame(0, Payment::withoutTenantScope()->count());

        $this->pay($product, ['DEZ'], ['fulfillment' => ['type' => 'delivery', 'address' => self::ADDRESS]])
            ->assertOk();

        $online = Order::withoutTenantScope()->where('payment_method', 'mp_pix')->sole();
        $payment = Payment::withoutTenantScope()->sole();
        $this->assertSame(5300, $online->total_cents);
        $this->assertSame(500, $online->discount_cents);
        $this->assertSame(800, $online->delivery_fee_cents);
        $this->assertSame(PaymentStatus::UNPAID, $online->payment_status);
        $this->assertSame(5300, $payment->amount_cents);
        $this->assertSame([$online->id], array_column($this->fake->charges, 'order_id'));
        $this->assertSame(5300, $this->fake->charges[0]['amount_cents']);
    }

    public function test_free_shipping_leaves_that_fee_out_of_the_online_charge(): void
    {
        $product = $this->product($this->tenant, 5000);
        $this->percentCoupon('DEZ');
        $this->freeShippingCoupon('FRETE');

        $this->pay($product, ['DEZ', 'FRETE'], ['fulfillment' => ['type' => 'delivery', 'address' => self::ADDRESS]])
            ->assertOk();

        $order = Order::withoutTenantScope()->sole();
        $this->assertSame(500, $order->discount_cents);
        $this->assertSame(0, $order->delivery_fee_cents);
        $this->assertSame(4500, $order->total_cents);
        $this->assertSame(4500, Payment::withoutTenantScope()->sole()->amount_cents);
        $this->assertSame(4500, $this->fake->charges[0]['amount_cents']);
        $this->assertSame(['DEZ', 'FRETE'], $this->couponCodes($order));
    }

    public function test_a_coupon_field_in_the_json_does_not_change_the_total(): void
    {
        $product = $this->product($this->tenant, 5000);
        $this->percentCoupon('DEZ');
        $this->percentCoupon('QUASE', 9000);

        $this->pay($product, ['DEZ'], [
            'coupon' => 'QUASE',
            'coupons' => ['QUASE'],
            'discount_cents' => 4500,
            'fulfillment' => ['type' => 'delivery', 'address' => self::ADDRESS],
        ])->assertOk();

        $order = Order::withoutTenantScope()->sole();
        $this->assertSame(['DEZ'], $this->couponCodes($order));
        $this->assertSame(500, $order->discount_cents);
        $this->assertSame(5300, $order->total_cents);
        $this->assertSame(5300, $this->fake->charges[0]['amount_cents']);
    }

    public function test_a_zero_total_is_pending_and_paid_without_a_payment_or_a_charge(): void
    {
        $product = $this->product($this->tenant, 2000);
        $this->percentCoupon('TOTAL', 10000);
        app(CartService::class)->add($this->tenant, $product->id);
        session()->put(CartService::couponsKey($this->tenant), ['TOTAL']);

        Livewire::test(Checkout::class, ['tenant' => $this->tenant])
            ->set('customer_name', 'Maria')
            ->set('customer_phone', '')
            ->set('customer_email', 'maria@example.com')
            ->set('payment_method', 'cash_on_delivery')
            ->call('placeOrderManual')
            ->assertHasNoErrors()
            ->assertRedirectToRoute('tenant.home', ['tenant' => 'loja-cupom']);

        $manual = Order::withoutTenantScope()->sole();
        $this->assertSame(OrderStatus::PENDING, $manual->status);
        $this->assertSame(PaymentStatus::PAID, $manual->payment_status);
        $this->assertSame(0, $manual->total_cents);
        $this->assertSame(0, Payment::withoutTenantScope()->count());
        $this->assertSame([], $this->fake->charges);

        $this->pay($product, ['TOTAL'])
            ->assertOk()
            ->assertExactJson(['ok' => true, 'free' => true]);

        $online = Order::withoutTenantScope()->where('payment_method', 'mp_pix')->sole();
        $this->assertSame(OrderStatus::PENDING, $online->status);
        $this->assertSame(PaymentStatus::PAID, $online->payment_status);
        $this->assertSame(0, $online->total_cents);
        $this->assertSame(0, Payment::withoutTenantScope()->count());
        $this->assertSame([], $this->fake->charges);
        $this->assertSame(['TOTAL'], session(TenantPaymentController::retryCouponsKey($this->tenant)));
        $this->assertSame([], app(CartService::class)->coupons($this->tenant));

        $script = (string) file_get_contents(resource_path('views/livewire/tenant/checkout.blade.php'));
        $this->assertStringContainsString('const free = json.free === true;', $script);
        $this->assertStringContainsString("isPix: !free && !!activePayload && activePayload.flow === 'direct'", $script);
        $this->assertStringContainsString("if (free || json.status === 'approved')", $script);
    }

    public function test_pay_online_with_a_zero_total_does_not_open_checkout_and_closes_like_manual(): void
    {
        $product = $this->product($this->tenant, 2000);
        $this->percentCoupon('TOTAL', 10000);
        app(CartService::class)->add($this->tenant, $product->id);
        session()->put(CartService::couponsKey($this->tenant), ['TOTAL']);

        Livewire::test(Checkout::class, ['tenant' => $this->tenant])
            ->set('customer_name', 'Maria')
            ->set('customer_phone', '(11) 99999-9999')
            ->set('customer_email', 'maria@example.com')
            ->set('payment_method', 'mp_pix')
            ->call('payOnline')
            ->assertHasNoErrors()
            ->assertNotDispatched('checkout-mp-pay')
            ->assertRedirectToRoute('tenant.home', ['tenant' => 'loja-cupom']);

        $order = Order::withoutTenantScope()->sole();
        $this->assertSame('mp_pix', $order->payment_method);
        $this->assertSame(OrderStatus::PENDING, $order->status);
        $this->assertSame(PaymentStatus::PAID, $order->payment_status);
        $this->assertSame(0, $order->total_cents);
        $this->assertSame(0, Payment::withoutTenantScope()->count());
        $this->assertSame([], $this->fake->charges);
        $this->assertSame([], app(CartService::class)->items($this->tenant));
        $this->assertSame([], app(CartService::class)->coupons($this->tenant));
    }

    public function test_retry_after_cancellation_restores_the_codes_in_session_order(): void
    {
        $product = $this->product($this->tenant, 5000);
        $this->percentCoupon('ZZZ');
        $this->percentCoupon('AAA');

        $this->pay($product, ['ZZZ', 'AAA'])->assertOk();

        $this->assertSame(['ZZZ', 'AAA'], session(TenantPaymentController::retryCouponsKey($this->tenant)));
        $this->assertSame([], app(CartService::class)->coupons($this->tenant));

        $order = Order::withoutTenantScope()->sole();
        $order->forceFill(['status' => OrderStatus::CANCELLED])->save();

        Livewire::test(Checkout::class, ['tenant' => $this->tenant])
            ->call('retryAfterCancellation')
            ->assertRedirectToRoute('tenant.checkout', ['tenant' => 'loja-cupom']);

        $this->assertSame(['ZZZ', 'AAA'], app(CartService::class)->coupons($this->tenant));
        $items = app(CartService::class)->items($this->tenant);
        $this->assertSame([['product_id' => $product->id, 'qty' => 1]], $items);
        $this->assertNull(session(TenantPaymentController::orderKey($this->tenant)));
        $this->assertNull(session(TenantPaymentController::retryCartKey($this->tenant)));
        $this->assertNull(session(TenantPaymentController::retryCouponsKey($this->tenant)));
    }

    /**
     * @param  list<string>  $codes
     * @param  array<string, mixed>  $body
     */
    private function pay(Product $product, array $codes, array $body = []): TestResponse
    {
        $session = $this->checkoutSession($this->tenant, $product);
        $session[CartService::couponsKey($this->tenant)] = $codes;

        return $this
            ->withSession($session)
            ->postJson('/loja-cupom/process_payment', $this->processPaymentBody($body));
    }

    private function percentCoupon(string $code, int $percentBps = 1000): Coupon
    {
        return Coupon::factory()->create([
            'tenant_id' => $this->tenant->id,
            'code' => $code,
            'status' => CouponStatus::PUBLISHED,
            'discount_type' => CouponDiscountType::PERCENT,
            'percent_bps' => $percentBps,
            'amount_cents' => null,
            'free_shipping' => false,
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

    /**
     * @return list<string>
     */
    private function couponCodes(Order $order): array
    {
        return OrderCoupon::query()
            ->where('order_id', $order->id)
            ->orderBy('position')
            ->pluck('code')
            ->all();
    }
}
