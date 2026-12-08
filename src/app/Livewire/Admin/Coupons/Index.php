<?php

namespace App\Livewire\Admin\Coupons;

use App\Enums\CouponDiscountType;
use App\Enums\OrderStatus;
use App\Livewire\Admin\Concerns\AuthorizesOnHydrate;
use App\Models\Coupon;
use App\Models\OrderCoupon;
use App\Models\Tenant;
use App\Support\Money;
use Illuminate\Support\Collection;
use Livewire\Component;

class Index extends Component
{
    use AuthorizesOnHydrate;

    public Tenant $tenant;

    public string $search = '';

    public function mount(Tenant $tenant): void
    {
        $this->tenant = $tenant;

        $this->authorizeView();
    }

    public function delete(string $couponId): void
    {
        $coupon = Coupon::query()
            ->forTenant($this->tenant->id)
            ->where('id', $couponId)
            ->firstOrFail();

        $this->authorize('delete', $coupon);

        $coupon->delete();

        session()->flash('status', 'Cupom excluído.');
    }

    protected function authorizeView(): void
    {
        $this->authorize('manageCatalog', $this->tenant);
        $this->authorize('viewAny', [Coupon::class, $this->tenant]);
    }

    public function render()
    {
        $query = Coupon::query()->forTenant($this->tenant->id);

        if ($this->search !== '') {
            $query->where('code', 'ilike', '%'.$this->search.'%');
        }

        $coupons = $query
            ->orderByDesc('created_at')
            ->limit(200)
            ->get();

        return view('livewire.admin.coupons.index', [
            'coupons' => $coupons,
            'uses' => $this->uses($coupons),
            'discounts' => $coupons->mapWithKeys(fn (Coupon $coupon) => [
                $coupon->id => $this->discountLabel($coupon),
            ]),
        ])->layout('layouts.tenant-admin');
    }

    /**
     * Pedidos não cancelados, por id do cupom.
     *
     * @param  Collection<int, Coupon>  $coupons
     * @return Collection<string, int>
     */
    private function uses(Collection $coupons): Collection
    {
        if ($coupons->isEmpty()) {
            return collect();
        }

        return OrderCoupon::query()
            ->forTenant($this->tenant->id)
            ->whereIn('coupon_id', $coupons->modelKeys())
            ->whereHas('order', fn ($query) => $query->where('status', '!=', OrderStatus::CANCELLED->value))
            ->selectRaw('coupon_id, count(distinct order_id) as uses')
            ->groupBy('coupon_id')
            ->pluck('uses', 'coupon_id')
            ->map(fn ($count) => (int) $count);
    }

    private function discountLabel(Coupon $coupon): string
    {
        $parts = [];

        if ($coupon->discount_type === CouponDiscountType::PERCENT && $coupon->percent_bps !== null) {
            $parts[] = $this->formatPercent((int) $coupon->percent_bps).'%';
        }

        if ($coupon->discount_type === CouponDiscountType::FIXED && $coupon->amount_cents !== null) {
            $parts[] = 'R$ '.Money::format((int) $coupon->amount_cents);
        }

        if ($coupon->free_shipping) {
            $parts[] = 'Frete grátis';
        }

        return $parts === [] ? '—' : implode(' + ', $parts);
    }

    private function formatPercent(int $basisPoints): string
    {
        return intdiv($basisPoints, 100).','.str_pad((string) ($basisPoints % 100), 2, '0', STR_PAD_LEFT);
    }
}
