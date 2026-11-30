<?php

namespace Tests\Unit\Services;

use App\Enums\CouponDiscountType;
use App\Enums\CouponStatus;
use App\Enums\FulfillmentType;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\Tenant;
use App\Services\CouponService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Desconto, elegibilidade e teto da cotação.
 */
class CouponQuoteTest extends TestCase
{
    use RefreshDatabase;

    public function test_ten_percent_of_fifty_reais_is_five(): void
    {
        $tenant = Tenant::factory()->create();
        $product = $this->product($tenant, 5000);
        $this->percentCoupon($tenant, 'DEZ', 1000);

        $quote = $this->quote($tenant, [$this->line($product, 1)], ['dez']);

        $this->assertSame(5000, $quote['subtotal_cents']);
        $this->assertSame(500, $quote['discount_cents']);
        $this->assertSame(500, $quote['coupons'][0]['discount_cents']);
        $this->assertSame('DEZ', $quote['coupons'][0]['code']);
        $this->assertSame([], $quote['rejected']);
    }

    public function test_ten_percent_of_one_real_and_ninety_nine_cents_is_twenty_cents(): void
    {
        $tenant = Tenant::factory()->create();
        $product = $this->product($tenant, 199);
        $this->percentCoupon($tenant, 'DEZ', 1000);

        $quote = $this->quote($tenant, [$this->line($product, 1)], ['DEZ']);

        $this->assertSame(20, $quote['discount_cents']);
    }

    public function test_fixed_amount_is_taken_once_across_several_units(): void
    {
        $tenant = Tenant::factory()->create();
        $product = $this->product($tenant, 1000);
        $this->fixedCoupon($tenant, 'QUINZE', 1500);

        $quote = $this->quote($tenant, [$this->line($product, 5)], ['QUINZE']);

        $this->assertSame(5000, $quote['subtotal_cents']);
        $this->assertSame(1500, $quote['discount_cents']);
    }

    public function test_fixed_amount_stops_at_the_eligible_sum(): void
    {
        $tenant = Tenant::factory()->create();
        $eligible = $this->product($tenant, 1000);
        $other = $this->product($tenant, 3000);
        $coupon = $this->fixedCoupon($tenant, 'ALTO', 9000);
        $coupon->products()->attach($eligible->id);

        $quote = $this->quote($tenant, [
            $this->line($eligible, 2),
            $this->line($other, 1),
        ], ['ALTO']);

        $this->assertSame(5000, $quote['subtotal_cents']);
        $this->assertSame(2000, $quote['discount_cents']);
    }

    public function test_product_limit_does_not_discount_the_rest(): void
    {
        $tenant = Tenant::factory()->create();
        $chosen = $this->product($tenant, 4000);
        $other = $this->product($tenant, 1000);
        $coupon = $this->percentCoupon($tenant, 'ITEM', 1000);
        $coupon->products()->attach($chosen->id);

        $quote = $this->quote($tenant, [
            $this->line($chosen, 1),
            $this->line($other, 1),
        ], ['ITEM']);

        $this->assertSame(400, $quote['discount_cents']);
    }

    public function test_category_limit_does_not_discount_the_rest(): void
    {
        $tenant = Tenant::factory()->create();
        $category = Category::factory()->create(['tenant_id' => $tenant->id]);
        $chosen = $this->product($tenant, 4000);
        $other = $this->product($tenant, 1000);
        $chosen->categories()->attach($category->id);
        $coupon = $this->percentCoupon($tenant, 'CAT', 1000);
        $coupon->categories()->attach($category->id);

        $quote = $this->quote($tenant, [
            $this->line($chosen, 1),
            $this->line($other, 1),
        ], ['CAT']);

        $this->assertSame(400, $quote['discount_cents']);
    }

