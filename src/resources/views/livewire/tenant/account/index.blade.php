<div class="container py-4">
    <div class="row">
        <div class="col-12 col-md-3 mb-4">
            @include('livewire.tenant.account.menu')
        </div>

        <div class="col-12 col-md-9">
            <div class="vstack gap-4">
                <x-page-header :title="'Olá, '.($customer->name ?: 'Cliente').'!'" subtitle="Bem-vindo à sua área do cliente.">
                    <x-slot:actions>
                        <x-btn variant="secondary" outline wire:click="logout">
                            Sair
                        </x-btn>
                    </x-slot:actions>
                </x-page-header>

                <x-card>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <x-card muted>
                                <div class="vstack gap-2">
                                    <x-section-title sub>Telefone</x-section-title>
                                    <p class="mb-0">{{ $customer->phone }}</p>
                                </div>
                            </x-card>
                        </div>
                        <div class="col-md-6">
                            <x-card muted>
                                <div class="vstack gap-2">
                                    <x-section-title sub>E-mail</x-section-title>
                                    <p class="mb-0">{{ $customer->email ?: 'Não informado' }}</p>
                                </div>
                            </x-card>
                        </div>
                    </div>
                </x-card>

                @if(count($recentOrders) > 0)
                    <x-card>
                        <x-slot:header>
                            <x-section-title>Pedidos Recentes</x-section-title>
                        </x-slot:header>

                        <x-data-table>
                            <x-slot:head>
                                <th>Data</th>
                                <th>Status</th>
                                <th>Total</th>
                            </x-slot:head>

                            @foreach($recentOrders as $order)
                                @php
                                    $orderUrl = route('tenant.account.orders.show', ['tenant' => $tenant->slug, 'orderId' => $order->id]);
                                @endphp
                                <tr>
                                    <td>
                                        <a href="{{ $orderUrl }}" class="text-reset text-decoration-none">
                                            @if(is_string(data_get($order->meta, 'scheduling.option.label')) && $order->scheduled_on)
                                                <div>{{ $order->scheduled_on->format('d/m/Y') }} {{ data_get($order->meta, 'scheduling.option.label') }}</div>
                                            @endif
                                            {{ $order->created_at->format('d/m/Y H:i') }}
                                        </a>
                                    </td>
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
</div>
{{-- To attain knowledge, add things every day; To attain wisdom, subtract things every day. --}}
