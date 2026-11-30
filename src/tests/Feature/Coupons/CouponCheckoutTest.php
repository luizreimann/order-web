<?php

namespace Tests\Feature\Coupons;

use App\Enums\CouponDiscountType;
use App\Enums\CouponStatus;
use App\Livewire\Tenant\Cart;
use App\Livewire\Tenant\Checkout;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderCoupon;
use App\Models\Product;
use App\Models\Tenant;
use App\Services\CartService;
use App\Services\CustomerAuthService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\Feature\Payments\Support\InteractsWithMercadoPago;
use Tests\Feature\Tenancy\Support\InteractsWithLivewireEndpoint;
use Tests\TestCase;

/**
 * Cupom na tela do carrinho e do checkout. O desconto não viaja em propriedade pública.
 */
class CouponCheckoutTest extends TestCase
{
    use InteractsWithLivewireEndpoint, InteractsWithMercadoPago, RefreshDatabase;

    private const DESCRIPTION = 'DESCRICAO-SO-DA-LOJA';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_the_cart_shows_subtotal_discount_and_product_total_without_a_fee(): void
    {
        $tenant = $this->store(['delivery' => ['enabled' => true, 'default_fee_cents' => 800]]);
        $product = $this->sell($tenant, 5000);
        app(CartService::class)->add($tenant, $product->id);
        $this->percentCoupon($tenant, 'DEZ');

        $html = Livewire::test(Cart::class, ['tenant' => $tenant])
            ->set('coupon', '  dez ')
            ->call('applyCoupon')
            ->assertHasNoErrors()
            ->assertSee('DEZ')
            ->assertDontSee(self::DESCRIPTION)
            ->assertSeeHtml('id="cartSubtotal">R$ 50,00')
            ->assertSeeHtml('id="cartDiscount">- R$ 5,00')
            ->assertSeeHtml('id="cartProductTotal">R$ 45,00')
            ->html();

        $this->assertStringNotContainsString('id="feeLine"', $html);
        $this->assertStringNotContainsString('Taxa de entrega', $html);
        $this->assertStringNotContainsString('Taxa de retirada', $html);
        $this->assertSame(['DEZ'], app(CartService::class)->coupons($tenant));
    }

    public function test_the_cart_warns_that_delivery_becomes_free_and_does_not_show_a_fee(): void
    {
        $tenant = $this->store(['delivery' => ['enabled' => true, 'default_fee_cents' => 800]]);
        $product = $this->sell($tenant, 2500);
        app(CartService::class)->add($tenant, $product->id);
        $this->freeShippingCoupon($tenant, 'FRETE');

        $html = Livewire::test(Cart::class, ['tenant' => $tenant])
            ->set('coupon', 'frete')
            ->call('applyCoupon')
            ->assertSee('A entrega fica grátis.')
            ->assertSeeHtml('id="freeShippingNotice"')
            ->html();

        $this->assertStringNotContainsString('id="feeLine"', $html);
        $this->assertStringNotContainsString('Taxa', $html);
    }

    public function test_the_store_minimum_ignores_the_discount(): void
    {
        $tenant = $this->store(['delivery' => ['minimum_order_cents' => 6000]]);
        $product = $this->sell($tenant, 5000);
        app(CartService::class)->add($tenant, $product->id);
        $this->fixedCoupon($tenant, 'DEZREAIS', 1000);

        $cart = Livewire::test(Cart::class, ['tenant' => $tenant])
            ->set('coupon', 'DEZREAIS')
            ->call('applyCoupon')
            ->assertSee('Pedido mínimo de R$ 60,00. Faltam R$ 10,00.')
            ->assertDontSee('Faltam R$ 20,00.');

        $this->assertMatchesRegularExpression(
            '/<button[^>]*disabled[^>]*>(?:<!--.*?-->|\s)*Ir para a encomenda/s',
            $cart->html(),
        );

        Livewire::test(Checkout::class, ['tenant' => $tenant])
            ->assertSee('Pedido mínimo de R$ 60,00. Faltam R$ 10,00.')
            ->assertDontSee('Faltam R$ 20,00.');
    }