    public function test_product_and_category_together_match_either(): void
    {
        $tenant = Tenant::factory()->create();
        $category = Category::factory()->create(['tenant_id' => $tenant->id]);
        $byProduct = $this->product($tenant, 2000);
        $byCategory = $this->product($tenant, 3000);
        $both = $this->product($tenant, 1000);
        $neither = $this->product($tenant, 5000);
        $byCategory->categories()->attach($category->id);
        $both->categories()->attach($category->id);
        $coupon = $this->percentCoupon($tenant, 'OU', 1000);
        $coupon->products()->attach($byProduct->id);
        $coupon->products()->attach($both->id);
        $coupon->categories()->attach($category->id);

        $quote = $this->quote($tenant, [
            $this->line($byProduct, 1),
            $this->line($byCategory, 1),
            $this->line($both, 1),
            $this->line($neither, 1),
        ], ['OU']);

        $this->assertSame(11000, $quote['subtotal_cents']);
        $this->assertSame(600, $quote['discount_cents']);
    }

    public function test_no_matching_item_rejects_the_coupon_including_free_shipping(): void
    {
        $tenant = Tenant::factory()->create();
        $chosen = $this->product($tenant, 4000);
        $other = $this->product($tenant, 1000);
        $coupon = $this->percentCoupon($tenant, 'ITEM', 1000, freeShipping: true);
        $coupon->products()->attach($chosen->id);

        $quote = $this->quote($tenant, [$this->line($other, 1)], ['ITEM'], FulfillmentType::Delivery, 800);

        $this->assertSame(0, $quote['discount_cents']);
        $this->assertSame(800, $quote['fee_cents']);
        $this->assertSame([], $quote['coupons']);
        $this->assertSame([['code' => 'ITEM', 'message' => 'não vale para estes itens']], $quote['rejected']);
    }

    public function test_two_percent_coupons_each_use_the_original_price(): void
    {
        $tenant = Tenant::factory()->create();
        $product = $this->product($tenant, 5000);
        $this->percentCoupon($tenant, 'UM', 1000);
        $this->percentCoupon($tenant, 'DOIS', 1000);

        $quote = $this->quote($tenant, [$this->line($product, 1)], ['UM', 'DOIS']);

        $this->assertSame(500, $quote['coupons'][0]['discount_cents']);
        $this->assertSame(500, $quote['coupons'][1]['discount_cents']);
        $this->assertSame(1000, $quote['discount_cents']);
    }

    public function test_excess_over_the_subtotal_comes_off_the_last_coupon(): void
    {
        $tenant = Tenant::factory()->create();
        $product = $this->product($tenant, 5000);
        $this->fixedCoupon($tenant, 'QUARENTA', 4000);
        $this->fixedCoupon($tenant, 'VINTE', 2000);

        $quote = $this->quote($tenant, [$this->line($product, 1)], ['QUARENTA', 'VINTE']);

        $this->assertSame(4000, $quote['coupons'][0]['discount_cents']);
        $this->assertSame(1000, $quote['coupons'][1]['discount_cents']);
        $this->assertSame(5000, $quote['discount_cents']);
    }

    public function test_a_coupon_left_at_zero_without_free_shipping_does_not_enter(): void
    {
        $tenant = Tenant::factory()->create();
        $product = $this->product($tenant, 5000);
        $this->fixedCoupon($tenant, 'CHEIO', 5000);
        $this->fixedCoupon($tenant, 'DEZ', 1000);

        $quote = $this->quote($tenant, [$this->line($product, 1)], ['CHEIO', 'DEZ'], FulfillmentType::Delivery, 800);

        $this->assertSame('CHEIO', $quote['coupons'][0]['code']);
        $this->assertSame(5000, $quote['coupons'][0]['discount_cents']);
        $this->assertCount(1, $quote['coupons']);
        $this->assertSame([['code' => 'DEZ', 'message' => 'não altera este pedido']], $quote['rejected']);
        $this->assertSame(800, $quote['fee_cents']);
    }

    public function test_zero_discount_that_zeroes_delivery_still_enters(): void
    {
        $tenant = Tenant::factory()->create();
        $product = $this->product($tenant, 5000);
        $this->fixedCoupon($tenant, 'CHEIO', 5000);
        $this->fixedCoupon($tenant, 'FRETE', 1000, freeShipping: true);

        $quote = $this->quote($tenant, [$this->line($product, 1)], ['CHEIO', 'FRETE'], FulfillmentType::Delivery, 800);

        $this->assertSame(5000, $quote['coupons'][0]['discount_cents']);
        $this->assertSame('FRETE', $quote['coupons'][1]['code']);
        $this->assertSame(0, $quote['coupons'][1]['discount_cents']);
        $this->assertSame(0, $quote['fee_cents']);
        $this->assertSame(5000, $quote['discount_cents']);
        $this->assertSame(0, $quote['total_cents']);
    }

