<?php

namespace Database\Factories;

use App\Enums\CouponDiscountType;
use App\Enums\CouponStatus;
use App\Models\Coupon;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Coupon>
 */
class CouponFactory extends Factory
{
    protected $model = Coupon::class;

    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'code' => strtoupper(fake()->unique()->bothify('??##??')),
            'description' => null,
            'status' => CouponStatus::DRAFT,
            'discount_type' => CouponDiscountType::PERCENT,
            'percent_bps' => 1000,
            'amount_cents' => null,
            'free_shipping' => false,
            'expires_on' => null,
            'minimum_subtotal_cents' => null,
            'maximum_subtotal_cents' => null,
            'individual_use' => false,
            'exclude_sale_items' => false,
            'phones' => [],
            'usage_limit' => null,
            'usage_limit_per_customer' => null,
        ];
    }
}
