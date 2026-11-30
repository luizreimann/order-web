<?php

namespace Tests\Feature\Admin;

use App\Enums\CouponStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\Role;
use App\Livewire\Admin\Coupons\Form;
use App\Livewire\Admin\Coupons\Index;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderCoupon;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\User;
use App\Services\CartService;
use App\Services\OrderService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\Feature\Tenancy\Support\InteractsWithLivewireEndpoint;
use Tests\TestCase;

/**
 * Apagar cupom é hard delete. A lista e o formulário confirmam; o pedido gravado fica.
 */
class CouponDeleteTest extends TestCase
{
    use InteractsWithLivewireEndpoint, RefreshDatabase;

    private Tenant $tenant;

    private Tenant $other;

    private User $admin;

    private CartService $cart;

    private OrderService $orders;

    private const CONFIRM = 'Tem certeza que deseja excluir este cupom?';

    /** @var array<string, string> */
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

        $this->withoutVite();

        $this->tenant = Tenant::factory()->create([
            'slug' => 'tenant-a',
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
            ],
        ]);
        $this->other = Tenant::factory()->create(['slug' => 'tenant-b', 'is_active' => true]);
        $this->admin = User::factory()->create([
            'tenant_id' => $this->tenant->id,
            'role' => Role::TenantAdmin,
        ]);

        $this->actingAs($this->admin, 'tenant_admin');
        app(TenantContext::class)->set($this->tenant);

        $this->cart = new CartService;
        $this->orders = new OrderService;
    }

    public function test_list_and_form_have_wire_confirm(): void
    {
        $coupon = $this->coupon('VERAO');

        $index = Livewire::test(Index::class, ['tenant' => $this->tenant])->html();
        $form = Livewire::test(Form::class, [
            'tenant' => $this->tenant,
            'couponId' => $coupon->id,
        ])->html();
        $create = Livewire::test(Form::class, ['tenant' => $this->tenant])->html();

        $this->assertStringContainsString('wire:confirm="'.self::CONFIRM.'"', $index);
        $this->assertStringContainsString('wire:click="delete(\''.$coupon->id.'\')"', $index);
        $this->assertStringContainsString('wire:confirm="'.self::CONFIRM.'"', $form);
        $this->assertStringContainsString('wire:click="delete"', $form);
        $this->assertStringNotContainsString('wire:confirm', $create);
    }

    public function test_delete_removes_the_coupon_from_the_list_and_the_code_can_be_registered_again(): void
    {
        $coupon = $this->coupon('VERAO');
        $product = Product::factory()->create([
            'tenant_id' => $this->tenant->id,
            'price_cents' => 5000,
        ]);

        Livewire::test(Index::class, ['tenant' => $this->tenant])
            ->assertSee('VERAO')
            ->call('delete', $coupon->id)
            ->assertDontSee('VERAO')
            ->assertSee('Nenhum cupom cadastrado.');

        $this->assertNull(Coupon::query()->find($coupon->id));

        $this->cart->add($this->tenant, $product->id);
        $this->assertSame('não encontrado', $this->cart->applyCoupon($this->tenant, 'verao'));
        $this->assertSame([], $this->cart->coupons($this->tenant));

        Livewire::test(Form::class, ['tenant' => $this->tenant])
            ->set('code', 'verao')
            ->set('description', 'De novo')
            ->set('status', 'published')
            ->set('discount_type', 'percent')
            ->set('discount_value', '10')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('tenant.admin.coupons.index', ['tenant' => $this->tenant->slug]));

        $again = Coupon::query()->where('tenant_id', $this->tenant->id)->where('code', 'VERAO')->firstOrFail();
        $this->assertNotSame($coupon->id, $again->id);
        $this->assertSame('De novo', $again->description);
    }

    public function test_form_delete_removes_the_open_coupon(): void
    {
        $coupon = $this->coupon('ABERTO');

        Livewire::test(Form::class, ['tenant' => $this->tenant, 'couponId' => $coupon->id])
            ->call('delete')
            ->assertRedirect(route('tenant.admin.coupons.index', ['tenant' => $this->tenant->slug]));

        $this->assertNull(Coupon::query()->find($coupon->id));

        Livewire::test(Index::class, ['tenant' => $this->tenant])
            ->assertDontSee('ABERTO')
            ->assertSee('Nenhum cupom cadastrado.');
    }

    public function test_who_cannot_manage_catalog_and_the_other_store_do_not_delete(): void
    {
        $coupon = $this->coupon('VERAO');
        $other = app(TenantContext::class)->runFor($this->other, fn () => Coupon::factory()->create([
            'tenant_id' => $this->other->id,
            'code' => 'VERAO',
            'status' => CouponStatus::PUBLISHED,
        ]));

        $index = $this->get('/tenant-a/admin/cupons')->assertOk();
        $indexSnapshot = $this->snapshotFor((string) $index->getContent(), 'admin.coupons');

        $this->callLivewire($indexSnapshot, 'delete', [$other->id])->assertNotFound();
        $this->get('/tenant-a/admin/cupons/'.$other->id.'/editar')->assertNotFound();

        $form = $this->get('/tenant-a/admin/cupons/'.$coupon->id.'/editar')->assertOk();
        $formSnapshot = $this->snapshotFor((string) $form->getContent(), 'admin.coupons.form');

        Gate::before(fn ($user = null, string $ability = '') => $ability === 'manageCatalog' ? false : null);

        $this->callLivewire($indexSnapshot, 'delete', [$coupon->id])->assertForbidden();
        $this->callLivewire($formSnapshot, 'delete')->assertForbidden();

        $this->assertSame('VERAO', Coupon::query()->find($coupon->id)?->code);
        $kept = app(TenantContext::class)->runFor($this->other, fn () => Coupon::query()->find($other->id));
        $this->assertSame('VERAO', $kept?->code);
        $this->assertSame($this->other->id, $kept?->tenant_id);
    }

    public function test_recorded_order_keeps_code_discount_and_fee_and_reopens_with_the_coupon_deleted(): void
    {
        $product = Product::factory()->create([
            'tenant_id' => $this->tenant->id,
            'price_cents' => 5000,
        ]);
        $coupon = $this->coupon('VERAO', ['usage_limit' => 1]);

        $this->cart->add($this->tenant, $product->id);
        $this->assertNull($this->cart->applyCoupon($this->tenant, 'VERAO'));

        $order = $this->orders->createFromCart(
            $this->tenant,
            ['name' => 'Ana', 'email' => 'ana@example.com', 'phone' => '(11) 98888-7777'],
            [['product_id' => $product->id, 'qty' => 1]],
            'cash_on_delivery',
            ['provider' => 'manual'],
            ['type' => 'delivery', 'address' => self::ADDRESS],
            [],
            ['VERAO'],
        );

        $this->assertSame(500, $order->discount_cents);
        $this->assertSame(800, $order->delivery_fee_cents);

        $order = $this->orders->updateOrder(
            $order,
            OrderStatus::CANCELLED,
            PaymentStatus::UNPAID,
            $order->payment_method,
        );

        Livewire::test(Index::class, ['tenant' => $this->tenant])->call('delete', $coupon->id);

        $order->refresh();
        $row = OrderCoupon::query()->where('order_id', $order->id)->firstOrFail();

        $this->assertNull(Coupon::query()->find($coupon->id));
        $this->assertNull($row->coupon_id);
        $this->assertSame('VERAO', $row->code);
        $this->assertSame(500, $row->discount_cents);
        $this->assertSame(500, $order->discount_cents);
        $this->assertSame(800, $order->delivery_fee_cents);
        $this->assertSame(5300, $order->total_cents);

        $replacement = $this->coupon('VERAO', ['usage_limit' => 1, 'percent_bps' => 5000]);
        $blocking = Order::factory()->create([
            'tenant_id' => $this->tenant->id,
            'status' => OrderStatus::PENDING,
            'customer_phone' => '11988887777',
        ]);
        OrderCoupon::query()->create([
            'tenant_id' => $this->tenant->id,
            'order_id' => $blocking->id,
            'coupon_id' => $replacement->id,
            'code' => 'VERAO',
            'discount_cents' => 2500,
            'free_shipping' => false,
            'customer_phone' => '11988887777',
            'position' => 0,
        ]);

        $reopened = $this->orders->updateOrder(
            $order->fresh(),
            OrderStatus::PENDING,
            PaymentStatus::UNPAID,
            $order->payment_method,
        );

        $row->refresh();

        $this->assertSame(OrderStatus::PENDING, $reopened->status);
        $this->assertSame(500, $reopened->discount_cents);
        $this->assertSame(800, $reopened->delivery_fee_cents);
        $this->assertSame(5300, $reopened->total_cents);
        $this->assertNull($row->coupon_id);
        $this->assertSame('VERAO', $row->code);
        $this->assertSame(500, $row->discount_cents);
        $this->assertSame($replacement->id, OrderCoupon::query()->where('order_id', $blocking->id)->value('coupon_id'));
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function coupon(string $code, array $overrides = []): Coupon
    {
        return Coupon::factory()->create(array_merge([
            'tenant_id' => $this->tenant->id,
            'code' => $code,
            'status' => CouponStatus::PUBLISHED,
            'percent_bps' => 1000,
        ], $overrides));
    }
}
