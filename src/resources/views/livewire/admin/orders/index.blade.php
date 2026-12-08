<div class="vstack gap-3">
    <x-page-header title="Pedidos" subtitle="Acompanhe e gerencie os pedidos" />

    <x-card>
        <div class="row g-2">
            <div class="col-md-4">
                <x-form-field name="search"
                              placeholder="Buscar por #, nome ou telefone..."
                              wire:model.live="search" />
            </div>

            <div class="col-md-3">
                <x-form-select name="status" wire:model.live="status">
                    <option value="all">Todos os status</option>
                    @foreach(\App\Enums\OrderStatus::cases() as $case)
                        <option value="{{ $case->value }}">{{ $case->label() }}</option>
                    @endforeach
                </x-form-select>
            </div>

            <div class="col-md-3">
                <x-form-select name="payment" wire:model.live="payment">
                    <option value="all">Todos os pagamentos</option>
                    @foreach(\App\Enums\PaymentStatus::cases() as $case)
                        <option value="{{ $case->value }}">{{ $case->label() }}</option>
                    @endforeach
                </x-form-select>
            </div>

            <div class="col-md-2">
                <x-form-select name="sort" wire:model.live="sort">
                    <option value="newest">Mais recentes</option>
                    <option value="oldest">Mais antigos</option>
                    <option value="total_desc">Maior valor</option>
                </x-form-select>
            </div>
        </div>
    </x-card>

    <x-card flush>
        <x-data-table :empty="$orders->isEmpty()" :columns="7" empty-message="Nenhum pedido encontrado.">
            <x-slot:head>
                <th>#</th>
                <th>Cliente</th>
                <th>Agendamento</th>
                <th>Status</th>
                <th>Pagamento</th>
                <th class="text-end">Total</th>
                <th class="text-end">Ações</th>
            </x-slot:head>

            @foreach($orders as $o)
                @php($orderUrl = route('tenant.admin.orders.show', ['tenant' => $tenant->slug, 'orderId' => $o->id]))
                @php($methodLabel = \App\Enums\PaymentMethod::tryFrom((string) ($o->payment_method ?? ''))?->label() ?? ($o->payment_method ?: '—'))
                <tr class="admin-row-link">
                    <td>
                        <a class="admin-cell-link fw-semibold" href="{{ $orderUrl }}">#{{ $o->number }}</a>
                    </td>

                    <td>
                        <a class="admin-cell-link" href="{{ $orderUrl }}">
                            <span class="fw-semibold">{{ $o->customer_name }}</span>
                            <span class="text-body-secondary small">{{ $o->customer_phone ?: '—' }}</span>
                        </a>
                    </td>

                    <td>
                        <a class="admin-cell-link text-body-secondary" href="{{ $orderUrl }}">
                            @if(is_string(data_get($o->meta, 'scheduling.option.label')) && $o->scheduled_on)
                                <span>{{ $o->scheduled_on->format('d/m/Y') }}</span>
                                <span class="small">{{ data_get($o->meta, 'scheduling.option.label') }}</span>
                            @elseif($o->scheduled_for)
                                <span>{{ $o->scheduled_for->format('d/m/Y H:i') }}</span>
                            @else
                                <span>—</span>
                            @endif
                            <span class="small">{{ $o->fulfillment_type?->label() ?? 'Retirada' }}</span>
                        </a>
                    </td>

                    <td>
                        <a class="admin-cell-link" href="{{ $orderUrl }}">
                            <x-status-badge :status="$o->status" />
                        </a>
                    </td>

                    <td>
                        <a class="admin-cell-link" href="{{ $orderUrl }}">
                            <x-status-badge :status="$o->payment_status" />
                            <span class="text-body-secondary small">{{ $methodLabel }}</span>
                        </a>
                    </td>

                    <td class="text-end">
                        <a class="admin-cell-link fw-semibold" href="{{ $orderUrl }}">
                            R$ {{ number_format($o->total_cents / 100, 2, ',', '.') }}
                        </a>
                    </td>

                    <td class="text-end row-actions">
                        @can('update', $o)
                            <div class="dropdown">
                                <button type="button"
                                        class="btn btn-link btn-sm text-body-secondary text-decoration-none px-2"
                                        data-bs-toggle="dropdown"
                                        data-bs-config='{"popperConfig":{"strategy":"fixed"}}'
                                        aria-expanded="false"
                                        aria-label="Ações">
                                    <i class="fa-solid fa-ellipsis-vertical" aria-hidden="true"></i>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    @if($o->status === \App\Enums\OrderStatus::PENDING || $o->status === \App\Enums\OrderStatus::CONFIRMED)
                                        <li>
                                            <button type="button" class="dropdown-item text-danger"
                                                    wire:click="setStatus('{{ $o->id }}', '{{ \App\Enums\OrderStatus::CANCELLED->value }}')"
                                                    wire:confirm="Cancelar este pedido?">
                                                <i class="fa-solid fa-ban fa-fw me-2" aria-hidden="true"></i>Cancelar pedido
                                            </button>
                                        </li>
                                    @endif
                                    @if($o->status === \App\Enums\OrderStatus::PENDING)
                                        <li>
                                            <button type="button" class="dropdown-item"
                                                    wire:click="setStatus('{{ $o->id }}', '{{ \App\Enums\OrderStatus::CONFIRMED->value }}')">
                                                <i class="fa-solid fa-check fa-fw me-2" aria-hidden="true"></i>Confirmar pedido
                                            </button>
                                        </li>
                                    @endif
                                    @if($o->status === \App\Enums\OrderStatus::CONFIRMED)
                                        <li>
                                            <button type="button" class="dropdown-item"
                                                    wire:click="setStatus('{{ $o->id }}', '{{ \App\Enums\OrderStatus::DONE->value }}')">
                                                <i class="fa-solid fa-circle-check fa-fw me-2" aria-hidden="true"></i>Concluir pedido
                                            </button>
                                        </li>
                                    @endif
                                    <li>
                                        <a class="dropdown-item"
                                           href="{{ route('tenant.admin.orders.invoice', ['tenant' => $tenant->slug, 'orderId' => $o->id]) }}">
                                            <i class="fa-solid fa-file-arrow-down fa-fw me-2" aria-hidden="true"></i>Baixar fatura
                                        </a>
                                    </li>
                                </ul>
                            </div>
                        @endcan
                    </td>
                </tr>
            @endforeach
        </x-data-table>
    </x-card>
</div>
