<?php

namespace App\Services;

use App\Enums\FulfillmentType;
use App\Enums\PaymentMethod;
use App\Models\Order;
use App\Models\Tenant;
use App\Support\CpfCnpj;
use App\Support\Money;
use App\Support\Phone;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

/**
 * Fatura do pedido. Imprime as colunas gravadas e a loja como está.
 * Não recalcula subtotal, desconto, taxa nem total, e não grava arquivo.
 * A logo entra pelos bytes do disco public, sem HTTP.
 */
class OrderInvoice
{
    public function __construct(private SchedulingService $scheduling) {}

    public function render(Order $order): string
    {
        $pdf = Pdf::loadView('invoices.order', $this->viewData($order), [], 'UTF-8');
        $pdf->setPaper('a4', 'portrait');
        $pdf->setOption('defaultFont', 'DejaVu Sans');
        $pdf->setOption('isRemoteEnabled', false);

        return $pdf->output();
    }

    /**
     * @return array<string, mixed>
     */
    private function viewData(Order $order): array
    {
        $tenant = Tenant::query()->findOrFail($order->tenant_id);
        $timezone = $this->scheduling->timezone($tenant);
        $scheduled = $this->scheduled($order, $timezone);
        $discount = $this->discount($order);
        $fee = $this->fee($order);
        $whatsapp = $this->whatsapp($tenant);

        return [
            'storeName' => (string) $tenant->name,
            'logo' => $this->logo($tenant),
            'document' => $this->document($tenant),
            'storeAddressLines' => $this->storeAddressLines($tenant),
            'customerName' => $this->text($order->customer_name),
            'customerPhone' => $this->phone($order->customer_phone),
            'customerAddressLines' => $this->customerAddressLines($order),
            'number' => (string) $order->number,
            'orderedOn' => $order->created_at->copy()->timezone($timezone)->format('d/m/Y'),
            'paymentLabel' => $this->paymentLabel($order),
            'items' => $this->items($order),
            'notes' => $this->text($order->notes),
            'subtotal' => $this->money((int) $order->subtotal_cents),
            'discountLabel' => $discount === null ? null : $discount['label'],
            'discountAmount' => $discount === null ? null : $discount['amount'],
            'feeLabel' => $fee === null ? null : $fee['label'],
            'feeAmount' => $fee === null ? null : $fee['amount'],
            'total' => $this->money((int) $order->total_cents),
            'fulfillmentLabel' => $order->fulfillment_type->label(),
            'scheduledTitle' => $scheduled === null ? null : $scheduled['title'],
            'scheduledValue' => $scheduled === null ? null : $scheduled['value'],
            'footer' => $whatsapp === null
                ? null
                : 'Em caso de dúvidas, entre em contato via WhatsApp '.$whatsapp,
        ];
    }

    /**
     * Data URI dos bytes no disco `public`. Sem caminho ou sem arquivo, null.
     */
    private function logo(Tenant $tenant): ?string
    {
        $path = $tenant->logo_path;

        if (! is_string($path) || $path === '') {
            return null;
        }

        $disk = Storage::disk('public');

        if (! $disk->exists($path)) {
            return null;
        }

        $bytes = $disk->get($path);

        if (! is_string($bytes) || $bytes === '') {
            return null;
        }

        $mime = $this->logoMime($bytes);

        if ($mime === null) {
            return null;
        }

        // O dompdf aplica rawurldecode antes do base64; o `+` sem escape vira espaço.
        return 'data:'.$mime.';base64,'.rawurlencode(base64_encode($bytes));
    }

    private function logoMime(string $bytes): ?string
    {
        $info = @getimagesizefromstring($bytes);

        if (! is_array($info)) {
            return null;
        }

        return match ($info['mime']) {
            'image/png', 'image/jpeg', 'image/webp', 'image/gif' => $info['mime'],
            default => null,
        };
    }

    private function document(Tenant $tenant): ?string
    {
        $stored = data_get($tenant->settings, 'store.document');
        $canonical = CpfCnpj::canonical(is_string($stored) ? $stored : null);

        if ($canonical === null) {
            return null;
        }

        $label = strlen($canonical) === 11 ? 'CPF' : 'CNPJ';

        return $label.' '.CpfCnpj::format($canonical);
    }