    public function test_store_free_delivery_stays_on_the_subtotal_before_the_coupon(): void
    {
        $tenant = $this->store([
            'pickup' => ['enabled' => true, 'fee_cents' => 300],
            'delivery' => [
                'enabled' => true,
                'default_fee_cents' => 800,
                'free_delivery_above_cents' => 4500,
            ],
        ]);
        $product = $this->sell($tenant, 5000);
        app(CartService::class)->add($tenant, $product->id);
        $this->fixedCoupon($tenant, 'DEZREAIS', 1000);

        $delivery = Livewire::test(Checkout::class, ['tenant' => $tenant])
            ->set('coupon', 'DEZREAIS')
            ->call('applyCoupon')
            ->set('fulfillment_type', 'delivery')
            ->assertSee('Entrega grátis')
            ->assertSeeHtml('id="feeAmount">R$ 0,00')
            ->assertSeeHtml('id="discountAmount">- R$ 10,00')
            ->assertSeeHtml('id="orderTotal">R$ 40,00')
            ->assertDontSee('Taxa de entrega');

        $delivery->set('fulfillment_type', 'pickup')
            ->assertSee('Taxa de retirada')
            ->assertSeeHtml('id="feeAmount">R$ 3,00')
            ->assertSeeHtml('id="orderTotal">R$ 43,00')
            ->assertDontSee('Entrega grátis');
    }

    public function test_a_coupon_without_free_shipping_does_not_grant_the_store_free_delivery(): void
    {
        $tenant = $this->store([
            'pickup' => ['enabled' => false],
            'delivery' => [
                'enabled' => true,
                'default_fee_cents' => 800,
                'free_delivery_above_cents' => 4500,
            ],
        ]);
        $product = $this->sell($tenant, 4000);
        app(CartService::class)->add($tenant, $product->id);
        $this->fixedCoupon($tenant, 'CINCO', 500);

        Livewire::test(Checkout::class, ['tenant' => $tenant])
            ->set('coupon', 'CINCO')
            ->call('applyCoupon')
            ->assertSee('Taxa de entrega')
            ->assertDontSee('Entrega grátis')
            ->assertSeeHtml('id="feeAmount">R$ 8,00')
            ->assertSeeHtml('id="orderTotal">R$ 43,00');
    }

    public function test_the_checkout_shows_subtotal_discount_fee_and_total(): void
    {
        $tenant = $this->store([
            'pickup' => ['enabled' => false],
            'delivery' => ['enabled' => true, 'default_fee_cents' => 800],
        ]);
        $product = $this->sell($tenant, 5000);
        app(CartService::class)->add($tenant, $product->id);
        $this->percentCoupon($tenant, 'DEZ');

        Livewire::test(Checkout::class, ['tenant' => $tenant])
            ->set('coupon', 'DEZ')
            ->call('applyCoupon')
            ->assertSeeHtml('id="checkoutSubtotal">R$ 50,00')
            ->assertSeeHtml('id="discountAmount">- R$ 5,00')
            ->assertSee('Taxa de entrega')
            ->assertSeeHtml('id="feeAmount">R$ 8,00')
            ->assertSeeHtml('id="orderTotal">R$ 53,00')
            ->assertDontSee(self::DESCRIPTION);
    }

