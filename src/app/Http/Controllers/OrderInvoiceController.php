<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Tenant;
use App\Services\OrderInvoice;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Download da fatura. Autoriza como a ficha e devolve os bytes de
 * {@see OrderInvoice}. Não lê total, taxa nem desconto do request.
 */
class OrderInvoiceController extends Controller
{
    use AuthorizesRequests;

    public function __construct(private OrderInvoice $invoices) {}

    /**
     * Cliente da loja. A busca é a da ficha: não usa OrderPolicy.
     */
    public function customer(Tenant $tenant, string $orderId): Response
    {
        $customer = Auth::guard('customer')->user();

        if (! $customer instanceof Customer || $customer->tenant_id !== $tenant->id) {
            abort(403);
        }

        if (! Str::isUuid($orderId)) {
            abort(404);
        }

        $order = Order::query()
            ->forTenant($tenant->id)
            ->where('id', $orderId)
            ->where('customer_id', $customer->id)
            ->firstOrFail();

        return $this->pdf($order);
    }

    /**
     * Loja. A mesma ordem da ficha: `forTenant`, depois `authorize('view')`.
     */
    public function admin(Tenant $tenant, string $orderId): Response
    {
        $order = Order::query()
            ->forTenant($tenant->id)
            ->where('id', $orderId)
            ->firstOrFail();

        $this->authorize('view', $order);

        return $this->pdf($order);
    }

    private function pdf(Order $order): Response
    {
        $name = 'Fatura-'.$order->number.'.pdf';

        return response($this->invoices->render($order), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$name.'"',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
