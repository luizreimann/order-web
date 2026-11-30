<div class="vstack gap-3">
    <x-page-header title="Cupons" subtitle="Códigos de desconto da loja.">
        <x-slot:actions>
            <x-btn :href="route('tenant.admin.coupons.create', ['tenant' => $tenant->slug])">
                Novo cupom
            </x-btn>
        </x-slot:actions>
    </x-page-header>

    @if (session('status'))
        <div class="alert alert-success mb-0">{{ session('status') }}</div>
    @endif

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
                    Novo cupom
                </x-btn>
            </x-slot:emptyAction>

            @foreach ($coupons as $coupon)
                <tr>
                    <td class="fw-semibold">{{ $coupon->code }}</td>
                    <td>{{ $coupon->description ?: '—' }}</td>
                    <td><x-status-badge :status="$coupon->status" /></td>
                    <td>{{ $discounts->get($coupon->id, '—') }}</td>
                    <td class="text-nowrap">
                        @if ($coupon->usage_limit !== null)
                            {{ $uses->get($coupon->id, 0) }} / {{ $coupon->usage_limit }}
                        @else
                            {{ $uses->get($coupon->id, 0) }}
                        @endif
                    </td>
                    <td class="text-nowrap">
                        {{ $coupon->expires_on?->format('d/m/Y') ?? '—' }}
                    </td>
                    <td class="text-end">
                        <div class="btn-group">
                            <x-btn outline size="sm"
                                   :href="route('tenant.admin.coupons.edit', ['tenant' => $tenant->slug, 'couponId' => $coupon->id])">
                                Editar
                            </x-btn>

                            @can('delete', $coupon)
                            <x-btn variant="danger" outline size="sm"
                                   wire:click="delete('{{ $coupon->id }}')"
                                   wire:confirm="Tem certeza que deseja excluir este cupom?">
                                Excluir
                            </x-btn>
                            @endcan
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-data-table>
    </x-card>
</div>
