<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\TenantScoped;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Cupom gravado no pedido. Documento: o uso conta por `coupon_id`, não pelo código.
 */
class OrderCoupon extends Model implements TenantScoped
{
    use BelongsToTenant, HasUuids;

    protected $fillable = [
        'tenant_id',
        'order_id',
        'coupon_id',
        'code',
        'discount_cents',
        'free_shipping',
        'customer_phone',
        'position',
    ];

    protected $casts = [
        'discount_cents' => 'integer',
        'free_shipping' => 'boolean',
        'position' => 'integer',
    ];

    public function scopeForTenant($query, string $tenantId)
    {
        return $query->where($this->qualifyColumn('tenant_id'), $tenantId);
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Nulo depois que o cupom é apagado. O `code` da linha permanece.
     *
     * @return BelongsTo<Coupon, $this>
     */
    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }
}
