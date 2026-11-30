<?php

namespace Tests\Feature\Admin;

use App\Enums\CouponDiscountType;
use App\Enums\CouponStatus;
use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderCoupon;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Percent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\Tenancy\Support\InteractsWithLivewireEndpoint;
use Tests\TestCase;

/**
 * Telas de cupom do admin: lista, formulário e quem pode gravar.
 */
class CouponAdminTest extends TestCase
{
    use InteractsWithLivewireEndpoint, RefreshDatabase;

    private Tenant $tenant;

    private Tenant $other;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $this->tenant = Tenant::factory()->create(['slug' => 'tenant-a', 'is_active' => true]);
        $this->other = Tenant::factory()->create(['slug' => 'tenant-b', 'is_active' => true]);
        $this->admin = User::factory()->create([
            'tenant_id' => $this->tenant->id,
            'role' => Role::TenantAdmin,
        ]);

        $this->actingAs($this->admin, 'tenant_admin');
    }

    public function test_admin_sees_coupons_empty_list_draft_form_saves_and_reopens(): void
    {
        $menu = $this->get('/tenant-a/admin')->assertOk()->getContent();
        $this->assertStringContainsString('Cupons', $menu);
        $this->assertStringContainsString('/tenant-a/admin/cupons', $menu);

        $index = $this->get('/tenant-a/admin/cupons')->assertOk()->getContent();
        $this->assertStringContainsString('Nenhum cupom cadastrado.', $index);
        $this->assertStringContainsString('/tenant-a/admin/cupons/novo', $index);
        $this->assertSame(0, $this->couponsOfStore());

        $create = $this->get('/tenant-a/admin/cupons/novo')->assertOk();
        $draft = $this->formData((string) $create->getContent());
        $this->assertSame('draft', $draft['status']);
        $this->assertSame(0, $this->couponsOfStore());

        $product = Product::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'Bolo']);
        $category = Category::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'Doces']);

        [$response, $errors] = $this->saveNew([
            'code' => 'verao',
            'description' => 'Clientes da manhã',
            'status' => 'published',
            'discount_value' => '10,5',
            'free_shipping' => true,
            'expires_on' => '2026-11-27',
            'minimum_subtotal' => '10,00',
            'maximum_subtotal' => '10,00',
            'individual_use' => true,
            'exclude_sale_items' => true,
            'product_ids' => [$product->id],
            'category_ids' => [$category->id],
            'phonesText' => "(11) 99999-9999\n11999999999\n(21) 98888-7777",
            'usage_limit' => 5,
        ]);

        $this->assertSame([], $errors);
        $this->assertNotNull($response->json('components.0.effects.redirect'));

        $coupon = Coupon::query()->where('tenant_id', $this->tenant->id)->firstOrFail();
        $this->assertSame('VERAO', $coupon->code);
        $this->assertSame('Clientes da manhã', $coupon->description);
        $this->assertSame(CouponStatus::PUBLISHED, $coupon->status);
        $this->assertSame(CouponDiscountType::PERCENT, $coupon->discount_type);
        $this->assertSame(1050, $coupon->percent_bps);
        $this->assertNull($coupon->amount_cents);
        $this->assertTrue($coupon->free_shipping);
        $this->assertSame('2026-11-27', $coupon->expires_on?->format('Y-m-d'));
        $this->assertSame(1000, $coupon->minimum_subtotal_cents);
        $this->assertSame(1000, $coupon->maximum_subtotal_cents);
        $this->assertTrue($coupon->individual_use);
        $this->assertTrue($coupon->exclude_sale_items);
        $this->assertSame(['11999999999', '21988887777'], $coupon->phones);
        $this->assertSame(5, $coupon->usage_limit);
        $this->assertNull($coupon->usage_limit_per_customer);
        $this->assertEqualsCanonicalizing([$product->id], $coupon->products()->pluck('products.id')->all());
        $this->assertEqualsCanonicalizing([$category->id], $coupon->categories()->pluck('categories.id')->all());

        $list = $this->get('/tenant-a/admin/cupons')->assertOk()->getContent();
        $this->assertStringContainsString('VERAO', $list);
        $this->assertStringContainsString('Clientes da manhã', $list);
        $this->assertStringContainsString('10,50%', $list);
        $this->assertStringContainsString('Frete grátis', $list);
        $this->assertStringContainsString('0 / 5', $list);
        $this->assertStringContainsString('27/11/2026', $list);
        $this->assertStringContainsString('Publicado', $list);

        $edit = $this->get('/tenant-a/admin/cupons/'.$coupon->id.'/editar')->assertOk();
        $data = $this->formData((string) $edit->getContent());
        $this->assertSame('VERAO', $data['code']);
        $this->assertSame('Clientes da manhã', $data['description']);
        $this->assertSame('published', $data['status']);
        $this->assertSame('percent', $data['discount_type']);
        $this->assertSame(1050, Percent::toBasisPoints($data['discount_value']));
        $this->assertTrue($data['free_shipping']);
        $this->assertSame('2026-11-27', $data['expires_on']);
        $this->assertSame('10,00', $data['minimum_subtotal']);
        $this->assertSame('10,00', $data['maximum_subtotal']);
        $this->assertStringContainsString('(11) 99999-9999', $data['phonesText']);
        $this->assertStringContainsString('(21) 98888-7777', $data['phonesText']);
        $this->assertSame(1, substr_count($data['phonesText'], '99999-9999'));
        $this->assertSame(5, $data['usage_limit']);
        $this->assertNull($data['usage_limit_per_customer']);
        $this->assertContains($product->id, $data['product_ids']);
        $this->assertContains($category->id, $data['category_ids']);
        $this->assertStringContainsString('Clientes da manhã', (string) $edit->getContent());

        $again = $this->callLivewire(
            $this->snapshotFor((string) $edit->getContent(), 'admin.coupons.form'),
            'save',
        )->assertOk();
        $this->assertSame([], $this->errorsOf($again));
        $this->assertNotNull($again->json('components.0.effects.redirect'));
        $this->assertSame(1, $this->couponsOfStore());
        $this->assertSame(1050, (int) $coupon->fresh()->percent_bps);
    }

    public function test_generate_fills_the_code_and_does_not_save(): void
    {
        $page = $this->get('/tenant-a/admin/cupons/novo')->assertOk();
        $response = $this->callLivewire(
            $this->snapshotFor((string) $page->getContent(), 'admin.coupons.form'),
            'generateCode',
            [],
            ['description' => 'não grava'],
        )->assertOk();

        $this->assertNull($response->json('components.0.effects.redirect'));
        $this->assertSame(0, $this->couponsOfStore());

        $code = $this->unwrap($this->returnedData($response)['code'] ?? null);
        $this->assertIsString($code);
        $this->assertMatchesRegularExpression('/\A[A-Z0-9]{6}\z/', $code);
    }

    public function test_duplicate_code_that_differs_only_by_case_does_not_save(): void
    {
        Coupon::factory()->create([
            'tenant_id' => $this->tenant->id,
            'code' => 'VERAO',
            'description' => 'Original',
        ]);

        [, $errors] = $this->saveNew([
            'code' => 'verao',
            'description' => 'Outra',
        ]);

        $this->assertArrayHasKey('code', $errors);
        $this->assertSame(1, $this->couponsOfStore());
        $this->assertSame('Original', Coupon::query()->where('code', 'VERAO')->value('description'));
    }

    public function test_free_shipping_without_a_value_saves(): void
    {
        [$response, $errors] = $this->saveNew([
            'code' => 'SOFRETE',
            'discount_value' => '',
            'free_shipping' => true,
        ]);

        $this->assertSame([], $errors);
        $this->assertNotNull($response->json('components.0.effects.redirect'));

        $coupon = Coupon::query()->where('code', 'SOFRETE')->firstOrFail();
        $this->assertTrue($coupon->free_shipping);
        $this->assertNull($coupon->percent_bps);
        $this->assertNull($coupon->amount_cents);
        $this->assertSame(CouponDiscountType::PERCENT, $coupon->discount_type);
    }

    public function test_fixed_amount_saves_cents_and_reopens(): void
    {
        [$response, $errors] = $this->saveNew([
            'code' => 'FIXO',
            'discount_type' => 'fixed',
            'discount_value' => '15,00',
        ]);

        $this->assertSame([], $errors);
        $this->assertNotNull($response->json('components.0.effects.redirect'));

        $coupon = Coupon::query()->where('code', 'FIXO')->firstOrFail();
        $this->assertSame(1500, $coupon->amount_cents);
        $this->assertNull($coupon->percent_bps);
        $this->assertSame(0, Coupon::query()->where('amount_cents', 0)->count());

        $data = $this->formData((string) $this->get('/tenant-a/admin/cupons/'.$coupon->id.'/editar')->assertOk()->getContent());
        $this->assertSame('fixed', $data['discount_type']);
        $this->assertSame('15,00', $data['discount_value']);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    #[DataProvider('rejectedSubmits')]
    public function test_invalid_submit_does_not_write(array $overrides, string $error): void
    {
        [, $errors] = $this->saveNew($overrides);

        $this->assertHasError($errors, $error);
        $this->assertSame(0, $this->couponsOfStore());
        $this->assertSame(0, Coupon::query()->where('amount_cents', 0)->count());
    }

    /** @return array<string, array{array<string, mixed>, string}> */
    public static function rejectedSubmits(): array
    {
        return [
            'percent above 100' => [['discount_value' => '100,01'], 'discount_value'],
            'percent zero' => [['discount_value' => '0'], 'discount_value'],
            'percent with extra decimals' => [['discount_value' => '10,555'], 'discount_value'],
            'fixed invalid' => [['discount_type' => 'fixed', 'discount_value' => 'abc'], 'discount_value'],
            'fixed ambiguous thousands' => [['discount_type' => 'fixed', 'discount_value' => '1.250'], 'discount_value'],
            'fixed zero' => [['discount_type' => 'fixed', 'discount_value' => '0,00'], 'discount_value'],
            'no discount and no free shipping' => [['discount_value' => '', 'free_shipping' => false], 'discount_value'],
            'invalid percent even with free shipping' => [['discount_value' => '101', 'free_shipping' => true], 'discount_value'],
            'minimum above maximum' => [['minimum_subtotal' => '50,00', 'maximum_subtotal' => '10,00'], 'maximum_subtotal'],
            'usage limit zero' => [['usage_limit' => 0], 'usage_limit'],
            'per customer limit zero' => [['usage_limit_per_customer' => 0], 'usage_limit_per_customer'],
            'invalid phone' => [['phonesText' => '123'], 'phonesText'],
            'code with symbol' => [['code' => 'VERÃO'], 'code'],
            'code longer than 32' => [['code' => str_repeat('A', 33)], 'code'],
            'empty code' => [['code' => '   '], 'code'],
        ];
    }

    public function test_product_or_category_from_another_store_does_not_save(): void
    {
        $product = Product::factory()->create(['tenant_id' => $this->other->id]);
        $category = Category::factory()->create(['tenant_id' => $this->other->id]);

        [, $productErrors] = $this->saveNew(['product_ids' => [$product->id]]);
        [, $categoryErrors] = $this->saveNew(['category_ids' => [$category->id]]);

        $this->assertHasError($productErrors, 'product_ids');
        $this->assertHasError($categoryErrors, 'category_ids');
        $this->assertSame(0, $this->couponsOfStore());
        $this->assertSame(0, DB::table('coupon_product')->count());
        $this->assertSame(0, DB::table('coupon_category')->count());
    }

    public function test_list_searches_without_case_shows_uses_and_hides_another_store(): void
    {
        $older = Coupon::factory()->create([
            'tenant_id' => $this->tenant->id,
            'code' => 'ANTIGO',
            'description' => 'Primeiro',
        ]);
        $newer = Coupon::factory()->create([
            'tenant_id' => $this->tenant->id,
            'code' => 'NOVO',
            'description' => 'Segundo',
            'usage_limit' => 2,
        ]);
        $foreign = Coupon::factory()->create([
            'tenant_id' => $this->other->id,
            'code' => 'FORA',
            'description' => 'Segredo de outra loja',
        ]);
        $this->backdate($older, now()->subDay());
        $this->backdate($newer, now());

        $pending = Order::factory()->create([
            'tenant_id' => $this->tenant->id,
            'status' => OrderStatus::PENDING,
        ]);
        $cancelled = Order::factory()->create([
            'tenant_id' => $this->tenant->id,
            'status' => OrderStatus::CANCELLED,
        ]);
        $this->useCoupon($newer, $pending);
        $this->useCoupon($newer, $cancelled);

        $page = $this->get('/tenant-a/admin/cupons')->assertOk();
        $html = (string) $page->getContent();
        $this->assertLessThan(strpos($html, 'ANTIGO'), strpos($html, 'NOVO'));
        $this->assertStringContainsString('Primeiro', $html);
        $this->assertStringContainsString('Segundo', $html);
        $this->assertStringContainsString('1 / 2', $html);
        $this->assertStringNotContainsString('2 / 2', $html);
        $this->assertStringNotContainsString('FORA', $html);
        $this->assertStringNotContainsString('Segredo de outra loja', $html);

        $this->get('/tenant-a/admin/cupons/'.$foreign->id.'/editar')->assertNotFound();
        $this->get('/tenant-a/admin/cupons/'.$newer->id.'/editar')->assertOk();

        $filtered = (string) $this->withHeaders(['X-Livewire' => 'true'])->postJson('/livewire/update', [
            '_token' => csrf_token(),
            'components' => [[
                'snapshot' => $this->snapshotFor($html, 'admin.coupons'),
                'updates' => ['search' => 'antigo'],
                'calls' => [],
            ]],
        ])->assertOk()->json('components.0.effects.html');

        $this->assertStringContainsString('ANTIGO', $filtered);
        $this->assertStringContainsString('Primeiro', $filtered);
        $this->assertStringNotContainsString('NOVO', $filtered);
    }

    public function test_list_keeps_the_newest_two_hundred(): void
    {
        $start = now()->subHours(4);

        foreach (range(1, 201) as $i) {
            $coupon = Coupon::factory()->create([
                'tenant_id' => $this->tenant->id,
                'code' => sprintf('C%05d', $i),
            ]);
            $this->backdate($coupon, $start->copy()->addSeconds($i));
        }

        $html = $this->get('/tenant-a/admin/cupons')->assertOk()->getContent();

        $this->assertStringNotContainsString('C00001', $html);
        $this->assertStringContainsString('C00002', $html);
        $this->assertStringContainsString('C00201', $html);
    }

    public function test_who_cannot_manage_catalog_does_not_see_the_menu_and_does_not_save(): void
    {
        $coupon = Coupon::factory()->create(['tenant_id' => $this->tenant->id, 'code' => 'MEU']);
        $otherAdmin = User::factory()->make([
            'role' => Role::TenantAdmin,
            'tenant_id' => $this->other->id,
        ]);
        $platform = User::factory()->make([
            'role' => Role::PlatformAdmin,
            'tenant_id' => null,
        ]);

        $this->assertTrue(Gate::forUser($this->admin)->allows('manageCatalog', $this->tenant));
        $this->assertFalse(Gate::forUser($otherAdmin)->allows('manageCatalog', $this->tenant));
        $this->assertFalse(Gate::forUser($otherAdmin)->allows('view', $coupon));
        $this->assertFalse(Gate::forUser($otherAdmin)->allows('update', $coupon));
        $this->assertFalse(Gate::forUser($otherAdmin)->allows('delete', $coupon));
        $this->assertFalse(Gate::forUser($otherAdmin)->allows('viewAny', [Coupon::class, $this->tenant]));
        $this->assertFalse(Gate::forUser($otherAdmin)->allows('create', [Coupon::class, $this->tenant]));
        $this->assertFalse(Gate::forUser($platform)->allows('manageCatalog', $this->tenant));
        $this->assertFalse(Gate::forUser($platform)->allows('viewAny', [Coupon::class, $this->tenant]));
        $this->assertFalse(Gate::forUser($platform)->allows('create', [Coupon::class, $this->tenant]));

        $create = $this->get('/tenant-a/admin/cupons/novo')->assertOk();
        $snapshot = $this->snapshotFor((string) $create->getContent(), 'admin.coupons.form');

        Gate::before(fn ($user = null, string $ability = '') => $ability === 'manageCatalog' ? false : null);

        $menu = $this->get('/tenant-a/admin')->assertOk()->getContent();
        $this->assertStringNotContainsString('/tenant-a/admin/cupons', $menu);
        $this->assertStringNotContainsString('Cupons', $menu);

        $this->get('/tenant-a/admin/cupons')->assertForbidden();
        $this->get('/tenant-a/admin/cupons/novo')->assertForbidden();
        $this->get('/tenant-a/admin/cupons/'.$coupon->id.'/editar')->assertForbidden();

        $this->callLivewire($snapshot, 'save', [], [
            'code' => 'HACK',
            'discount_value' => '10',
            'free_shipping' => true,
        ])->assertForbidden();

        $this->assertNull(Coupon::query()->where('code', 'HACK')->first());
        $this->assertSame('MEU', Coupon::query()->find($coupon->id)?->code);
    }

    /** @param  array<string, mixed>  $overrides
     * @return array{0: TestResponse, 1: array<string, mixed>}
     */
    private function saveNew(array $overrides = []): array
    {
        $page = $this->get('/tenant-a/admin/cupons/novo')->assertOk();
        $response = $this->callLivewire(
            $this->snapshotFor((string) $page->getContent(), 'admin.coupons.form'),
            'save',
            [],
            $this->payload($overrides),
        )->assertOk();

        return [$response, $this->errorsOf($response)];
    }

    /** @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides): array
    {
        return array_merge([
            'code' => 'VERAO',
            'description' => 'Oferta',
            'status' => 'draft',
            'discount_type' => 'percent',
            'discount_value' => '10',
            'free_shipping' => false,
            'expires_on' => '',
            'minimum_subtotal' => '',
            'maximum_subtotal' => '',
            'individual_use' => false,
            'exclude_sale_items' => false,
            'product_ids' => [],
            'category_ids' => [],
            'phonesText' => '',
            'usage_limit' => null,
            'usage_limit_per_customer' => null,
        ], $overrides);
    }

    /** @return array<string, mixed> */
    private function formData(string $html): array
    {
        $data = json_decode($this->snapshotFor($html, 'admin.coupons.form'), true)['data'] ?? [];

        return (array) $this->unwrap($data);
    }

    /** @return array<string, mixed> */
    private function errorsOf(TestResponse $response): array
    {
        $memo = json_decode((string) $response->json('components.0.snapshot'), true)['memo'] ?? [];

        return (array) $this->unwrap($memo['errors'] ?? []);
    }

    /** @param  array<string, mixed>  $errors */
    private function assertHasError(array $errors, string $key): void
    {
        $keys = array_map(strval(...), array_keys($errors));

        $this->assertTrue(
            in_array($key, $keys, true) || array_filter($keys, fn (string $candidate) => str_starts_with($candidate, $key.'.')) !== [],
            'Esperava erro em '.$key.' e veio: '.implode(', ', $keys),
        );
    }

    private function couponsOfStore(): int
    {
        return Coupon::query()->where('tenant_id', $this->tenant->id)->count();
    }

    private function backdate(Coupon $coupon, \DateTimeInterface $at): void
    {
        DB::table('coupons')->where('id', $coupon->id)->update([
            'created_at' => $at,
            'updated_at' => $at,
        ]);
    }

    private function useCoupon(Coupon $coupon, Order $order): void
    {
        OrderCoupon::query()->create([
            'tenant_id' => $this->tenant->id,
            'order_id' => $order->id,
            'coupon_id' => $coupon->id,
            'code' => $coupon->code,
            'discount_cents' => 100,
            'free_shipping' => false,
            'customer_phone' => '11999999999',
            'position' => 0,
        ]);
    }
}
