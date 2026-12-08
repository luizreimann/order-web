<div class="vstack gap-3">
    <x-page-header title="Cupons" subtitle="Códigos de desconto da loja.">
        <x-slot:actions>
            <x-btn :href="route('tenant.admin.coupons.create', ['tenant' => $tenant->slug])">
                <x-slot:icon><i class="fa-solid fa-plus"></i></x-slot:icon>
                Novo cupom
            </x-btn>
        </x-slot:actions>
    </x-page-header>

    <x-card>
        <div class="row g-2">
            <div class="col-md-6">
                <x-form-field name="search"
                              placeholder="Buscar pelo código..."
                              wire:model.live="search" />
            </div>
        </div>
    </x-card>

    <x-card flush>
        <x-data-table :empty="$coupons->isEmpty()" :columns="7"
                      empty-message="Nenhum cupom cadastrado."
                      empty-icon="fa-solid fa-ticket">
            <x-slot:head>
                <th>Código</th>
                <th>Descrição</th>
                <th>Status</th>
                <th>Desconto</th>
                <th>Usos</th>
                <th>Validade</th>
                <th class="text-end">Ações</th>
            </x-slot:head>

            <x-slot:emptyAction>
                <x-btn :href="route('tenant.admin.coupons.create', ['tenant' => $tenant->slug])">
                    <x-slot:icon><i class="fa-solid fa-plus"></i></x-slot:icon>
                    Novo cupom
                </x-btn>
            </x-slot:emptyAction>

            @foreach ($coupons as $coupon)
                @php($couponUrl = route('tenant.admin.coupons.edit', ['tenant' => $tenant->slug, 'couponId' => $coupon->id]))
                <tr class="admin-row-link">
                    <td>
                        <a class="admin-cell-link fw-semibold" href="{{ $couponUrl }}">{{ $coupon->code }}</a>
                    </td>
                    <td><a class="admin-cell-link" href="{{ $couponUrl }}">{{ $coupon->description ?: '—' }}</a></td>
                    <td><a class="admin-cell-link" href="{{ $couponUrl }}"><x-status-badge :status="$coupon->status" /></a></td>
                    <td><a class="admin-cell-link" href="{{ $couponUrl }}">{{ $discounts->get($coupon->id, '—') }}</a></td>
                    <td class="text-nowrap">
                        <a class="admin-cell-link" href="{{ $couponUrl }}">
                            @if ($coupon->usage_limit !== null)
                                {{ $uses->get($coupon->id, 0) }} / {{ $coupon->usage_limit }}
                            @else
                                {{ $uses->get($coupon->id, 0) }}
                            @endif
                        </a>
                    </td>
                    <td class="text-nowrap">
                        <a class="admin-cell-link" href="{{ $couponUrl }}">{{ $coupon->expires_on?->format('d/m/Y') ?? '—' }}</a>
                    </td>
                    <td class="text-end row-actions">
                        @can('delete', $coupon)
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
                                    <li>
                                        <button type="button" class="dropdown-item text-danger"
                                                wire:click="delete('{{ $coupon->id }}')"
                                                wire:confirm="Tem certeza que deseja excluir este cupom?">
                                            <i class="fa-solid fa-trash fa-fw me-2" aria-hidden="true"></i>Excluir
                                        </button>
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
