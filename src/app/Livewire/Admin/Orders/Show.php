<?php

namespace App\Livewire\Admin\Orders;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\InsufficientStockException;
use App\Exceptions\SchedulingException;
use App\Livewire\Admin\Concerns\AuthorizesOnHydrate;
use App\Models\Order;
use App\Models\Tenant;
use App\Services\OrderService;
use App\Services\WhatsAppNotifier;
use Illuminate\Validation\Rule;
use Livewire\Component;

class Show extends Component
{
    use AuthorizesOnHydrate;

    public Tenant $tenant;

    public Order $order;

    public string $status = '';

    public string $payment_status = '';

    public ?string $payment_method = null;

    public string $whatsapp_message = '';

    public function mount(Tenant $tenant, string $orderId): void
    {
        $this->tenant = $tenant;

        $this->order = Order::query()
            ->forTenant($tenant->id)
            ->with(['items', 'orderCoupons'])
            ->where('id', $orderId)
            ->firstOrFail();

        $this->authorizeView();

        $this->status = $this->order->status->value;
        $this->payment_status = $this->order->payment_status->value;
        $this->payment_method = $this->order->payment_method;
    }

    public function updateStatus(OrderService $orders): void
    {
        $this->authorize('update', $this->order);

        $validated = $this->validate([
            'status' => ['required', Rule::enum(OrderStatus::class)],
            'payment_status' => ['required', Rule::enum(PaymentStatus::class)],
            'payment_method' => ['nullable', 'string', 'max:50'],
        ]);

        try {
            // Cancelar devolve o estoque (uma vez); reativar baixa de novo — ver OrderService::updateOrder.
            $orders->updateOrder(
                $this->order,
                OrderStatus::from($validated['status']),
                PaymentStatus::from($validated['payment_status']),
                $this->payment_method ?: null,
            );
        } catch (InsufficientStockException $e) {
            $this->addError('status', 'Não é possível reativar o pedido: '.$e->getMessage());

            return;
        } catch (SchedulingException $e) {
            $this->addError('status', 'Não é possível reabrir o pedido: '.$e->getMessage());

            return;
        }

        session()->flash('status', 'Pedido atualizado!');
    }

    public function sendWhatsAppMessage(WhatsAppNotifier $whatsApp): void
    {
        $order = Order::query()
            ->forTenant($this->tenant->id)
            ->where('id', $this->order->id)
            ->firstOrFail();

        $this->authorize('update', $order);

        $result = $whatsApp->sendManual($order, $this->whatsapp_message);

        if ($result === WhatsAppNotifier::MANUAL_SENT) {
            $this->whatsapp_message = '';
            session()->flash('status', 'Mensagem enviada.');

            return;
        }

        if ($result === WhatsAppNotifier::MANUAL_NOT_CONNECTED) {
            $this->addError('whatsapp_message', 'O WhatsApp da loja não está conectado.');

            return;
        }

        if ($result === WhatsAppNotifier::MANUAL_FAILED) {
            $this->addError('whatsapp_message', 'A mensagem não saiu.');
        }
    }

    protected function authorizeView(): void
    {
        $this->authorize('view', $this->order);
    }

    public function render()
    {
        return view('livewire.admin.orders.show')
            ->layout('layouts.tenant-admin');
    }
}
