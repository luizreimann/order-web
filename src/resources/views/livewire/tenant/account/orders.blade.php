<div class="container py-4">
    <div class="row">
        <div class="col-12 col-md-3 mb-4">
            @include('livewire.tenant.account.menu')
        </div>

        <div class="col-12 col-md-9">
            @if(count($orders) > 0)
                <x-card>
                    <x-slot:header>
                        <x-section-title>Pedidos</x-section-title>
                    </x-slot:header>

                    <x-data-table>
                        <x-slot:head>
                            <th>Número</th>
                            <th>Data</th>
                            <th>Status</th>
                            <th>Total</th>
                        </x-slot:head>

                        @foreach($orders as $order)
                            @php
                                $orderUrl = route('tenant.account.orders.show', ['tenant' => $tenant->slug, 'orderId' => $order->id]);
                            @endphp
                            <tr>
                                <td><a href="{{ $orderUrl }}" class="text-reset text-decoration-none">{{ $order->number }}</a></td>
                                <td><a href="{{ $orderUrl }}" class="text-reset text-decoration-none">{{ $order->created_at->format('d/m/Y H:i') }}</a></td>
                                <td>
                                    <a href="{{ $orderUrl }}" class="text-reset text-decoration-none">
                                        <x-status-badge :status="$order->status" />
                                    </a>
                                </td>
                                <td><a href="{{ $orderUrl }}" class="text-reset text-decoration-none">R$ {{ number_format($order->total_cents / 100, 2, ',', '.') }}</a></td>
                            </tr>
                        @endforeach
                    </x-data-table>
                </x-card>
            @else
                <x-empty-state message="Você ainda não fez nenhum pedido." />
            @endif
        </div>
    </div>
</div>
