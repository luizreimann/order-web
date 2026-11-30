<?php

namespace Tests\Unit\Services;

use App\Models\Coupon;
use App\Models\Tenant;
use App\Services\CouponService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Sorteio do código do cupom. Não grava.
 */
class CouponCodeTest extends TestCase
{
    use RefreshDatabase;

    public function test_draw_returns_six_characters_and_does_not_save(): void
    {
        $tenant = Tenant::factory()->create();

        $code = (new CouponService)->generateCode($tenant);

        $this->assertMatchesRegularExpression('/\A[A-Z0-9]{6}\z/', $code);
        $this->assertSame(0, Coupon::query()->count());
    }

    public function test_draw_skips_a_code_that_already_exists_in_the_store(): void
    {
        $tenant = Tenant::factory()->create();
        Coupon::factory()->create(['tenant_id' => $tenant->id, 'code' => 'AAAAAA']);
        $drawn = ['AAAAAA', 'BBBBBB'];

        $code = (new CouponService)->generateCode($tenant, function () use (&$drawn): string {
            $next = array_shift($drawn);

            if (! is_string($next)) {
                throw new \RuntimeException('o gerador acabou');
            }

            return $next;
        });

        $this->assertSame('BBBBBB', $code);
        $this->assertSame([], $drawn);
        $this->assertSame(1, Coupon::query()->count());
        $this->assertSame('AAAAAA', Coupon::query()->value('code'));
    }

    public function test_the_same_code_in_another_store_is_free(): void
    {
        $tenant = Tenant::factory()->create();
        $other = Tenant::factory()->create();
        Coupon::factory()->create(['tenant_id' => $other->id, 'code' => 'CCCCCC']);

        $code = (new CouponService)->generateCode($tenant, fn (): string => 'CCCCCC');

        $this->assertSame('CCCCCC', $code);
        $this->assertSame(1, Coupon::query()->where('tenant_id', $other->id)->count());
        $this->assertSame(0, Coupon::query()->where('tenant_id', $tenant->id)->count());
    }
}