    public function test_individual_use_on_the_first_refuses_the_second(): void
    {
        $tenant = Tenant::factory()->create();
        $product = $this->product($tenant, 5000);
        $this->percentCoupon($tenant, 'SOZINHO', 1000, individualUse: true);
        $this->percentCoupon($tenant, 'OUTRO', 1000);

        $quote = $this->quote($tenant, [$this->line($product, 1)], ['SOZINHO', 'OUTRO']);

        $this->assertSame(500, $quote['discount_cents']);
        $this->assertSame('SOZINHO', $quote['coupons'][0]['code']);
        $this->assertCount(1, $quote['coupons']);
        $this->assertSame([['code' => 'OUTRO', 'message' => 'não pode combinar']], $quote['rejected']);
    }

    public function test_individual_use_on_the_second_refuses_the_second(): void
    {
        $tenant = Tenant::factory()->create();
        $product = $this->product($tenant, 5000);
        $this->percentCoupon($tenant, 'PRIMEIRO', 1000);
        $this->percentCoupon($tenant, 'SOZINHO', 1000, individualUse: true);

        $quote = $this->quote($tenant, [$this->line($product, 1)], ['PRIMEIRO', 'SOZINHO']);

        $this->assertSame(500, $quote['discount_cents']);
        $this->assertSame('PRIMEIRO', $quote['coupons'][0]['code']);
        $this->assertSame([['code' => 'SOZINHO', 'message' => 'não pode combinar']], $quote['rejected']);
    }

    public function test_free_shipping_zeroes_a_delivery_fee_above_zero(): void
    {
        $tenant = Tenant::factory()->create();
        $product = $this->product($tenant, 5000);
        $this->percentCoupon($tenant, 'FRETE', 1000, freeShipping: true);

        $quote = $this->quote($tenant, [$this->line($product, 1)], ['FRETE'], FulfillmentType::Delivery, 1500);

        $this->assertSame(0, $quote['fee_cents']);
        $this->assertSame(500, $quote['discount_cents']);
        $this->assertTrue($quote['coupons'][0]['free_shipping']);
        $this->assertSame(4500, $quote['total_cents']);
    }

    public function test_free_shipping_does_not_zero_a_pickup_fee(): void
    {
        $tenant = Tenant::factory()->create();
        $product = $this->product($tenant, 5000);
        $this->percentCoupon($tenant, 'FRETE', 1000, freeShipping: true);

        $quote = $this->quote($tenant, [$this->line($product, 1)], ['FRETE'], FulfillmentType::Pickup, 1500);

        $this->assertSame(1500, $quote['fee_cents']);
        $this->assertSame(500, $quote['discount_cents']);
        $this->assertSame(6000, $quote['total_cents']);
    }

    public function test_free_shipping_alone_zeroes_delivery_and_does_not_enter_on_pickup(): void
    {
        $tenant = Tenant::factory()->create();
        $product = $this->product($tenant, 5000);
        $this->shippingCoupon($tenant, 'SOFRETE');
        $lines = [$this->line($product, 1)];

        $delivery = $this->quote($tenant, $lines, ['SOFRETE'], FulfillmentType::Delivery, 800);
        $pickup = $this->quote($tenant, $lines, ['SOFRETE'], FulfillmentType::Pickup, 800);

        $this->assertSame(0, $delivery['fee_cents']);
        $this->assertSame(0, $delivery['discount_cents']);
        $this->assertSame('SOFRETE', $delivery['coupons'][0]['code']);
        $this->assertTrue($delivery['coupons'][0]['free_shipping']);
        $this->assertSame(800, $pickup['fee_cents']);
        $this->assertSame([], $pickup['coupons']);
        $this->assertSame([['code' => 'SOFRETE', 'message' => 'não altera este pedido']], $pickup['rejected']);
    }

