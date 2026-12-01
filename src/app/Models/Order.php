<?php

namespace App\Models;

use App\Enums\FulfillmentType;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\TenantScoped;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model implements TenantScoped
{
    use BelongsToTenant, HasFactory, HasUuids;

    protected $fillable = [
        'tenant_id',
        'customer_id',
        'number',
        'status',
        'payment_status',
        'payment_method',
        'customer_name',
        'customer_document',
        'customer_phone',
        'fulfillment_type',
        'scheduled_for',
        'scheduled_on',
        'notes',
        'subtotal_cents',
        'discount_cents',
        'delivery_fee_cents',
        'total_cents',
        'address_line1',
        'address_line2',
        'address_city',
        'address_state',
        'address_postal_code',
        'meta',
    ];

    protected $casts = [
        'status' => OrderStatus::class,
        'payment_status' => PaymentStatus::class,
        'fulfillment_type' => FulfillmentType::class,
        'scheduled_for' => 'datetime',
        'scheduled_on' => 'date',
        'subtotal_cents' => 'integer',
        'discount_cents' => 'integer',
        'delivery_fee_cents' => 'integer',
        'total_cents' => 'integer',
        'meta' => 'array',
    ];

    /** @return HasMany<OrderItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /** @return HasMany<OrderCoupon, $this> */
    public function orderCoupons(): HasMany
    {
        return $this->hasMany(OrderCoupon::class)->orderBy('position');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * `withTrashed`: o cliente pode ter sido excluído (soft delete, E2.5), mas o
     * pedido histórico continua apontando para ele.
     *
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    public function scopeForTenant($query, string $tenantId)
    {
        return $query->where($this->qualifyColumn('tenant_id'), $tenantId);
    }

    protected static function booted(): void
    {
        static::creating(function (Order $order) {
            if ($order->number) {
                return;
            }

            // O incremento é atômico e escopado por (tenant_id, key).
            // Ver TenantCounter::nextValue() — o model tem chave composta e
            // NÃO pode ser salvo via save() (geraria UPDATE sem WHERE).
            $order->number = TenantCounter::nextValue($order->tenant_id, 'orders');
        });
    }
}