    /**
     * Rua e número, complemento, bairro, cidade e estado. Sem o CEP e sem o
     * interruptor da vitrine: `getFormattedAddress` devolve null quando
     * `show_on_storefront` é falso.
     *
     * @return list<string>
     */
    private function storeAddressLines(Tenant $tenant): array
    {
        $address = data_get($tenant->settings, 'address');

        if (! is_array($address)) {
            return [];
        }

        $lines = [];
        $street = $this->join([
            $this->text($address['street'] ?? null),
            $this->text($address['number'] ?? null),
        ], ', ');

        if ($street !== null) {
            $lines[] = $street;
        }

        foreach (['complement', 'neighborhood'] as $key) {
            $part = $this->text($address[$key] ?? null);

            if ($part !== null) {
                $lines[] = $part;
            }
        }

        $city = $this->join([
            $this->text($address['city'] ?? null),
            $this->text($address['state'] ?? null),
        ], ' - ');

        if ($city !== null) {
            $lines[] = $city;
        }

        return $lines;
    }

    /**
     * @return list<string>
     */
    private function customerAddressLines(Order $order): array
    {
        if ($order->fulfillment_type !== FulfillmentType::Delivery) {
            return [];
        }

        $lines = [];

        foreach ([$order->address_line1, $order->address_line2] as $line) {
            $text = $this->text($line);

            if ($text !== null) {
                $lines[] = $text;
            }
        }

        $place = $this->join([
            $this->text($order->address_city),
            $this->text($order->address_state),
        ], ' - ');

        if ($place !== null) {
            $lines[] = $place;
        }

        $postal = $this->text($order->address_postal_code);

        if ($postal !== null) {
            $lines[] = $postal;
        }

        return $lines;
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
     * @return list<array{name: string, quantity: int, price: string, notes: string|null}>
     */
    private function items(Order $order): array
    {
        $items = [];

        foreach ($order->items()->orderBy('created_at')->orderBy('id')->get() as $item) {
            $items[] = [
                'name' => (string) $item->name,
                'quantity' => (int) $item->quantity,
                'price' => $this->money((int) $item->total_cents),
                'notes' => $this->text($item->notes),
            ];
        }

        return $items;
    }

    /**
     * @return array{label: string, amount: string}|null
     */
    private function discount(Order $order): ?array
    {
        if ((int) $order->discount_cents <= 0) {
            return null;
        }

        $codes = [];

        foreach ($order->orderCoupons()->orderBy('position')->orderBy('id')->get() as $line) {
            if ((int) $line->discount_cents > 0 && $line->code !== '') {
                $codes[] = $line->code;
            }
        }

        $label = 'Desconto';

        if ($codes !== []) {
            $label .= ' ('.implode(', ', $codes).')';
        }

        return [
            'label' => $label,
            'amount' => $this->money((int) $order->discount_cents),
        ];
    }

    /**
     * Entrega sempre, inclusive taxa zero. Retirada só se a taxa é maior que zero.
     *
     * @return array{label: string, amount: string}|null
     */
    private function fee(Order $order): ?array
    {
        $cents = (int) $order->delivery_fee_cents;

        return match ($order->fulfillment_type) {
            FulfillmentType::Delivery => [
                'label' => $this->deliveryFeeLabel($order),
                'amount' => $this->money($cents),
            ],
            FulfillmentType::Pickup => $cents > 0
                ? ['label' => 'Retirada', 'amount' => $this->money($cents)]
                : null,
        };
    }

    private function deliveryFeeLabel(Order $order): string
    {
        $region = data_get($order->meta, 'fulfillment.region_name');
        $label = 'Entrega';

        if (is_string($region) && $region !== '') {
            $label .= ' via '.$region;
        }

        return $label;
    }

    /**
     * `scheduled_on` é o dia gravado, sem converter. Sem ele, o dia é
     * `scheduled_for` no fuso da loja.
     *
     * @return array{title: string, value: string}|null
     */
    private function scheduled(Order $order, string $timezone): ?array
    {
        if ($order->scheduled_on !== null) {
            $day = $order->scheduled_on->format('d/m/Y');
        } elseif ($order->scheduled_for !== null) {
            $day = $order->scheduled_for->copy()->timezone($timezone)->format('d/m/Y');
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

    private function whatsapp(Tenant $tenant): ?string
    {
        return $this->phone(data_get($tenant->settings, 'contact.whatsapp'));
    }

    private function phone(mixed $phone): ?string
    {
        $display = Phone::display($phone);

        if (! is_string($display) || $display === '') {
            return null;
        }

        return $display;
    }

    private function text(mixed $value): ?string
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        return $value;
    }

    /**
     * @param  list<string|null>  $parts
     */
    private function join(array $parts, string $separator): ?string
    {
        $filled = [];

        foreach ($parts as $part) {
            if (is_string($part) && $part !== '') {
                $filled[] = $part;
            }
        }

        if ($filled === []) {
            return null;
        }

        return implode($separator, $filled);
    }

    private function money(int $cents): string
    {
        return 'R$ '.Money::format($cents);
    }
}
