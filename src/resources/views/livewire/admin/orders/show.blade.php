<div class="vstack gap-3">
    <x-page-header :title="'Pedido #'.$order->number" :subtitle="'Criado em '.$order->created_at->format('d/m/Y H:i')">
        <x-slot:breadcrumb>
            <li class="breadcrumb-item"><a href="{{ route('tenant.admin.orders.index', ['tenant' => $tenant->slug]) }}">Pedidos</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $order->number }}</li>
        </x-slot:breadcrumb>
        <x-slot:actions>
            <x-btn variant="secondary" outline
                   :href="route('tenant.admin.orders.invoice', ['tenant' => $tenant->slug, 'orderId' => $order->id])">
                <x-slot:icon><i class="fa-solid fa-file-arrow-down"></i></x-slot:icon>
                Baixar fatura
            </x-btn>
        </x-slot:actions>
    </x-page-header>

    <div class="row g-3">
        <div class="col-lg-8">
            <x-card>
                <div class="vstack gap-3">
                    <x-section-title>Itens</x-section-title>

                    <x-data-table :columns="4">
                        <x-slot:head>
                            <th>Produto</th>
                            <th class="text-end">Qtd</th>
                            <th class="text-end">Unit.</th>
                            <th class="text-end">Total</th>
                        </x-slot:head>

                        @foreach($order->items as $it)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $it->name }}</div>
                                    @if($it->notes)
                                        <div class="text-body-secondary small">{{ $it->notes }}</div>
                                    @endif
                                </td>
                                <td class="text-end">{{ $it->quantity }}</td>
                                <td class="text-end">
                                    R$ {{ number_format($it->unit_price_cents / 100, 2, ',', '.') }}
                                </td>
                                <td class="text-end fw-semibold">
                                    R$ {{ number_format($it->total_cents / 100, 2, ',', '.') }}
                                </td>
                            </tr>
                        @endforeach
                    </x-data-table>

                    <hr class="m-0">

                    <div class="d-flex justify-content-end">
                        <div class="min-w-280">
                            <div class="d-flex justify-content-between">
                                <div class="text-body-secondary">Subtotal</div>
                                <div>R$ {{ number_format($order->subtotal_cents / 100, 2, ',', '.') }}</div>
                            </div>
                            <div class="d-flex justify-content-between">
                                <div class="text-body-secondary">Desconto</div>
                                <div>R$ {{ number_format($order->discount_cents / 100, 2, ',', '.') }}</div>
                            </div>
                            @if($order->orderCoupons->isNotEmpty())
                                <div id="orderCoupons" class="vstack gap-1 mt-1">
                                    @foreach($order->orderCoupons as $couponLine)
                                        <div class="d-flex justify-content-between small">
                                            <div class="text-body-secondary">{{ $couponLine->code }}</div>
                                            <div>R$ {{ number_format($couponLine->discount_cents / 100, 2, ',', '.') }}</div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                            @if($order->delivery_fee_cents > 0 || $order->fulfillment_type?->isDelivery())
                                <div class="d-flex justify-content-between">
                                    <div class="text-body-secondary">{{ $order->fulfillment_type?->isDelivery() ? 'Taxa de entrega' : 'Taxa de retirada' }}</div>
                                    <div>R$ {{ number_format($order->delivery_fee_cents / 100, 2, ',', '.') }}</div>
                                </div>
                            @endif
                            <div class="d-flex justify-content-between mt-2">
                                <div class="fw-semibold">Total</div>
                                <div class="fw-semibold">R$ {{ number_format($order->total_cents / 100, 2, ',', '.') }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </x-card>
        </div>

        <div class="col-lg-4">
            <div class="vstack gap-3">
                <x-card>
                    <div class="vstack gap-3">
                        <div class="vstack gap-2">
                            <x-section-title>Cliente</x-section-title>
                            <div>
                                <div class="fw-semibold">{{ $order->customer_name }}</div>
                                <div class="text-body-secondary small">{{ $order->customer_phone ?: '—' }}</div>
                                @php($customerDocument = \App\Support\CpfCnpj::format($order->customer_document))
                                @if($customerDocument !== '')
                                    <div id="customerDocument" class="text-body-secondary small">{{ $customerDocument }}</div>
                                @endif
                            </div>
                        </div>

                        <hr class="m-0">

                        <div class="vstack gap-2">
                            <x-section-title>Entrega / Retirada</x-section-title>
                            <div class="text-body-secondary">
                                {{ $order->fulfillment_type?->label() ?? 'Retirada' }}
                                @if(is_string(data_get($order->meta, 'scheduling.option.label')) && $order->scheduled_on)
                                    • {{ $order->scheduled_on->format('d/m/Y') }}
                                    • {{ data_get($order->meta, 'scheduling.option.label') }}
                                @elseif($order->scheduled_for)
                                    • {{ $order->scheduled_for->format('d/m/Y H:i') }}
                                @endif
                            </div>

                            @if($order->fulfillment_type?->isDelivery())
                                <div class="text-body-secondary small">
                                    @if(data_get($order->meta, 'fulfillment.region_name'))
                                        <strong>{{ data_get($order->meta, 'fulfillment.region_name') }}</strong><br>
                                    @endif
                                    {{ $order->address_line1 }}<br>
                                    @if($order->address_line2)
                                        {{ $order->address_line2 }}<br>
                                    @endif
                                    {{ $order->address_city }} - {{ $order->address_state }}<br>
                                    {{ $order->address_postal_code }}
                                </div>
                            @endif

                            @if($order->notes)
                                <div>
                                    <div class="text-body-secondary small">Observações</div>
                                    <div>{{ $order->notes }}</div>
                                </div>
                            @endif
                        </div>
                    </div>
                </x-card>

                <x-card>
                    <div class="vstack gap-3">
                        <x-section-title>Status</x-section-title>

                        <form wire:submit.prevent="updateStatus" class="d-grid gap-2">
                            <div>
                                <x-form-select name="status" label="Pedido" wire:model.defer="status">
                                    @foreach(\App\Enums\OrderStatus::cases() as $case)
                                        <option value="{{ $case->value }}">{{ $case->label() }}</option>
                                    @endforeach
                                </x-form-select>
                            </div>

                            <div>
                                <x-form-select name="payment_status" label="Pagamento" wire:model.defer="payment_status">
                                    @foreach(\App\Enums\PaymentStatus::cases() as $case)
                                        <option value="{{ $case->value }}">{{ $case->label() }}</option>
                                    @endforeach
                                </x-form-select>
                            </div>

                            <div>
                                <x-form-field name="payment_method" label="Método"
                                              placeholder="pix / dinheiro / cartão"
                                              wire:model.defer="payment_method" />
                            </div>

                            <x-btn type="submit" loading="updateStatus">Atualizar</x-btn>
                        </form>
                    </div>
                </x-card>

                <x-card>
                    <form wire:submit.prevent="sendWhatsAppMessage" class="d-grid gap-2">
                        <x-form-field type="textarea" name="whatsapp_message"
                                      label="Enviar mensagem via WhatsApp"
                                      rows="4" wire:model.defer="whatsapp_message" />

                        <x-btn type="submit" loading="sendWhatsAppMessage">Enviar</x-btn>
                    </form>
                </x-card>
            </div>
        </div>
    </div>
</div>
