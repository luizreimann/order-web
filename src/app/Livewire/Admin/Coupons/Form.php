<?php

namespace App\Livewire\Admin\Coupons;

use App\Enums\CouponDiscountType;
use App\Enums\CouponStatus;
use App\Livewire\Admin\Concerns\AuthorizesOnHydrate;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\Tenant;
use App\Rules\ValidMoney;
use App\Rules\ValidPercent;
use App\Services\CouponService;
use App\Support\Money;
use App\Support\Percent;
use App\Support\Phone;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class Form extends Component
{
    use AuthorizesOnHydrate;

    public Tenant $tenant;

    public ?Coupon $couponModel = null;

    public string $code = '';

    public string $description = '';

    public string $status = 'draft';

    public string $discount_type = 'percent';

    public string $discount_value = '';

    public bool $free_shipping = false;

    public string $expires_on = '';

    public string $minimum_subtotal = '';

    public string $maximum_subtotal = '';

    public bool $individual_use = false;

    public bool $exclude_sale_items = false;

    /** @var list<string> */
    public array $product_ids = [];

    /** @var list<string> */
    public array $category_ids = [];

    public string $phonesText = '';

    public ?int $usage_limit = null;

    public ?int $usage_limit_per_customer = null;

    public function mount(Tenant $tenant, ?string $couponId = null): void
    {
        $this->tenant = $tenant;

        if ($couponId) {
            $this->couponModel = Coupon::query()
                ->forTenant($tenant->id)
                ->where('id', $couponId)
                ->firstOrFail();

            $this->fillFromModel();
        }

        $this->authorizeView();
    }

    public function generateCode(): void
    {
        $this->authorizeView();

        $this->code = app(CouponService::class)->generateCode($this->tenant);
    }

    public function save(): void
    {
        $this->authorizeView();

        $this->code = strtoupper(trim($this->code));
        $this->description = trim($this->description);
        $this->discount_value = trim($this->discount_value);
        $this->expires_on = trim($this->expires_on);
        $this->minimum_subtotal = trim($this->minimum_subtotal);
        $this->maximum_subtotal = trim($this->maximum_subtotal);
        $this->phonesText = trim($this->phonesText);

        $this->validate();

        $data = $this->attributesForStorage();

        DB::transaction(function () use ($data): void {
            if ($this->couponModel) {
                $coupon = Coupon::query()
                    ->forTenant($this->tenant->id)
                    ->where('id', $this->couponModel->id)
                    ->firstOrFail();

                $this->authorize('update', $coupon);
                $coupon->fill($data)->save();
            } else {
                $this->authorize('create', [Coupon::class, $this->tenant]);
                $coupon = Coupon::query()->create($data);
            }

            $coupon->products()->sync($this->product_ids);
            $coupon->categories()->sync($this->category_ids);
        });

        session()->flash('status', 'Cupom salvo com sucesso!');
        $this->redirectRoute('tenant.admin.coupons.index', ['tenant' => $this->tenant->slug]);
    }

    public function delete(): void
    {
        $this->authorizeView();

        $coupon = Coupon::query()
            ->forTenant($this->tenant->id)
            ->where('id', $this->couponModel?->id)
            ->firstOrFail();

        $this->authorize('delete', $coupon);

        $coupon->delete();

        $this->couponModel = null;

        session()->flash('status', 'Cupom excluído.');
        $this->redirectRoute('tenant.admin.coupons.index', ['tenant' => $this->tenant->slug]);
    }

    protected function rules(): array
    {
        $unique = Rule::unique('coupons', 'code')
            ->where(fn ($query) => $query->where('tenant_id', $this->tenant->id));

        if ($this->couponModel?->id) {
            $unique->ignore($this->couponModel->id);
        }

        return [
            'code' => ['required', 'string', 'regex:/^[A-Z0-9]{1,32}$/', $unique],
            'description' => ['nullable', 'string', 'max:200'],
            'status' => ['required', Rule::in(CouponStatus::values())],
            'discount_type' => ['required', Rule::in(CouponDiscountType::values())],
            'discount_value' => [
                Rule::requiredIf(fn () => ! $this->free_shipping),
                'nullable',
                'string',
                $this->discountValueRule(),
            ],
            'free_shipping' => ['boolean'],
            'expires_on' => ['nullable', 'date_format:Y-m-d'],
            'minimum_subtotal' => ['nullable', 'string', new ValidMoney],
            'maximum_subtotal' => ['nullable', 'string', new ValidMoney, $this->maximumSubtotalRule()],
            'individual_use' => ['boolean'],
            'exclude_sale_items' => ['boolean'],
            'product_ids' => ['array'],
            'product_ids.*' => [
                'uuid',
                Rule::exists('products', 'id')->where(
                    fn ($query) => $query->where('tenant_id', $this->tenant->id)->whereNull('deleted_at'),
                ),
            ],
            'category_ids' => ['array'],
            'category_ids.*' => [
                'uuid',
                Rule::exists('categories', 'id')->where(
                    fn ($query) => $query->where('tenant_id', $this->tenant->id)->whereNull('deleted_at'),
                ),
            ],
            'phonesText' => ['nullable', 'string', $this->phonesRule()],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'usage_limit_per_customer' => ['nullable', 'integer', 'min:1'],
        ];
    }

    protected function authorizeView(): void
    {
        $this->authorize('manageCatalog', $this->tenant);

        if ($this->couponModel) {
            $this->authorize('update', $this->couponModel);
        } else {
            $this->authorize('create', [Coupon::class, $this->tenant]);
        }
    }

    public function render()
    {
        return view('livewire.admin.coupons.form', [
            'products' => Product::query()
                ->forTenant($this->tenant->id)
                ->orderBy('name')
                ->get(['id', 'name']),
            'categories' => Category::query()
                ->forTenant($this->tenant->id)
                ->orderBy('name')
                ->get(['id', 'name']),
            'statuses' => CouponStatus::cases(),
            'discountTypes' => CouponDiscountType::cases(),
        ])->layout('layouts.tenant-admin');
    }

    /**
     * @return array<string, mixed>
     */
    private function attributesForStorage(): array
    {
        $percent = null;
        $amount = null;

        if ($this->discount_value !== '') {
            if ($this->discount_type === CouponDiscountType::FIXED->value) {
                $amount = Money::toCents($this->discount_value);
                $amount = $amount !== null && $amount > 0 ? $amount : null;
            } else {
                $percent = Percent::toBasisPoints($this->discount_value);
            }
        }

        if ($percent === null && $amount === null && ($this->discount_value !== '' || ! $this->free_shipping)) {
            throw ValidationException::withMessages([
                'discount_value' => 'Informe um desconto ou ligue o frete grátis.',
            ]);
        }

        return [
            'tenant_id' => $this->tenant->id,
            'code' => $this->code,
            'description' => $this->description !== '' ? $this->description : null,
            'status' => $this->status,
            'discount_type' => $this->discount_type,
            'percent_bps' => $percent,
            'amount_cents' => $amount,
            'free_shipping' => $this->free_shipping,
            'expires_on' => $this->expires_on !== '' ? $this->expires_on : null,
            'minimum_subtotal_cents' => $this->centsOrNull($this->minimum_subtotal),
            'maximum_subtotal_cents' => $this->centsOrNull($this->maximum_subtotal),
            'individual_use' => $this->individual_use,
            'exclude_sale_items' => $this->exclude_sale_items,
            'phones' => $this->canonicalPhones(),
            'usage_limit' => $this->usage_limit,
            'usage_limit_per_customer' => $this->usage_limit_per_customer,
        ];
    }

    private function fillFromModel(): void
    {
        $coupon = $this->couponModel;

        if (! $coupon) {
            return;
        }

        $this->code = $coupon->code;
        $this->description = $coupon->description ?? '';
        $this->status = $coupon->status instanceof CouponStatus ? $coupon->status->value : (string) $coupon->status;
        $this->discount_type = $coupon->discount_type instanceof CouponDiscountType
            ? $coupon->discount_type->value
            : (string) $coupon->discount_type;
        $this->discount_value = $this->discountValueFromModel($coupon);
        $this->free_shipping = (bool) $coupon->free_shipping;
        $this->expires_on = $coupon->expires_on?->format('Y-m-d') ?? '';
        $this->minimum_subtotal = $coupon->minimum_subtotal_cents !== null
            ? Money::format((int) $coupon->minimum_subtotal_cents)
            : '';
        $this->maximum_subtotal = $coupon->maximum_subtotal_cents !== null
            ? Money::format((int) $coupon->maximum_subtotal_cents)
            : '';
        $this->individual_use = (bool) $coupon->individual_use;
        $this->exclude_sale_items = (bool) $coupon->exclude_sale_items;
        $this->product_ids = $coupon->products()->pluck('products.id')->all();
        $this->category_ids = $coupon->categories()->pluck('categories.id')->all();
        $this->phonesText = implode("\n", array_map(
            fn (mixed $phone): string => Phone::format(is_string($phone) ? $phone : ''),
            $coupon->phones ?? [],
        ));
        $this->usage_limit = $coupon->usage_limit !== null ? (int) $coupon->usage_limit : null;
        $this->usage_limit_per_customer = $coupon->usage_limit_per_customer !== null
            ? (int) $coupon->usage_limit_per_customer
            : null;
    }

    private function discountValueFromModel(Coupon $coupon): string
    {
        if ($coupon->discount_type === CouponDiscountType::PERCENT && $coupon->percent_bps !== null) {
            return $this->formatPercent((int) $coupon->percent_bps);
        }

        if ($coupon->discount_type === CouponDiscountType::FIXED && $coupon->amount_cents !== null) {
            return Money::format((int) $coupon->amount_cents);
        }

        return '';
    }

    private function formatPercent(int $basisPoints): string
    {
        return intdiv($basisPoints, 100).','.str_pad((string) ($basisPoints % 100), 2, '0', STR_PAD_LEFT);
    }

    private function discountValueRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_string($value) || $value === '') {
                return;
            }

            if ($this->discount_type === CouponDiscountType::FIXED->value) {
                $failed = false;
                (new ValidMoney)->validate($attribute, $value, function (string $message) use (&$failed, $fail): void {
                    $failed = true;
                    $fail($message);
                });

                if ($failed) {
                    return;
                }

                $cents = Money::toCents($value);

                if ($cents === null || $cents < 1) {
                    $fail('Informe um valor maior que zero.');
                }

                return;
            }

            (new ValidPercent)->validate($attribute, $value, $fail);
        };
    }

    private function maximumSubtotalRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $min = $this->centsOrNull($this->minimum_subtotal);
            $max = $this->centsOrNull(is_string($value) ? $value : null);

            if ($min !== null && $max !== null && $min > $max) {
                $fail('O gasto mínimo não pode ser maior que o gasto máximo.');
            }
        };
    }

    private function phonesRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_string($value) || trim($value) === '') {
                return;
            }

            foreach ($this->phoneLines($value) as $line) {
                if (! Phone::isValid($line)) {
                    $fail('Informe um telefone válido com DDD (ex.: (11) 99999-9999).');

                    return;
                }
            }
        };
    }

    private function centsOrNull(mixed $value): ?int
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        return Money::toCents($value);
    }

    /** @return list<string> */
    private function phoneLines(string $text): array
    {
        $parts = preg_split('/[\r\n,;]+/', $text) ?: [];
        $lines = [];

        foreach ($parts as $part) {
            if (! is_string($part)) {
                continue;
            }

            $part = trim($part);

            if ($part !== '') {
                $lines[] = $part;
            }
        }

        return $lines;
    }

    /** @return list<string> */
    private function canonicalPhones(): array
    {
        $seen = [];
        $phones = [];

        foreach ($this->phoneLines($this->phonesText) as $line) {
            $canonical = Phone::normalize($line);

            if ($canonical === '' || isset($seen[$canonical])) {
                continue;
            }

            $seen[$canonical] = true;
            $phones[] = $canonical;
        }

        return $phones;
    }
}
