<?php

namespace Tests\Unit\Services;

use App\Enums\CouponDiscountType;
use App\Enums\CouponStatus;
use App\Enums\FulfillmentType;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\Tenant;
use App\Services\CouponService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Mínimo, máximo, oferta, vigência, telefone e uso da cotação.
 */
class CouponRestrictionsTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_subtotal_below_the_minimum_is_refused_and_the_fee_does_not_count(): void
    {
        $tenant = Tenant::factory()->create();
        $product = $this->product($tenant, 4999);
        $this->coupon($tenant, 'MIN', [
            'minimum_subtotal_cents' => 5000,
            'free_shipping' => true,
        ]);

        $quote = $this->quote($tenant, [$this->line($product, 1)], ['MIN'], FulfillmentType::Delivery, 100);

        $this->assertSame(4999, $quote['subtotal_cents']);
        $this->assertSame(0, $quote['discount_cents']);
        $this->assertSame(100, $quote['fee_cents']);
        $this->assertSame([], $quote['coupons']);
        $this->assertSame([['code' => 'MIN', 'message' => 'não atingiu o gasto mínimo']], $quote['rejected']);
    }

    public function test_subtotal_equal_to_the_minimum_enters(): void
    {
        $tenant = Tenant::factory()->create();
        $product = $this->product($tenant, 5000);
        $this->coupon($tenant, 'MIN', ['minimum_subtotal_cents' => 5000]);

        $quote = $this->quote($tenant, [$this->line($product, 1)], ['MIN'], FulfillmentType::Delivery, 100);

        $this->assertSame(500, $quote['discount_cents']);
        $this->assertSame(100, $quote['fee_cents']);
        $this->assertSame([], $quote['rejected']);
    }

    public function test_subtotal_above_the_maximum_is_refused(): void
    {
        $tenant = Tenant::factory()->create();
        $product = $this->product($tenant, 5001);
        $this->coupon($tenant, 'MAX', ['maximum_subtotal_cents' => 5000]);

        $quote = $this->quote($tenant, [$this->line($product, 1)], ['MAX'], FulfillmentType::Pickup, 0);

        $this->assertSame(5001, $quote['subtotal_cents']);
        $this->assertSame(0, $quote['discount_cents']);
        $this->assertSame([], $quote['coupons']);
        $this->assertSame([['code' => 'MAX', 'message' => 'passou do gasto máximo']], $quote['rejected']);
    }

    public function test_subtotal_equal_to_the_maximum_enters_and_the_fee_does_not_push_it_over(): void
    {
        $tenant = Tenant::factory()->create();
        $product = $this->product($tenant, 5000);
        $this->coupon($tenant, 'MAX', ['maximum_subtotal_cents' => 5000]);

        $quote = $this->quote($tenant, [$this->line($product, 1)], ['MAX'], FulfillmentType::Delivery, 10000);

        $this->assertSame(5000, $quote['subtotal_cents']);
        $this->assertSame(500, $quote['discount_cents']);
        $this->assertSame(10000, $quote['fee_cents']);
        $this->assertSame([], $quote['rejected']);
    }

    public function test_empty_minimum_and_maximum_do_not_restrict(): void
    {
        $tenant = Tenant::factory()->create();
        $small = $this->product($tenant, 100);
        $large = $this->product($tenant, 200000);
        $this->coupon($tenant, 'LIVRE');

        $low = $this->quote($tenant, [$this->line($small, 1)], ['LIVRE'], FulfillmentType::Delivery, 900000);
        $high = $this->quote($tenant, [$this->line($large, 1)], ['LIVRE']);

        $this->assertSame(10, $low['discount_cents']);
        $this->assertSame(900000, $low['fee_cents']);
        $this->assertSame(20000, $high['discount_cents']);
        $this->assertSame([], $low['rejected']);
        $this->assertSame([], $high['rejected']);
    }

    public function test_bounds_use_the_whole_subtotal_not_only_eligible_items(): void
    {
        $tenant = Tenant::factory()->create();
        $eligible = $this->product($tenant, 2000);
        $other = $this->product($tenant, 8000);
        $lines = [$this->line($eligible, 1), $this->line($other, 1)];
        $coupon = $this->coupon($tenant, 'PARTE', [
            'minimum_subtotal_cents' => 9000,
            'maximum_subtotal_cents' => 10000,
        ]);
        $coupon->products()->attach($eligible->id);

        $inside = $this->quote($tenant, $lines, ['PARTE']);

        $this->assertSame(10000, $inside['subtotal_cents']);
        $this->assertSame(200, $inside['discount_cents']);
        $this->assertSame([], $inside['rejected']);

        $coupon->update(['maximum_subtotal_cents' => 9999]);
        $above = $this->quote($tenant, $lines, ['PARTE']);

        $this->assertSame([['code' => 'PARTE', 'message' => 'passou do gasto máximo']], $above['rejected']);

        $coupon->update([
            'minimum_subtotal_cents' => 10001,
            'maximum_subtotal_cents' => null,
        ]);
        $below = $this->quote($tenant, $lines, ['PARTE']);

        $this->assertSame([['code' => 'PARTE', 'message' => 'não atingiu o gasto mínimo']], $below['rejected']);
    }

    public function test_bounds_use_the_subtotal_before_the_coupon_discount(): void
    {
        $tenant = Tenant::factory()->create();
        $product = $this->product($tenant, 10000);
        $this->fixedCoupon($tenant, 'CHEIO', 8000);
        $this->coupon($tenant, 'MIN', ['minimum_subtotal_cents' => 5000]);

        $quote = $this->quote($tenant, [$this->line($product, 1)], ['CHEIO', 'MIN']);

        $this->assertSame(10000, $quote['subtotal_cents']);
        $this->assertSame(8000, $quote['coupons'][0]['discount_cents']);
        $this->assertSame(1000, $quote['coupons'][1]['discount_cents']);
        $this->assertSame(9000, $quote['discount_cents']);
        $this->assertSame([], $quote['rejected']);
    }

    public function test_sale_item_refuses_the_whole_coupon_including_free_shipping(): void
    {
        $tenant = Tenant::factory()->create();
        $regular = $this->product($tenant, 5000);
        $sale = $this->product($tenant, 5000, 5001);
        $this->coupon($tenant, 'OFERTA', [
            'exclude_sale_items' => true,
            'free_shipping' => true,
        ]);

        $quote = $this->quote($tenant, [
            $this->line($regular, 1),
            $this->line($sale, 1),
        ], ['OFERTA'], FulfillmentType::Delivery, 800);

        $this->assertSame(10000, $quote['subtotal_cents']);
        $this->assertSame(0, $quote['discount_cents']);
        $this->assertSame(800, $quote['fee_cents']);
        $this->assertSame([], $quote['coupons']);
        $this->assertSame([['code' => 'OFERTA', 'message' => 'não vale com item em oferta']], $quote['rejected']);
    }

    public function test_sale_item_outside_the_product_list_still_refuses_the_coupon(): void
    {
        $tenant = Tenant::factory()->create();
        $chosen = $this->product($tenant, 4000);
        $sale = $this->product($tenant, 1000, 1001);
        $coupon = $this->coupon($tenant, 'ITEM', [
            'exclude_sale_items' => true,
            'free_shipping' => true,
        ]);
        $coupon->products()->attach($chosen->id);

        $quote = $this->quote($tenant, [
            $this->line($chosen, 1),
            $this->line($sale, 1),
        ], ['ITEM'], FulfillmentType::Delivery, 800);

        $this->assertSame(0, $quote['discount_cents']);
        $this->assertSame(800, $quote['fee_cents']);
        $this->assertSame([], $quote['coupons']);
        $this->assertSame([['code' => 'ITEM', 'message' => 'não vale com item em oferta']], $quote['rejected']);
    }

    public function test_blank_equal_or_lower_compare_at_does_not_block(): void
    {
        $tenant = Tenant::factory()->create();
        $blank = $this->product($tenant, 5000);
        $equal = $this->product($tenant, 5000, 5000);
        $lower = $this->product($tenant, 5000, 4999);
        $this->coupon($tenant, 'OFERTA', ['exclude_sale_items' => true]);

        $quote = $this->quote($tenant, [
            $this->line($blank, 1),
            $this->line($equal, 1),
            $this->line($lower, 1),
        ], ['OFERTA']);

        $this->assertSame(15000, $quote['subtotal_cents']);
        $this->assertSame(1500, $quote['discount_cents']);
        $this->assertSame([], $quote['rejected']);
    }

    public function test_sale_item_does_not_block_when_exclusion_is_off(): void
    {
        $tenant = Tenant::factory()->create();
        $sale = $this->product($tenant, 5000, 9000);
        $this->coupon($tenant, 'CHEIO');

        $quote = $this->quote($tenant, [$this->line($sale, 1)], ['CHEIO']);

        $this->assertSame(500, $quote['discount_cents']);
        $this->assertSame([], $quote['rejected']);
    }

    public function test_draft_is_unavailable(): void
    {
        $tenant = Tenant::factory()->create();
        $product = $this->product($tenant, 5000);
        $this->coupon($tenant, 'RASCUNHO', ['status' => CouponStatus::DRAFT]);

        $quote = $this->quote($tenant, [$this->line($product, 1)], ['RASCUNHO']);

        $this->assertSame(0, $quote['discount_cents']);
        $this->assertSame([], $quote['coupons']);
        $this->assertSame([['code' => 'RASCUNHO', 'message' => 'não está disponível']], $quote['rejected']);
    }

    public function test_missing_code_is_not_found(): void
    {
        $tenant = Tenant::factory()->create();
        $product = $this->product($tenant, 5000);

        $quote = $this->quote($tenant, [$this->line($product, 1)], ['NADA']);

        $this->assertSame([['code' => 'NADA', 'message' => 'não encontrado']], $quote['rejected']);
    }

    public function test_expires_on_lasts_through_the_end_of_that_day_in_the_store_timezone(): void
    {
        $tenant = Tenant::factory()->create();
        $product = $this->product($tenant, 5000);
        $this->coupon($tenant, 'DIA', ['expires_on' => '2026-06-15']);
        $lines = [$this->line($product, 1)];

        $this->freeze('2026-06-15 15:00:00');
        $during = $this->quote($tenant, $lines, ['DIA']);

        $this->freeze('2026-06-16 02:30:00');
        $stillThatDay = $this->quote($tenant, $lines, ['DIA']);

        $this->freeze('2026-06-16 03:00:00');
        $nextDay = $this->quote($tenant, $lines, ['DIA']);

        $this->assertSame(500, $during['discount_cents']);
        $this->assertSame([], $during['rejected']);
        $this->assertSame(500, $stillThatDay['discount_cents']);
        $this->assertSame([], $stillThatDay['rejected']);
        $this->assertSame(0, $nextDay['discount_cents']);
        $this->assertSame([['code' => 'DIA', 'message' => 'vencido']], $nextDay['rejected']);
    }

    public function test_expiry_follows_a_known_timezone_even_when_business_hours_are_off(): void
    {
        $tenant = Tenant::factory()->create([
            'settings' => [
                'business_hours' => [
                    'enabled' => false,
                    'timezone' => 'UTC',
                ],
            ],
        ]);
        $product = $this->product($tenant, 5000);
        $this->coupon($tenant, 'DIA', ['expires_on' => '2026-06-15']);

        $this->freeze('2026-06-16 02:30:00');
        $quote = $this->quote($tenant, [$this->line($product, 1)], ['DIA']);

        $this->assertSame([['code' => 'DIA', 'message' => 'vencido']], $quote['rejected']);
    }

    public function test_unknown_timezone_falls_back_to_sao_paulo_for_expiry(): void
    {
        $tenant = Tenant::factory()->create([
            'settings' => [
                'business_hours' => ['timezone' => 'Not/AZone'],
            ],
        ]);
        $product = $this->product($tenant, 5000);
        $this->coupon($tenant, 'DIA', ['expires_on' => '2026-06-15']);

        $this->freeze('2026-06-16 02:30:00');
        $quote = $this->quote($tenant, [$this->line($product, 1)], ['DIA']);

        $this->assertSame(500, $quote['discount_cents']);
        $this->assertSame([], $quote['rejected']);
    }

    public function test_coupon_without_expires_on_does_not_expire(): void
    {
        $tenant = Tenant::factory()->create();
        $product = $this->product($tenant, 5000);
        $this->coupon($tenant, 'SEMPRE');

        $this->freeze('2030-01-01 12:00:00');
        $quote = $this->quote($tenant, [$this->line($product, 1)], ['SEMPRE']);

        $this->assertSame(500, $quote['discount_cents']);
        $this->assertSame([], $quote['rejected']);
    }

    public function test_phone_spellings_of_the_same_number_are_accepted(): void
    {
        $tenant = Tenant::factory()->create();
        $product = $this->product($tenant, 5000);
        $this->coupon($tenant, 'TEL', [
            'phones' => ['11988887777', '(11) 97777-6666'],
        ]);
        $lines = [$this->line($product, 1)];

        foreach (['(11) 98888-7777', '11988887777', '+55 (11) 98888-7777', '11 98888.7777', '11977776666'] as $phone) {
            $quote = $this->quote($tenant, $lines, ['TEL'], phone: $phone);

            $this->assertSame(500, $quote['discount_cents'], $phone);
            $this->assertSame([], $quote['rejected'], $phone);
        }
    }

    public function test_phone_outside_the_list_is_refused(): void
    {
        $tenant = Tenant::factory()->create();
        $product = $this->product($tenant, 5000);
        $this->coupon($tenant, 'TEL', [
            'phones' => ['11988887777'],
            'free_shipping' => true,
        ]);

        $quote = $this->quote(
            $tenant,
            [$this->line($product, 1)],
            ['TEL'],
            FulfillmentType::Delivery,
            800,
            '(11) 97777-6666',
        );

        $this->assertSame(0, $quote['discount_cents']);
        $this->assertSame(800, $quote['fee_cents']);
        $this->assertSame([], $quote['coupons']);
        $this->assertSame([['code' => 'TEL', 'message' => 'não é para este telefone']], $quote['rejected']);
    }

    public function test_missing_phone_is_refused_when_the_list_or_the_customer_limit_is_set(): void
    {
        $tenant = Tenant::factory()->create();
        $product = $this->product($tenant, 5000);
        $lines = [$this->line($product, 1)];
        $this->coupon($tenant, 'LISTA', ['phones' => ['11988887777']]);
        $this->coupon($tenant, 'CLIENTE', ['usage_limit_per_customer' => 1]);

        foreach ([null, '', '123', 'abc'] as $phone) {
            $listed = $this->quote($tenant, $lines, ['LISTA'], phone: $phone);
            $limited = $this->quote($tenant, $lines, ['CLIENTE'], phone: $phone);

            $this->assertSame([['code' => 'LISTA', 'message' => 'informe o telefone']], $listed['rejected']);
            $this->assertSame([['code' => 'CLIENTE', 'message' => 'informe o telefone']], $limited['rejected']);
            $this->assertSame(0, $listed['discount_cents']);
            $this->assertSame(0, $limited['discount_cents']);
        }
    }

    public function test_order_without_phone_enters_when_list_and_customer_limit_are_empty(): void
    {
        $tenant = Tenant::factory()->create();
        $product = $this->product($tenant, 5000);
        $this->coupon($tenant, 'LIVRE', [
            'phones' => [],
            'usage_limit_per_customer' => null,
            'usage_limit' => 3,
        ]);

        $quote = $this->quote($tenant, [$this->line($product, 1)], ['LIVRE']);

        $this->assertSame(500, $quote['discount_cents']);
        $this->assertSame([], $quote['rejected']);
    }

    public function test_coupon_usage_that_reached_the_limit_is_exhausted(): void
    {
        $tenant = Tenant::factory()->create();
        $product = $this->product($tenant, 5000);
        $coupon = $this->coupon($tenant, 'FIM', [
            'usage_limit' => 2,
            'free_shipping' => true,
        ]);

        $quote = $this->quote(
            $tenant,
            [$this->line($product, 1)],
            ['FIM'],
            FulfillmentType::Delivery,
            800,
            null,
            [$coupon->id => ['uses' => 2]],
        );

        $this->assertSame(0, $quote['discount_cents']);
        $this->assertSame(800, $quote['fee_cents']);
        $this->assertSame([], $quote['coupons']);
        $this->assertSame([['code' => 'FIM', 'message' => 'esgotado']], $quote['rejected']);
    }

    public function test_coupon_usage_below_the_limit_still_enters(): void
    {
        $tenant = Tenant::factory()->create();
        $product = $this->product($tenant, 5000);
        $coupon = $this->coupon($tenant, 'FIM', ['usage_limit' => 2]);

        $quote = $this->quote(
            $tenant,
            [$this->line($product, 1)],
            ['FIM'],
            usages: [$coupon->id => ['uses' => 1]],
        );

        $this->assertSame(500, $quote['discount_cents']);
        $this->assertSame([], $quote['rejected']);
    }

    public function test_empty_usage_limit_ignores_the_count(): void
    {
        $tenant = Tenant::factory()->create();
        $product = $this->product($tenant, 5000);
        $coupon = $this->coupon($tenant, 'LIVRE');

        $quote = $this->quote(
            $tenant,
            [$this->line($product, 1)],
            ['LIVRE'],
            usages: [$coupon->id => ['uses' => 40, 'phone' => 40]],
        );

        $this->assertSame(500, $quote['discount_cents']);
        $this->assertSame([], $quote['rejected']);
    }

    public function test_phone_usage_that_reached_the_limit_was_already_used(): void
    {
        $tenant = Tenant::factory()->create();
        $product = $this->product($tenant, 5000);
        $coupon = $this->coupon($tenant, 'JA', [
            'usage_limit_per_customer' => 1,
            'free_shipping' => true,
        ]);

        $quote = $this->quote(
            $tenant,
            [$this->line($product, 1)],
            ['JA'],
            FulfillmentType::Delivery,
            800,
            '(11) 98888-7777',
            [$coupon->id => ['phone' => 1]],
        );

        $this->assertSame(0, $quote['discount_cents']);
        $this->assertSame(800, $quote['fee_cents']);
        $this->assertSame([], $quote['coupons']);
        $this->assertSame([['code' => 'JA', 'message' => 'você já usou']], $quote['rejected']);
    }

    public function test_phone_usage_below_the_limit_still_enters(): void
    {
        $tenant = Tenant::factory()->create();
        $product = $this->product($tenant, 5000);
        $coupon = $this->coupon($tenant, 'JA', ['usage_limit_per_customer' => 2]);

        $quote = $this->quote(
            $tenant,
            [$this->line($product, 1)],
            ['JA'],
            phone: '11988887777',
            usages: [$coupon->id => ['phone' => 1]],
        );

        $this->assertSame(500, $quote['discount_cents']);
        $this->assertSame([], $quote['rejected']);
    }

    public function test_reached_coupon_limit_is_exhausted_before_the_phone_limit(): void
    {
        $tenant = Tenant::factory()->create();
        $product = $this->product($tenant, 5000);
        $coupon = $this->coupon($tenant, 'FIM', [
            'usage_limit' => 1,
            'usage_limit_per_customer' => 1,
        ]);

        $quote = $this->quote(
            $tenant,
            [$this->line($product, 1)],
            ['FIM'],
            phone: '11988887777',
            usages: [$coupon->id => ['uses' => 1, 'phone' => 1]],
        );

        $this->assertSame([['code' => 'FIM', 'message' => 'esgotado']], $quote['rejected']);
    }

    public function test_missing_usage_count_is_zero(): void
    {
        $tenant = Tenant::factory()->create();
        $product = $this->product($tenant, 5000);
        $this->coupon($tenant, 'FIM', [
            'usage_limit' => 1,
            'usage_limit_per_customer' => 1,
        ]);

        $quote = $this->quote(
            $tenant,
            [$this->line($product, 1)],
            ['FIM'],
            phone: '11988887777',
        );

        $this->assertSame(500, $quote['discount_cents']);
        $this->assertSame([], $quote['rejected']);
    }

    public function test_free_shipping_that_changes_nothing_does_not_enter(): void
    {
        $tenant = Tenant::factory()->create();
        $product = $this->product($tenant, 5000);
        $this->shippingCoupon($tenant, 'SOFRETE');
        $lines = [$this->line($product, 1)];

        $pickup = $this->quote($tenant, $lines, ['SOFRETE'], FulfillmentType::Pickup, 800);
        $alreadyFree = $this->quote($tenant, $lines, ['SOFRETE'], FulfillmentType::Delivery, 0);

        $this->assertSame(800, $pickup['fee_cents']);
        $this->assertSame([], $pickup['coupons']);
        $this->assertSame([['code' => 'SOFRETE', 'message' => 'não altera este pedido']], $pickup['rejected']);
        $this->assertSame(0, $alreadyFree['fee_cents']);
        $this->assertSame([], $alreadyFree['coupons']);
        $this->assertSame([['code' => 'SOFRETE', 'message' => 'não altera este pedido']], $alreadyFree['rejected']);
    }

    /**
     * @param  list<array{product: Product, qty: int}>  $lines
     * @param  list<string>  $codes
     * @param  array<string, array{uses?: int, phone?: int}>  $usages
     * @return array<string, mixed>
     */
    private function quote(
        Tenant $tenant,
        array $lines,
        array $codes,
        FulfillmentType $type = FulfillmentType::Pickup,
        int $feeCents = 0,
        ?string $phone = null,
        array $usages = [],
    ): array {
        return (new CouponService)->quote($tenant, $lines, $codes, $type, $feeCents, $phone, $usages);
    }

    private function product(Tenant $tenant, int $priceCents, ?int $compareAtCents = null): Product
    {
        return Product::factory()->create([
            'tenant_id' => $tenant->id,
            'price_cents' => $priceCents,
            'compare_at_cents' => $compareAtCents,
        ]);
    }

    /**
     * @return array{product: Product, qty: int}
     */
    private function line(Product $product, int $qty): array
    {
        return ['product' => $product, 'qty' => $qty];
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function coupon(Tenant $tenant, string $code, array $overrides = []): Coupon
    {
        return Coupon::factory()->create(array_merge([
            'tenant_id' => $tenant->id,
            'code' => $code,
            'status' => CouponStatus::PUBLISHED,
            'discount_type' => CouponDiscountType::PERCENT,
            'percent_bps' => 1000,
            'amount_cents' => null,
            'free_shipping' => false,
        ], $overrides));
    }

    private function fixedCoupon(Tenant $tenant, string $code, int $amountCents): Coupon
    {
        return $this->coupon($tenant, $code, [
            'discount_type' => CouponDiscountType::FIXED,
            'percent_bps' => null,
            'amount_cents' => $amountCents,
        ]);
    }

    private function shippingCoupon(Tenant $tenant, string $code): Coupon
    {
        return $this->coupon($tenant, $code, [
            'discount_type' => CouponDiscountType::FIXED,
            'percent_bps' => null,
            'amount_cents' => null,
            'free_shipping' => true,
        ]);
    }

    private function freeze(string $utc): void
    {
        Carbon::setTestNow(Carbon::parse($utc, 'UTC'));
    }
}
