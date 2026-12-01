<?php

namespace App\Livewire\Tenant\Account;

use App\Enums\FulfillmentType;
use App\Enums\PaymentMethod;
use App\Livewire\Tenant\Concerns\AuthenticatesTenantCustomer;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Tenant;
use App\Services\SchedulingService;
use App\Support\TenantContext;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Pedido')]
class OrderShow extends Component
{
    use AuthenticatesTenantCustomer;

    public Tenant $tenant;

    public Customer $customer;

    public string $orderId = '';

    public function mount(Tenant $tenant, string $orderId): void
    {
        $this->tenant = $tenant;
        $this->orderId = $orderId;

        // A exigência de login é do middleware `tenant.customer.auth`; se
        // chegou aqui sem cliente, é 403 (nunca deixa `$customer` sem valor).
        $this->customer = $this->authenticatedCustomerOrAbort();

        $this->orderFor($this->customer);
    }

    /**
     * O snapshot sobrevive ao logout e vem sem scope. A ficha não tem método
     * de escrita: relê o cliente do guard e o pedido, e não usa `$this->customer`.
     */
    public function render(SchedulingService $scheduling)
    {
        $customer = $this->authenticatedCustomerOrAbort();
        $order = $this->orderFor($customer);

        return view('livewire.tenant.account.order-show', [
            'order' => $order,
            'customerName' => $this->filledString($order->customer_name),
            'customerPhone' => $this->filledString($order->customer_phone),
            'paymentLabel' => $this->paymentLabel($order),
            'scheduledLine' => $this->scheduledLine($order, $scheduling),
            'feeLine' => $this->feeLine($order),
            'discountCodes' => $this->discountCodes($order),
            'addressLines' => $this->addressLines($order),
            'notes' => $this->filledString($order->notes),
        ]);
    }

    private function orderFor(Customer $customer): Order
    {
        $tenant = $this->requestTenant();

        if (! Str::isUuid($this->orderId)) {
            abort(404);
        }

        return Order::query()
            ->forTenant($tenant->id)
            ->where('id', $this->orderId)
            ->where('customer_id', $customer->id)
            ->with(['items', 'orderCoupons'])
            ->firstOrFail();
    }

    /**
     * Tenant desta request. O model do snapshot não escolhe a loja.
     */
    private function requestTenant(): Tenant
    {
        $tenant = TenantContext::resolve()?->get();

        if (! $tenant instanceof Tenant || $this->tenant->id !== $tenant->id) {
            abort(404);
        }

        return $tenant;
    }

    private function paymentLabel(Order $order): ?string
    {
        $method = $order->payment_method;

        if (! is_string($method) || $method === '') {
            return null;
        }

        return PaymentMethod::tryFrom($method)?->label() ?? $method;
    }

    /**
     * @return array{title: string, value: string}|null
     */
    private function scheduledLine(Order $order, SchedulingService $scheduling): ?array
    {
        if ($order->scheduled_on !== null) {
            $day = $order->scheduled_on->format('d/m/Y');
        } elseif ($order->scheduled_for !== null) {
            $day = $order->scheduled_for
                ->copy()
                ->timezone($scheduling->timezone($this->requestTenant()))
                ->format('d/m/Y');
        } else {
            return null;
        }

        $label = data_get($order->meta, 'scheduling.option.label');

        if (is_string($label) && $label !== '') {
            $day .= ' '.$label;
        }

        return [
            'title' => $order->fulfillment_type === FulfillmentType::Delivery
                ? 'Data de entrega'
                : 'Data de retirada',
            'value' => $day,
        ];
    }

    /**
     * Entrega sempre, inclusive taxa zero. Retirada só se a taxa é maior que zero.
     *
     * @return array{label: string, cents: int}|null
     */
    private function feeLine(Order $order): ?array
    {
        $cents = (int) $order->delivery_fee_cents;

        if ($order->fulfillment_type === FulfillmentType::Delivery) {
            $region = data_get($order->meta, 'fulfillment.region_name');
            $label = 'Entrega';

            if (is_string($region) && $region !== '') {
                $label .= ' via '.$region;
            }

            return ['label' => $label, 'cents' => $cents];
        }

        if ($order->fulfillment_type === FulfillmentType::Pickup && $cents > 0) {
            return ['label' => 'Retirada', 'cents' => $cents];
        }

        return null;
    }

    /**
     * @return list<string>
     */
    private function discountCodes(Order $order): array
    {
        if ($order->discount_cents <= 0) {
            return [];
        }

        $codes = [];

        foreach ($order->orderCoupons as $line) {
            if ($line->discount_cents > 0 && is_string($line->code) && $line->code !== '') {
                $codes[] = $line->code;
            }
        }

        return $codes;
    }

    /**
     * @return list<string>
     */
    private function addressLines(Order $order): array
    {
        if ($order->fulfillment_type !== FulfillmentType::Delivery) {
            return [];
        }

        $lines = [];

        foreach ([$order->address_line1, $order->address_line2] as $line) {
            if (is_string($line) && $line !== '') {
                $lines[] = $line;
            }
        }

        $city = is_string($order->address_city) ? $order->address_city : '';
        $state = is_string($order->address_state) ? $order->address_state : '';
        $place = trim($city.($city !== '' && $state !== '' ? ' - ' : '').$state);

        if ($place !== '') {
            $lines[] = $place;
        }

        if (is_string($order->address_postal_code) && $order->address_postal_code !== '') {
            $lines[] = $order->address_postal_code;
        }

        return $lines;
    }

    private function filledString(mixed $value): ?string
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        return $value;
    }
}
