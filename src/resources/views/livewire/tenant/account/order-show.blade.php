<div class="container py-4">
    <div class="row">
        <div class="col-12 col-md-3 mb-4">
            @include('livewire.tenant.account.menu')
        </div>

        <div class="col-12 col-md-9">
            <div class="vstack gap-4">
                <div class="vstack gap-2">
                    <x-page-header
                        :title="'Pedido #'.$order->number"
                        :subtitle="'Criado em '.$order->created_at->format('d/m/Y H:i')">
                        <x-slot:breadcrumb>
                            <li class="breadcrumb-item"><a href="{{ route('tenant.account', ['tenant' => $tenant->slug]) }}">Conta</a></li>
                            <li class="breadcrumb-item"><a href="{{ route('tenant.account.orders', ['tenant' => $tenant->slug]) }}">Pedidos</a></li>
                            <li class="breadcrumb-item active" aria-current="page">{{ $order->number }}</li>
                        </x-slot:breadcrumb>
                        <x-slot:actions>
                            <x-btn variant="secondary" outline
                                   :href="route('tenant.account.orders.invoice', ['tenant' => $tenant->slug, 'orderId' => $order->id])">
                                <x-slot:icon><i class="fa-solid fa-file-arrow-down"></i></x-slot:icon>
                                Baixar fatura
                            </x-btn>
                        </x-slot:actions>
                    </x-page-header>

                    <div>
                        <x-status-badge :status="$order->status" />
                    </div>
                </div>

                <x-card>
                    <div class="vstack gap-3">
                        <x-section-title>Itens</x-section-title>

                        <x-data-table>
                            <x-slot:head>
                                <th>Produto</th>
                                <th class="text-end">Quantidade</th>
                                <th class="text-end">Preço</th>
                            </x-slot:head>

                            @foreach($order->items as $item)
                                <tr>
                                    <td>
                                        <div>{{ $item->name }}</div>
                                        @if(is_string($item->notes) && $item->notes !== '')
                                            <div class="text-body-secondary small">{{ $item->notes }}</div>
                                        @endif
                                    </td>
                                    <td class="text-end">{{ $item->quantity }}</td>
                                    <td class="text-end">R$ {{ number_format($item->total_cents / 100, 2, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </x-data-table>

                        <hr class="m-0">

                        <div class="d-flex justify-content-end">
                            <div class="min-w-280">
                                <div class="d-flex justify-content-between gap-3">
                                    <div class="text-body-secondary">Subtotal</div>
                                    <div>R$ {{ number_format($order->subtotal_cents / 100, 2, ',', '.') }}</div>
                                </div>

                                @if($order->discount_cents > 0)
                                    <div class="d-flex justify-content-between gap-3">
                                        <div class="text-body-secondary">
                                            Desconto
                                            @if($discountCodes !== [])
                                                ({{ implode(', ', $discountCodes) }})
                                            @endif
                                        </div>
                                        <div>R$ {{ number_format($order->discount_cents / 100, 2, ',', '.') }}</div>
                                    </div>
                                @endif

                                @if($feeLine)
                                    <div class="d-flex justify-content-between gap-3">
                                        <div class="text-body-secondary">{{ $feeLine['label'] }}</div>
                                        <div>R$ {{ number_format($feeLine['cents'] / 100, 2, ',', '.') }}</div>
                                    </div>
                                @endif

                                <div class="d-flex justify-content-between gap-3 mt-2">
                                    <div class="fw-semibold">Total</div>
                                    <div class="fw-semibold">R$ {{ number_format($order->total_cents / 100, 2, ',', '.') }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </x-card>

                <x-card>
                    <div class="vstack gap-3">
                        <x-section-title>Recebimento</x-section-title>

                        @php($customerDocument = \App\Support\CpfCnpj::format($order->customer_document))
                        @if($customerName || $customerPhone || $customerDocument !== '')
                            <div>
                                @if($customerName)
                                    <div class="fw-semibold">{{ $customerName }}</div>
                                @endif
                                @if($customerPhone)
                                    <div class="text-body-secondary">{{ $customerPhone }}</div>
                                @endif
                                @if($customerDocument !== '')
                                    <div id="customerDocument" class="text-body-secondary">{{ $customerDocument }}</div>
                                @endif
                            </div>
                        @endif

                        @if($order->fulfillment_type)
                            <div class="d-flex justify-content-between gap-3">
                                <div class="text-body-secondary">Tipo</div>
                                <div>{{ $order->fulfillment_type->label() }}</div>
                            </div>
                        @endif

                        @if($addressLines !== [])
                            <div class="text-body-secondary">
                                @foreach($addressLines as $line)
                                    <div>{{ $line }}</div>
                                @endforeach
                            </div>
                        @endif

                        @if($scheduledLine)
                            <div class="d-flex justify-content-between gap-3">
                                <div class="text-body-secondary">{{ $scheduledLine['title'] }}</div>
                                <div>{{ $scheduledLine['value'] }}</div>
                            </div>
                        @endif

                        @if($paymentLabel)
                            <div class="d-flex justify-content-between gap-3">
                                <div class="text-body-secondary">Método de pagamento</div>
                                <div>{{ $paymentLabel }}</div>
                            </div>
                        @endif
                    </div>
                </x-card>

                @if($notes)
                    <x-card>
                        <div class="vstack gap-2">
                            <x-section-title>Observações</x-section-title>
                            <div>{{ $notes }}</div>
                        </div>
                    </x-card>
                @endif
            </div>
        </div>
    </div>
</div>
