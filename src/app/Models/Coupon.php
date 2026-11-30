<?php

namespace App\Models;

use App\Enums\CouponDiscountType;
use App\Enums\CouponStatus;
use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\TenantScoped;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Regra de desconto da loja. Sem soft delete: não há lixeira.
 */
class Coupon extends Model implements TenantScoped
{
    use BelongsToTenant, HasFactory, HasUuids;

    protected $fillable = [
        'tenant_id',
        'code',
        'description',
        'status',
        'discount_type',
        'percent_bps',
        'amount_cents',
        'free_shipping',
        'expires_on',
        'minimum_subtotal_cents',
        'maximum_subtotal_cents',
        'individual_use',
        'exclude_sale_items',
        'phones',
        'usage_limit',
        'usage_limit_per_customer',
    ];

    protected $casts = [
        'status' => CouponStatus::class,
        'discount_type' => CouponDiscountType::class,
        'percent_bps' => 'integer',
        'amount_cents' => 'integer',
        'free_shipping' => 'boolean',
        'expires_on' => 'date',
        'minimum_subtotal_cents' => 'integer',
        'maximum_subtotal_cents' => 'integer',
        'individual_use' => 'boolean',
        'exclude_sale_items' => 'boolean',
        'phones' => 'array',
        'usage_limit' => 'integer',
        'usage_limit_per_customer' => 'integer',
    ];

    public function scopeForTenant($query, string $tenantId)
    {
        return $query->where($this->qualifyColumn('tenant_id'), $tenantId);
    }

    /**
     * Pivô com `tenant_id`. A FK composta rejeita produto de outra loja.
     *
     * @return BelongsToMany<Product, $this>
     */
    public function products(): BelongsToMany
    {
        return $this->withTenantPivot($this->belongsToMany(
            Product::class,
            'coupon_product',
            'coupon_id',
            'product_id'
        ));
    }

    /**
     * @return BelongsToMany<Category, $this>
     */
    public function categories(): BelongsToMany
    {
        return $this->withTenantPivot($this->belongsToMany(
            Category::class,
            'coupon_category',
            'coupon_id',
            'category_id'
        ));
    }
}
