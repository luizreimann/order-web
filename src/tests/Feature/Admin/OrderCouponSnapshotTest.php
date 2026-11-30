<?php

namespace Tests\Feature\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\Role;
use App\Livewire\Admin\Orders\Show;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderCoupon;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use ReflectionMethod;
use ReflectionParameter;
use Tests\TestCase;

/**
 * A ficha mostra o código e o desconto gravados em cada cupom, e a taxa da coluna.
 * Mudar o status não altera esses números. A descrição do cupom não entra.
 */
class OrderCouponSnapshotTest extends TestCase
{
    use RefreshDatabase;

    private const DESCRIPTION = 'DESCRICAO-OCULTA-9f3c';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_the_sheet_lists_each_code_and_discount_and_the_charged_fee_without_the_description(): void
    {
        $tenant = Tenant::factory()->create(['slug' => 'loja-cupom', 'is_active' => true]);
        $this->admin($tenant);
        $order = $this->orderWithTwoCoupons($tenant);

        $screen = Livewire::test(Show::class, [
            'tenant' => $tenant,
            'orderId' => $order->id,
        ]);

        $this->assertSheet($screen->html());

        $screen
            ->set('status', OrderStatus::CONFIRMED->value)
            ->call('updateStatus')
            ->assertHasNoErrors()
            ->assertSee('Pedido atualizado!');

        $this->assertSheet($screen->html());

        $fresh = $order->fresh();
        $this->assertInstanceOf(Order::class, $fresh);
        $this->assertSame(OrderStatus::CONFIRMED, $fresh->status);
        $this->assertSame(5000, $fresh->subtotal_cents);
        $this->assertSame(1750, $fresh->discount_cents);
        $this->assertSame(800, $fresh->delivery_fee_cents);
        $this->assertSame(4050, $fresh->total_cents);

        $rows = OrderCoupon::query()->where('order_id', $order->id)->orderBy('position')->get();
        $this->assertSame(['PRIMEIRO', 'SEGUNDO'], $rows->pluck('code')->all());
        $this->assertSame(500, $rows[0]->discount_cents);
        $this->assertSame(1250, $rows[1]->discount_cents);
        $this->assertSame(self::DESCRIPTION, Coupon::query()->where('code', 'PRIMEIRO')->value('description'));
    }

    public function test_an_order_without_coupons_does_not_list_them(): void
    {
        $tenant = Tenant::factory()->create(['slug' => 'loja-sem-cupom', 'is_active' => true]);
        $this->admin($tenant);
        $order = Order::factory()->create([
            'tenant_id' => $tenant->id,
            'status' => OrderStatus::PENDING,
            'payment_status' => PaymentStatus::UNPAID,
            'fulfillment_type' => 'delivery',
            'subtotal_cents' => 5000,
            'discount_cents' => 0,
            'delivery_fee_cents' => 800,
            'total_cents' => 5800,
        ]);

        $html = Livewire::test(Show::class, [
            'tenant' => $tenant,
            'orderId' => $order->id,
        ])->html();

        $this->assertStringNotContainsString('id="orderCoupons"', $html);
        $this->assertStringNotContainsString(self::DESCRIPTION, $html);
        $this->assertStringContainsString('Desconto', $html);
        $this->assertStringContainsString('Taxa de entrega', $html);
        $this->assertStringContainsString('R$ 8,00', $html);
    }

    public function test_another_store_does_not_see_the_order(): void
    {
        $tenant = Tenant::factory()->create(['slug' => 'loja-cupom', 'is_active' => true]);
        $other = Tenant::factory()->create(['slug' => 'outra-loja', 'is_active' => true]);
        $order = $this->orderWithTwoCoupons($tenant);

        $this->admin($other);

        $this->get('/outra-loja/admin/pedidos/'.$order->id)
            ->assertNotFound()
            ->assertDontSee('PRIMEIRO')
            ->assertDontSee('SEGUNDO')
            ->assertDontSee(self::DESCRIPTION);

        $fresh = Order::withoutTenantScope()->findOrFail($order->id);
        $this->assertSame(1750, $fresh->discount_cents);
        $this->assertSame(800, $fresh->delivery_fee_cents);
        $this->assertSame(
            ['PRIMEIRO', 'SEGUNDO'],
            OrderCoupon::withoutTenantScope()->where('order_id', $order->id)->orderBy('position')->pluck('code')->all(),
        );
    }

