<div class="vstack gap-3">
    <x-page-header title="Categorias" subtitle="Organize seus produtos">
        <x-slot:actions>
            <x-btn :href="route('tenant.admin.categories.create', ['tenant' => $tenant->slug])">
                <x-slot:icon><i class="fa-solid fa-plus"></i></x-slot:icon>
                Nova categoria
            </x-btn>
        </x-slot:actions>
    </x-page-header>

    <x-card>
        <div class="row g-2">
            <div class="col-md-6">
                <x-form-field name="search"
                              placeholder="Buscar por nome ou slug..."
                              wire:model.live="search" />
            </div>

            <div class="col-md-3">
                <x-form-select name="status" wire:model.live="status">
                    <option value="all">Todas</option>
                    <option value="active">Ativas</option>
                    <option value="inactive">Inativas</option>
                </x-form-select>
            </div>

            <div class="col-md-3">
                <x-form-select name="sort" wire:model.live="sort">
                    <option value="order">Ordem</option>
                    <option value="name">Nome</option>
                    <option value="newest">Mais recentes</option>
                </x-form-select>
            </div>
        </div>
    </x-card>

    <x-card flush>
        <x-data-table :empty="$categories->isEmpty()" :columns="5" empty-message="Nenhuma categoria encontrada.">
            <x-slot:head>
                <th>Nome</th>
                <th>Slug</th>
                <th>Produtos</th>
                <th>Status</th>
                <th class="text-end">Ações</th>
            </x-slot:head>

            @foreach ($categories as $cat)
                @php($categoryUrl = route('tenant.admin.categories.edit', ['tenant' => $tenant->slug, 'categoryId' => $cat->id]))
                <tr class="admin-row-link">
                    <td>
                        <a class="admin-cell-link" href="{{ $categoryUrl }}">
                            <span class="fw-semibold">{{ $cat->name }}</span>
                            <span class="text-body-secondary small">Ordem: {{ $cat->sort_order }}</span>
                        </a>
                    </td>

                    <td>
                        <a class="admin-cell-link text-body-secondary" href="{{ $categoryUrl }}">{{ $cat->slug ?: '—' }}</a>
                    </td>

                    <td class="row-keep">
                        <a href="{{ route('tenant.admin.products.index', ['tenant' => $tenant->slug, 'category' => $cat->id]) }}"
                           class="badge bg-primary text-decoration-none fs-0-9">
                            <i class="fa-solid fa-box me-1"></i> {{ $cat->products_count }}
                        </a>
                    </td>

                    <td>
                        <a class="admin-cell-link" href="{{ $categoryUrl }}">
                            <x-status-badge :active="$cat->is_active" :label="$cat->is_active ? 'Ativa' : 'Inativa'" />
                        </a>
                    </td>

                    <td class="text-end row-actions">
                        @canany(['update', 'delete'], $cat)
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
                                    @can('update', $cat)
                                        <li>
                                            <button type="button" class="dropdown-item"
                                                    wire:click="toggleActive('{{ $cat->id }}')">
                                                <i class="fa-solid {{ $cat->is_active ? 'fa-toggle-off' : 'fa-toggle-on' }} fa-fw me-2" aria-hidden="true"></i>{{ $cat->is_active ? 'Desativar' : 'Ativar' }}
                                            </button>
                                        </li>
                                    @endcan

                                    @can('delete', $cat)
                                        <li>
                                            <button type="button" class="dropdown-item text-danger"
                                                    wire:click="delete('{{ $cat->id }}')"
                                                    wire:confirm="Excluir esta categoria?">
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