    public function test_free_shipping_zeroes_delivery_and_not_pickup(): void
    {
        $tenant = $this->store([
            'pickup' => ['enabled' => true, 'fee_cents' => 300],
            'delivery' => ['enabled' => true, 'default_fee_cents' => 800],
        ]);
        $product = $this->sell($tenant, 5000);
        app(CartService::class)->add($tenant, $product->id);
        $this->freeShippingCoupon($tenant, 'FRETE');
        $this->percentCoupon($tenant, 'DEZ');

        $checkout = Livewire::test(Checkout::class, ['tenant' => $tenant])
            ->set('fulfillment_type', 'delivery')
            ->set('coupon', 'FRETE')
            ->call('applyCoupon')
            ->assertHasNoErrors()
            ->assertSee('Entrega grátis')
            ->assertSeeHtml('id="feeAmount">R$ 0,00')
            ->assertSeeHtml('id="orderTotal">R$ 50,00');

        $checkout->set('fulfillment_type', 'pickup')
            ->assertHasErrors(['coupon' => 'não altera este pedido'])
            ->assertSee('Taxa de retirada')
            ->assertSeeHtml('id="feeAmount">R$ 3,00')
            ->assertSeeHtml('id="orderTotal">R$ 53,00');

        $this->assertSame([], app(CartService::class)->coupons($tenant));

        $checkout->set('fulfillment_type', 'delivery')
            ->set('coupon', 'DEZ')
            ->call('applyCoupon')
            ->set('coupon', 'FRETE')
            ->call('applyCoupon')
            ->assertSeeHtml('id="discountAmount">- R$ 5,00')
            ->assertSeeHtml('id="feeAmount">R$ 0,00')
            ->assertSeeHtml('id="orderTotal">R$ 45,00');

        $checkout->set('fulfillment_type', 'pickup')
            ->assertHasErrors(['coupon' => 'não altera este pedido'])
            ->assertSeeHtml('id="discountAmount">- R$ 5,00')
            ->assertSeeHtml('id="feeAmount">R$ 3,00')
            ->assertSeeHtml('id="orderTotal">R$ 48,00');

        $this->assertSame(['DEZ'], app(CartService::class)->coupons($tenant));
    }

    public function test_changing_coupon_quantity_product_or_fulfillment_resends_checkout_init(): void
    {
        $tenant = $this->mpTenant('cupom-mp');
        $settings = $tenant->settings;
        $settings['pickup'] = ['enabled' => true, 'fee_cents' => 300];
        $settings['delivery'] = [
            'enabled' => true,
            'default_fee_cents' => 800,
            'regions' => [
                ['id' => 'r-centro', 'name' => 'Centro', 'fee_cents' => 500, 'active' => true],
                ['id' => 'r-alto', 'name' => 'Bairro Alto', 'fee_cents' => 900, 'active' => true],
            ],
        ];
        $tenant->update(['settings' => $settings]);
        $tenant->refresh();

        $product = $this->sell($tenant, 2500);
        app(CartService::class)->add($tenant, $product->id, 2);
        $this->percentCoupon($tenant, 'DEZ');

        $checkout = Livewire::test(Checkout::class, ['tenant' => $tenant])
            ->set('fulfillment_type', 'delivery')
            ->set('region_id', 'r-alto')
            ->set('coupon', 'DEZ')
            ->call('applyCoupon');

        $this->assertEqualsWithDelta(54.0, $this->lastInitAmount($checkout), 0.001);

        $checkout->call('removeCoupon', 'DEZ');
        $this->assertEqualsWithDelta(59.0, $this->lastInitAmount($checkout), 0.001);

        $checkout->set('coupon', 'DEZ')->call('applyCoupon');
        $this->assertEqualsWithDelta(54.0, $this->lastInitAmount($checkout), 0.001);

        $checkout->call('increment', $product->id);
        $this->assertEqualsWithDelta(76.5, $this->lastInitAmount($checkout), 0.001);

        $checkout->set('region_id', 'r-centro');
        $this->assertEqualsWithDelta(72.5, $this->lastInitAmount($checkout), 0.001);

        $checkout->set('fulfillment_type', 'pickup');
        $this->assertEqualsWithDelta(70.5, $this->lastInitAmount($checkout), 0.001);

        $checkout->call('remove', $product->id);
        $this->assertEqualsWithDelta(3.0, $this->lastInitAmount($checkout), 0.001);
    }

