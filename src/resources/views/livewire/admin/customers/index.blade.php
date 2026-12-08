<div class="vstack gap-3">
    <x-page-header title="Clientes" subtitle="Cadastre e consulte histórico">
        <x-slot:actions>
            <x-btn :href="route('tenant.admin.customers.create', ['tenant' => $tenant->slug])">
                <x-slot:icon><i class="fa-solid fa-user-plus"></i></x-slot:icon>
                Novo cliente
            </x-btn>
        </x-slot:actions>
    </x-page-header>

    <x-card>
        <div class="row g-2">
            <div class="col-md-6">
                <x-form-field name="search"
                              placeholder="Buscar por nome, telefone ou email..."
                              wire:model.live="search" />
            </div>

            <div class="col-md-3">
                <x-form-select name="status" wire:model.live="status">
                    <option value="active">Ativos</option>
                    <option value="inactive">Inativos</option>
                    <option value="all">Todos</option>
                </x-form-select>
            </div>

            <div class="col-md-3">
                <x-form-select name="sort" wire:model.live="sort">
                    <option value="name">Nome</option>
                    <option value="newest">Mais recentes</option>
                </x-form-select>
            </div>
        </div>
    </x-card>

    <x-card flush>
        <x-data-table :empty="$customers->isEmpty()" :columns="4" empty-message="Nenhum cliente encontrado.">
            <x-slot:head>
                <th>Cliente</th>
                <th>Contato</th>
                <th>Status</th>
                <th class="text-end">Ações</th>
            </x-slot:head>

            @foreach ($customers as $c)
                @php($customerUrl = route('tenant.admin.customers.edit', ['tenant' => $tenant->slug, 'customerId' => $c->id]))
                <tr class="admin-row-link">
                    <td>
                        <a class="admin-cell-link" href="{{ $customerUrl }}">
                            <span class="fw-semibold">{{ $c->name }}</span>
                            <span class="text-body-secondary small">{{ $c->email ?: '—' }}</span>
                        </a>
                    </td>

                    <td>
                        <a class="admin-cell-link text-body-secondary" href="{{ $customerUrl }}">{{ $c->phone ?: '—' }}</a>
                    </td>

                    <td>
                        <a class="admin-cell-link" href="{{ $customerUrl }}">
                            <x-status-badge :active="$c->is_active" />
                        </a>
                    </td>

                    <td class="text-end row-actions">
                        @canany(['update', 'delete'], $c)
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
                                    @can('update', $c)
                                        <li>
                                            <button type="button" class="dropdown-item"
                                                    wire:click="toggleActive('{{ $c->id }}')">
                                                <i class="fa-solid {{ $c->is_active ? 'fa-toggle-off' : 'fa-toggle-on' }} fa-fw me-2" aria-hidden="true"></i>{{ $c->is_active ? 'Desativar' : 'Ativar' }}
                                            </button>
                                        </li>
                                    @endcan

                                    @can('delete', $c)
                                        <li>
                                            <button type="button" class="dropdown-item text-danger"
                                                    wire:click="delete('{{ $c->id }}')"
                                                    wire:confirm="Excluir este cliente?">
                                                <i class="fa-solid fa-trash fa-fw me-2" aria-hidden="true"></i>Excluir
                                            </button>
                                        </li>
                                    @endcan
                                </ul>
                            </div>
                        @endcanany
                    </td>
                </tr>
            @endforeach
        </x-data-table>
    </x-card>
</div>
