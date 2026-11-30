<?php

namespace Tests\Feature\Database;

use App\Models\Category;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderCoupon;
use App\Models\Product;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Database\Support\InteractsWithSchema;
use Tests\TestCase;

/**
 * Cupom no banco: código, status e pivô de outra loja não gravam.
 */
class CouponSchemaTest extends TestCase
{
    use InteractsWithSchema, RefreshDatabase;

    public function test_lowercase_code_does_not_persist(): void
    {
        $tenant = Tenant::factory()->create();
        $coupon = Coupon::factory()->create(['tenant_id' => $tenant->id, 'code' => 'VERAO']);

        $this->assertSqlState(self::SQLSTATE_CHECK_VIOLATION, function () use ($coupon) {
            DB::table('coupons')->where('id', $coupon->id)->update(['code' => 'verao']);
        }, 'código minúsculo foi gravado');

        $this->assertSame('VERAO', DB::table('coupons')->where('id', $coupon->id)->value('code'));
    }

    public function test_invalid_status_does_not_persist(): void
    {
        $tenant = Tenant::factory()->create();
        $coupon = Coupon::factory()->create(['tenant_id' => $tenant->id, 'status' => 'draft']);

        $this->assertSqlState(self::SQLSTATE_CHECK_VIOLATION, function () use ($coupon) {
            DB::table('coupons')->where('id', $coupon->id)->update(['status' => 'archived']);
        }, 'status inválido foi gravado');

        $this->assertSame('draft', DB::table('coupons')->where('id', $coupon->id)->value('status'));
    }

    public function test_pivot_to_another_tenants_product_or_category_does_not_persist(): void
    {
        $a = Tenant::factory()->create();
        $b = Tenant::factory()->create();
        $coupon = Coupon::factory()->create(['tenant_id' => $a->id]);
        $productA = Product::factory()->create(['tenant_id' => $a->id]);
        $productB = Product::factory()->create(['tenant_id' => $b->id]);
        $categoryA = Category::factory()->create(['tenant_id' => $a->id]);
        $categoryB = Category::factory()->create(['tenant_id' => $b->id]);

        $this->assertSqlState(self::SQLSTATE_FK_VIOLATION, fn () => DB::table('coupon_product')->insert([
            'tenant_id' => $a->id, 'coupon_id' => $coupon->id, 'product_id' => $productB->id,
        ]), 'pivô de produto com tenant do cupom');

        $this->assertSqlState(self::SQLSTATE_FK_VIOLATION, fn () => DB::table('coupon_product')->insert([
            'tenant_id' => $b->id, 'coupon_id' => $coupon->id, 'product_id' => $productB->id,
        ]), 'pivô de produto com tenant do produto');

        $this->assertSqlState(self::SQLSTATE_FK_VIOLATION, fn () => DB::table('coupon_category')->insert([
            'tenant_id' => $a->id, 'coupon_id' => $coupon->id, 'category_id' => $categoryB->id,
        ]), 'pivô de categoria com tenant do cupom');

        $this->assertSqlState(self::SQLSTATE_FK_VIOLATION, fn () => DB::table('coupon_category')->insert([
            'tenant_id' => $b->id, 'coupon_id' => $coupon->id, 'category_id' => $categoryB->id,
        ]), 'pivô de categoria com tenant da categoria');

        $this->assertSqlState(self::SQLSTATE_FK_VIOLATION, fn () => $coupon->products()->attach($productB->id));
        $this->assertSqlState(self::SQLSTATE_FK_VIOLATION, fn () => $coupon->categories()->attach($categoryB->id));

        $this->assertSame(0, DB::table('coupon_product')->count());
        $this->assertSame(0, DB::table('coupon_category')->count());

        $coupon->products()->attach($productA->id);
        $coupon->categories()->attach($categoryA->id);

        $this->assertSame($a->id, DB::table('coupon_product')->value('tenant_id'));
        $this->assertSame($a->id, DB::table('coupon_category')->value('tenant_id'));
    }

    public function test_deleting_the_coupon_nulls_coupon_id_and_keeps_the_code(): void
    {
        $tenant = Tenant::factory()->create();
        $order = Order::factory()->create(['tenant_id' => $tenant->id]);
        $coupon = Coupon::factory()->create(['tenant_id' => $tenant->id, 'code' => 'VERAO']);
        $line = OrderCoupon::query()->create([
            'tenant_id' => $tenant->id,
            'order_id' => $order->id,
            'coupon_id' => $coupon->id,
            'code' => 'VERAO',
            'discount_cents' => 500,
            'free_shipping' => false,
            'position' => 0,
        ]);

        $coupon->delete();

        $fresh = DB::table('order_coupons')->where('id', $line->id)->first();
        $this->assertNotNull($fresh);
        $this->assertNull($fresh->coupon_id);
        $this->assertSame('VERAO', $fresh->code);
        $this->assertSame($tenant->id, $fresh->tenant_id);
    }
}