    public function test_free_shipping_does_not_enter_when_delivery_is_already_free(): void
    {
        $tenant = Tenant::factory()->create();
        $product = $this->product($tenant, 5000);
        $this->shippingCoupon($tenant, 'SOFRETE');

        $quote = $this->quote($tenant, [$this->line($product, 1)], ['SOFRETE'], FulfillmentType::Delivery, 0);

        $this->assertSame(0, $quote['fee_cents']);
        $this->assertSame([], $quote['coupons']);
        $this->assertSame([['code' => 'SOFRETE', 'message' => 'não altera este pedido']], $quote['rejected']);
    }

    public function test_a_second_free_shipping_does_not_enter_after_the_fee_is_zero(): void
    {
        $tenant = Tenant::factory()->create();
        $product = $this->product($tenant, 5000);
        $this->shippingCoupon($tenant, 'UM');
        $this->shippingCoupon($tenant, 'DOIS');

        $quote = $this->quote($tenant, [$this->line($product, 1)], ['UM', 'DOIS'], FulfillmentType::Delivery, 800);

        $this->assertSame('UM', $quote['coupons'][0]['code']);
        $this->assertCount(1, $quote['coupons']);
        $this->assertSame(0, $quote['fee_cents']);
        $this->assertSame([['code' => 'DOIS', 'message' => 'não altera este pedido']], $quote['rejected']);
    }

    public function test_a_code_from_another_store_is_not_found(): void
    {
        $tenant = Tenant::factory()->create();
        $other = Tenant::factory()->create();
        $product = $this->product($tenant, 5000);
        $this->percentCoupon($other, 'DEZ', 1000);

        $quote = $this->quote($tenant, [$this->line($product, 1)], ['DEZ']);

        $this->assertSame(0, $quote['discount_cents']);
        $this->assertSame([], $quote['coupons']);
        $this->assertSame([['code' => 'DEZ', 'message' => 'não encontrado']], $quote['rejected']);
    }

    /**
     * @param  list<array{product: Product, qty: int}>  $lines
     * @param  list<string>  $codes
     * @return array<string, mixed>
     */
    private function quote(
        Tenant $tenant,
        array $lines,
        array $codes,
        FulfillmentType $type = FulfillmentType::Pickup,
        int $feeCents = 0,
    ): array {
        return (new CouponService)->quote($tenant, $lines, $codes, $type, $feeCents);
    }

    private function product(Tenant $tenant, int $priceCents): Product
    {
        return Product::factory()->create([
            'tenant_id' => $tenant->id,
            'price_cents' => $priceCents,
        ]);
    }

    /**
     * @return array{product: Product, qty: int}
     */
    private function line(Product $product, int $qty): array
    {
        return ['product' => $product, 'qty' => $qty];
    }

    private function percentCoupon(
        Tenant $tenant,
        string $code,
        int $basisPoints,
        bool $individualUse = false,
        bool $freeShipping = false,
    ): Coupon {
        return Coupon::factory()->create([
            'tenant_id' => $tenant->id,
            'code' => $code,
            'status' => CouponStatus::PUBLISHED,
            'discount_type' => CouponDiscountType::PERCENT,
            'percent_bps' => $basisPoints,
            'amount_cents' => null,
            'free_shipping' => $freeShipping,
            'individual_use' => $individualUse,
        ]);
    }

    private function fixedCoupon(Tenant $tenant, string $code, int $amountCents, bool $freeShipping = false): Coupon
    {
        return Coupon::factory()->create([
            'tenant_id' => $tenant->id,
            'code' => $code,
            'status' => CouponStatus::PUBLISHED,
            'discount_type' => CouponDiscountType::FIXED,
            'percent_bps' => null,
            'amount_cents' => $amountCents,
            'free_shipping' => $freeShipping,
        ]);
    }

    private function shippingCoupon(Tenant $tenant, string $code): Coupon
    {
        return Coupon::factory()->create([
            'tenant_id' => $tenant->id,
            'code' => $code,
            'status' => CouponStatus::PUBLISHED,
            'discount_type' => CouponDiscountType::FIXED,
            'percent_bps' => null,
            'amount_cents' => null,
            'free_shipping' => true,
        ]);
    }
}