    public function test_place_order_manual_stores_the_discount_the_fee_and_the_form_phone(): void
    {
        $tenant = $this->store([
            'pickup' => ['enabled' => false],
            'delivery' => ['enabled' => true, 'default_fee_cents' => 800],
            'address' => ['city' => 'Curitiba', 'state' => 'PR'],
        ]);
        $product = $this->sell($tenant, 5000);
        app(CartService::class)->add($tenant, $product->id);
        $this->percentCoupon($tenant, 'DEZ', ['phones' => ['11988887777'], 'free_shipping' => true]);

        Livewire::test(Checkout::class, ['tenant' => $tenant])
            ->set('customer_name', 'Ana')
            ->set('customer_email', 'ana@example.com')
            ->set('customer_phone', '')
            ->set('coupon', 'DEZ')
            ->call('applyCoupon')
            ->assertHasErrors(['coupon' => 'informe o telefone']);

        $this->assertSame([], app(CartService::class)->coupons($tenant));

        Livewire::test(Checkout::class, ['tenant' => $tenant])
            ->set('customer_name', 'Ana')
            ->set('customer_email', 'ana@example.com')
            ->set('customer_phone', '(11) 98888-7777')
            ->set('coupon', 'DEZ')
            ->call('applyCoupon')
            ->assertHasNoErrors()
            ->set('address_line1', 'Rua das Flores, 120')
            ->set('address_city', 'Curitiba')
            ->set('address_state', 'PR')
            ->call('placeOrderManual')
            ->assertHasNoErrors()
            ->assertRedirect(route('tenant.home', ['tenant' => $tenant->slug]));

        $order = Order::withoutTenantScope()->sole();
        $row = OrderCoupon::query()->where('order_id', $order->id)->sole();

        $this->assertSame(5000, $order->subtotal_cents);
        $this->assertSame(500, $order->discount_cents);
        $this->assertSame(0, $order->delivery_fee_cents);
        $this->assertSame(4500, $order->total_cents);
        $this->assertSame('DEZ', $row->code);
        $this->assertSame(500, $row->discount_cents);
        $this->assertTrue($row->free_shipping);
        $this->assertSame('11988887777', $row->customer_phone);
        $this->assertSame([], app(CartService::class)->items($tenant));
        $this->assertSame([], app(CartService::class)->coupons($tenant));
    }

    public function test_a_coupon_that_fails_at_close_does_not_save_and_leaves_the_session(): void
    {
        $tenant = $this->store();
        $product = $this->sell($tenant, 5000);
        app(CartService::class)->add($tenant, $product->id);
        $coupon = $this->percentCoupon($tenant, 'DEZ');

        $checkout = Livewire::test(Checkout::class, ['tenant' => $tenant])
            ->set('customer_name', 'Ana')
            ->set('customer_email', 'ana@example.com')
            ->set('coupon', 'DEZ')
            ->call('applyCoupon')
            ->assertHasNoErrors();

        $coupon->update([
            'expires_on' => Carbon::now('America/Sao_Paulo')->subDay()->toDateString(),
        ]);

        $checkout->call('placeOrderManual')
            ->assertHasErrors(['coupon' => 'vencido'])
            ->assertNoRedirect();

        $this->assertSame(0, Order::withoutTenantScope()->count());
        $this->assertSame(0, OrderCoupon::query()->count());
        $this->assertSame([], app(CartService::class)->coupons($tenant));
        $this->assertSame([['product_id' => $product->id, 'qty' => 1]], app(CartService::class)->items($tenant));
    }