    private function assertSheet(string $html): void
    {
        $primeiro = strpos($html, 'PRIMEIRO');
        $segundo = strpos($html, 'SEGUNDO');
        $discount = strpos($html, 'R$ 5,00');
        $secondDiscount = strpos($html, 'R$ 12,50');
        $totalDiscount = strpos($html, 'R$ 17,50');
        $fee = strpos($html, 'R$ 8,00');

        $this->assertNotFalse($primeiro);
        $this->assertNotFalse($segundo);
        $this->assertNotFalse($discount);
        $this->assertNotFalse($secondDiscount);
        $this->assertNotFalse($totalDiscount);
        $this->assertNotFalse($fee);
        $this->assertLessThan($primeiro, $totalDiscount);
        $this->assertLessThan($discount, $primeiro);
        $this->assertLessThan($segundo, $discount);
        $this->assertLessThan($secondDiscount, $segundo);
        $this->assertLessThan($fee, $segundo);
        $this->assertSame(1, substr_count($html, 'PRIMEIRO'));
        $this->assertSame(1, substr_count($html, 'SEGUNDO'));
        $this->assertSame(1, substr_count($html, 'id="orderCoupons"'));
        $this->assertStringContainsString('Taxa de entrega', $html);
        $this->assertStringNotContainsString(self::DESCRIPTION, $html);
        $this->assertStringContainsString('wire:submit.prevent="updateStatus"', $html);
        $this->assertDoesNotMatchRegularExpression('/wire:model(?:\.[A-Za-z]+)?="[^"]*coupon/i', $html);
        $this->assertStringNotContainsString('name="coupon"', $html);

        $method = new ReflectionMethod(Show::class, 'updateStatus');
        $this->assertSame(
            ['orders'],
            array_map(fn (ReflectionParameter $parameter) => $parameter->getName(), $method->getParameters()),
        );
    }

    private function admin(Tenant $tenant): void
    {
        $admin = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => Role::TenantAdmin,
        ]);

        app(TenantContext::class)->set($tenant);
        view()->share('currentTenant', $tenant);
        view()->share('tenantAdmin', $admin);
        $this->actingAs($admin, 'tenant_admin');
    }

    private function orderWithTwoCoupons(Tenant $tenant): Order
    {
        $order = Order::factory()->create([
            'tenant_id' => $tenant->id,
            'status' => OrderStatus::PENDING,
            'payment_status' => PaymentStatus::UNPAID,
            'payment_method' => 'cash_on_delivery',
            'fulfillment_type' => 'delivery',
            'customer_name' => 'Ana',
            'customer_phone' => '11988887777',
            'subtotal_cents' => 5000,
            'discount_cents' => 1750,
            'delivery_fee_cents' => 800,
            'total_cents' => 4050,
        ]);

        $second = Coupon::factory()->create([
            'tenant_id' => $tenant->id,
            'code' => 'SEGUNDO',
            'description' => self::DESCRIPTION,
        ]);
        $first = Coupon::factory()->create([
            'tenant_id' => $tenant->id,
            'code' => 'PRIMEIRO',
            'description' => self::DESCRIPTION,
        ]);

        $this->line($tenant, $order, $second, 'SEGUNDO', 1250, 1);
        $this->line($tenant, $order, $first, 'PRIMEIRO', 500, 0);

        return $order;
    }

    private function line(Tenant $tenant, Order $order, Coupon $coupon, string $code, int $discountCents, int $position): void
    {
        OrderCoupon::query()->create([
            'tenant_id' => $tenant->id,
            'order_id' => $order->id,
            'coupon_id' => $coupon->id,
            'code' => $code,
            'discount_cents' => $discountCents,
            'free_shipping' => false,
            'customer_phone' => '11988887777',
            'position' => $position,
        ]);
    }
}