    public function test_the_description_is_absent_and_draft_or_another_store_does_not_enter(): void
    {
        $tenant = $this->store();
        $other = Tenant::factory()->create();
        $product = $this->sell($tenant, 5000);
        app(CartService::class)->add($tenant, $product->id);
        $this->percentCoupon($tenant, 'RASCUNHO', [
            'status' => CouponStatus::DRAFT,
            'description' => 'RASCUNHO-SECRETO',
        ]);
        Coupon::factory()->create([
            'tenant_id' => $other->id,
            'code' => 'VIZINHO',
            'description' => 'OUTRA-LOJA',
            'status' => CouponStatus::PUBLISHED,
        ]);

        foreach ([Cart::class, Checkout::class] as $component) {
            Livewire::test($component, ['tenant' => $tenant])
                ->set('coupon', 'rascunho')
                ->call('applyCoupon')
                ->assertHasErrors(['coupon' => 'não está disponível'])
                ->assertDontSee('RASCUNHO-SECRETO')
                ->set('coupon', 'vizinho')
                ->call('applyCoupon')
                ->assertHasErrors(['coupon' => 'não encontrado'])
                ->assertDontSee('OUTRA-LOJA');
        }

        $this->assertSame([], app(CartService::class)->coupons($tenant));
    }

    public function test_the_product_page_does_not_show_the_compare_at_price(): void
    {
        $tenant = $this->store();
        $product = Product::factory()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Bolo de pote',
            'slug' => 'bolo-de-pote',
            'description' => 'Doce de leite',
            'price_cents' => 1000,
            'compare_at_cents' => 3333,
            'is_active' => true,
        ]);

        $this->get('/'.$tenant->slug.'/p/'.$product->slug)
            ->assertOk()
            ->assertSee('R$ 10,00')
            ->assertDontSee('33,33')
            ->assertDontSee('33.33');
    }

    public function test_phone_spellings_pass_and_a_missing_phone_blocks_list_and_per_customer_limit(): void
    {
        $tenant = $this->store();
        $product = $this->sell($tenant, 5000);
        app(CartService::class)->add($tenant, $product->id);
        $this->percentCoupon($tenant, 'LISTA', ['phones' => ['11988887777']]);
        $this->percentCoupon($tenant, 'CLIENTE', ['usage_limit_per_customer' => 1]);

        $checkout = $this->checkout($tenant);

        $checkout->set('customer_phone', '')->set('coupon', 'LISTA')->call('applyCoupon')
            ->assertHasErrors(['coupon' => 'informe o telefone']);
        $this->assertSame([], app(CartService::class)->coupons($tenant));

        $checkout->set('coupon', 'CLIENTE')->call('applyCoupon')
            ->assertHasErrors(['coupon' => 'informe o telefone']);
        $this->assertSame([], app(CartService::class)->coupons($tenant));

        $checkout->set('customer_phone', '11900000000')->set('coupon', 'LISTA')->call('applyCoupon')
            ->assertHasErrors(['coupon' => 'não é para este telefone']);
        $this->assertSame([], app(CartService::class)->coupons($tenant));

        foreach (['(11) 98888-7777', '11988887777'] as $phone) {
            $checkout->set('customer_phone', $phone)->set('coupon', 'LISTA')->call('applyCoupon')
                ->assertHasNoErrors()
                ->assertSeeHtml('id="discountAmount">- R$ 5,00');
            $this->assertSame(['LISTA'], app(CartService::class)->coupons($tenant));
            $checkout->call('removeCoupon', 'LISTA');
        }
    }

    public function test_the_checkout_quote_uses_the_form_phone_not_another_session(): void
    {
        $tenant = $this->store();
        $product = $this->sell($tenant, 5000);
        app(CartService::class)->add($tenant, $product->id);
        $this->percentCoupon($tenant, 'LISTA', ['phones' => ['11988887777']]);

        $this->browseAs($tenant, '11988887777');
        $page = $this->get('/'.$tenant->slug.'/checkout')->assertOk();
        $rejected = $this->callLivewire($this->snapshotFor($page->getContent(), 'tenant.checkout'), 'applyCoupon', [], [
            'coupon' => 'LISTA',
            'customer_phone' => '11900000000',
        ]);
        $rejectedHtml = $this->componentHtml($rejected);

        $this->assertStringContainsString('não é para este telefone', $rejectedHtml);
        $this->assertSame([], app(CartService::class)->coupons($tenant));

        $this->browseAs($tenant, '11900000000');
        $again = $this->get('/'.$tenant->slug.'/checkout')->assertOk();
        $accepted = $this->callLivewire($this->snapshotFor($again->getContent(), 'tenant.checkout'), 'applyCoupon', [], [
            'coupon' => 'LISTA',
            'customer_phone' => '(11) 98888-7777',
        ]);
        $acceptedHtml = $this->componentHtml($accepted);

        $this->assertStringContainsString('id="discountAmount">- R$ 5,00', $acceptedHtml);
        $this->assertStringNotContainsString(self::DESCRIPTION, $acceptedHtml);
        $this->assertSame(['LISTA'], app(CartService::class)->coupons($tenant));
    }

    public function test_applying_on_one_screen_shows_on_the_other_and_clear_removes_the_codes(): void
    {
        $tenant = $this->store([
            'pickup' => ['enabled' => false],
            'delivery' => ['enabled' => true, 'default_fee_cents' => 800],
        ]);
        $product = $this->sell($tenant, 5000);
        app(CartService::class)->add($tenant, $product->id);
        $this->percentCoupon($tenant, 'DEZ');

        Livewire::test(Cart::class, ['tenant' => $tenant])
            ->set('coupon', 'DEZ')
            ->call('applyCoupon')
            ->assertSeeHtml('id="cartDiscount">- R$ 5,00');

        Livewire::test(Checkout::class, ['tenant' => $tenant])
            ->assertSee('DEZ')
            ->assertSeeHtml('id="discountAmount">- R$ 5,00')
            ->assertSeeHtml('id="orderTotal">R$ 53,00')
            ->call('removeCoupon', 'DEZ')
            ->assertSeeHtml('id="discountAmount">R$ 0,00')
            ->assertSeeHtml('id="orderTotal">R$ 58,00');

        $this->assertSame([], app(CartService::class)->coupons($tenant));

        Livewire::test(Cart::class, ['tenant' => $tenant])
            ->set('coupon', 'DEZ')
            ->call('applyCoupon')
            ->call('clear');

        $this->assertSame([], app(CartService::class)->items($tenant));
        $this->assertSame([], app(CartService::class)->coupons($tenant));
    }

    public function test_an_empty_code_asks_for_the_code_and_does_not_enter(): void
    {
        $tenant = $this->store();
        $product = $this->sell($tenant, 1000);
        app(CartService::class)->add($tenant, $product->id);

        Livewire::test(Cart::class, ['tenant' => $tenant])
            ->set('coupon', '   ')
            ->call('applyCoupon')
            ->assertHasErrors(['coupon' => 'Informe o código.']);

        $this->assertSame([], app(CartService::class)->coupons($tenant));
        $this->assertSame(0, Coupon::query()->count());
    }

    public function test_individual_use_keeps_the_first_and_the_last_absorbs_the_excess(): void
    {
        $tenant = $this->store();
        $product = $this->sell($tenant, 5000);
        app(CartService::class)->add($tenant, $product->id);
        $this->percentCoupon($tenant, 'SOZINHO', ['individual_use' => true]);
        $this->percentCoupon($tenant, 'DEZ');
        $this->fixedCoupon($tenant, 'CEM', 10000);

        $cart = Livewire::test(Cart::class, ['tenant' => $tenant])
            ->set('coupon', 'SOZINHO')
            ->call('applyCoupon')
            ->set('coupon', 'DEZ')
            ->call('applyCoupon')
            ->assertHasErrors(['coupon' => 'não pode combinar']);

        $this->assertSame(['SOZINHO'], app(CartService::class)->coupons($tenant));

        $cart->call('removeCoupon', 'SOZINHO')
            ->set('coupon', 'DEZ')
            ->call('applyCoupon')
            ->set('coupon', 'CEM')
            ->call('applyCoupon')
            ->assertHasNoErrors()
            ->assertSee('DEZ')
            ->assertSee('CEM')
            ->assertSeeHtml('id="cartDiscount">- R$ 50,00')
            ->assertSeeHtml('id="cartProductTotal">R$ 0,00');

        $this->assertSame(['DEZ', 'CEM'], app(CartService::class)->coupons($tenant));
    }

    private function store(array $settings = []): Tenant
    {
        return Tenant::factory()->create([
            'slug' => 'loja-cupom',
            'is_active' => true,
            'settings' => array_replace_recursive([
                'payment' => ['methods' => [[
                    'id' => 'cash_on_delivery',
                    'provider' => 'manual',
                    'label' => 'Dinheiro',
                    'enabled' => true,
                ]]],
            ], $settings),
        ]);
    }

    private function sell(Tenant $tenant, int $priceCents): Product
    {
        return Product::factory()->create([
            'tenant_id' => $tenant->id,
            'price_cents' => $priceCents,
            'description' => 'Doce',
            'is_active' => true,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function percentCoupon(Tenant $tenant, string $code, array $overrides = []): Coupon
    {
        return Coupon::factory()->create(array_merge([
            'tenant_id' => $tenant->id,
            'code' => $code,
            'description' => self::DESCRIPTION,
            'status' => CouponStatus::PUBLISHED,
            'discount_type' => CouponDiscountType::PERCENT,
            'percent_bps' => 1000,
            'amount_cents' => null,
            'free_shipping' => false,
        ], $overrides));
    }

    private function fixedCoupon(Tenant $tenant, string $code, int $amountCents): Coupon
    {
        return Coupon::factory()->create([
            'tenant_id' => $tenant->id,
            'code' => $code,
            'description' => self::DESCRIPTION,
            'status' => CouponStatus::PUBLISHED,
            'discount_type' => CouponDiscountType::FIXED,
            'percent_bps' => null,
            'amount_cents' => $amountCents,
        ]);
    }

    private function freeShippingCoupon(Tenant $tenant, string $code): Coupon
    {
        return Coupon::factory()->create([
            'tenant_id' => $tenant->id,
            'code' => $code,
            'description' => self::DESCRIPTION,
            'status' => CouponStatus::PUBLISHED,
            'discount_type' => CouponDiscountType::FIXED,
            'percent_bps' => null,
            'amount_cents' => null,
            'free_shipping' => true,
        ]);
    }

    private function checkout(Tenant $tenant): Testable
    {
        return Livewire::test(Checkout::class, ['tenant' => $tenant]);
    }

    private function browseAs(Tenant $tenant, string $phone): void
    {
        $auth = app(CustomerAuthService::class);
        $token = $auth->generateSessionToken();
        Customer::factory()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Sessão',
            'email' => 'sessao-'.substr($phone, -4).'@example.com',
            'phone' => $phone,
            'session_token' => $token,
            'is_active' => true,
        ]);

        $this->withCredentials()->withCookie($auth->getCookieName($tenant), $token);
    }

    private function componentHtml(TestResponse $response): string
    {
        $response->assertOk();

        return (string) $response->json('components.0.effects.html');
    }

    private function lastInitAmount(Testable $component): float
    {
        $amount = null;

        foreach ((array) data_get($component->__get('effects'), 'dispatches', []) as $event) {
            if (($event['name'] ?? null) === 'checkout-mp-init') {
                $amount = $event['params'][0]['amount'] ?? null;
            }
        }

        $this->assertNotNull($amount, 'checkout-mp-init não foi reenviado');

        return (float) $amount;
    }
}
