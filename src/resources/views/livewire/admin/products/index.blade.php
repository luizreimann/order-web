<div class="vstack gap-3">
    <x-page-header title="Produtos" subtitle="Gerencie o catálogo do tenant.">
        <x-slot:actions>
            <x-btn :href="route('tenant.admin.products.create', ['tenant' => $tenant->slug])">
                <x-slot:icon><i class="fa-solid fa-plus"></i></x-slot:icon>
                Novo produto
            </x-btn>
        </x-slot:actions>
    </x-page-header>

    <x-card>
        <div class="row g-2">
            <div class="col-md-4">
                <x-form-field name="search"
                              placeholder="Buscar por nome ou SKU..."
                              wire:model.live="search" />
            </div>

            <div class="col-md-3">
                <x-form-select name="category" wire:model.live="category">
                    <option value="">Todas as categorias</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                    @endforeach
                </x-form-select>
            </div>

            <div class="col-md-2">
                <x-form-select name="status" wire:model.live="status">
                    <option value="all">Todos</option>
                    <option value="active">Ativos</option>
                    <option value="inactive">Inativos</option>
                </x-form-select>
            </div>

            <div class="col-md-3">
                <x-form-select name="sort" wire:model.live="sort">
                    <option value="newest">Mais recentes</option>
                    <option value="name">Nome</option>
                    <option value="price">Preço</option>
                </x-form-select>
            </div>
        </div>

        @if($category)
            <div class="mt-2">
                <span class="badge bg-primary">
                    <i class="fa-solid fa-filter me-1"></i>
                    Filtrando por categoria
                    <button type="button" class="btn-close btn-close-white ms-2 fs-0-6"
                            wire:click="$set('category', null)"
                            aria-label="Remover filtro"></button>
                </span>
            </div>
        @endif
    </x-card>

    <x-card flush>
        <x-data-table :empty="$products->isEmpty()" :columns="5" empty-message="Nenhum produto encontrado.">
            <x-slot:head>
                <th>Nome</th>
                <th class="text-nowrap">Preço</th>
                <th>Categorias</th>
                <th>Status</th>
                <th class="text-end">Ações</th>
            </x-slot:head>

            @foreach ($products as $product)
                @php($productUrl = route('tenant.admin.products.edit', ['tenant' => $tenant->slug, 'productId' => $product->id]))
                <tr class="admin-row-link">
                    <td>
                        <a class="admin-cell-link" href="{{ $productUrl }}">
                            <span class="fw-semibold">{{ $product->name }}</span>
                            <span class="text-muted small">SKU: {{ $product->sku ?: '—' }}</span>
                        </a>
                    </td>

                    <td class="text-nowrap">
                        <a class="admin-cell-link" href="{{ $productUrl }}">
                            <span>R$ {{ number_format($product->price, 2, ',', '.') }}</span>
                            @if($product->compare_at)
                                <span class="text-muted small text-decoration-line-through">
                                    R$ {{ number_format($product->compare_at, 2, ',', '.') }}
                                </span>
                            @endif
                        </a>
                    </td>

                    <td>
                        <a class="admin-cell-link" href="{{ $productUrl }}">
                            @if($product->categories->isNotEmpty())
                                <span class="d-flex flex-wrap gap-1">
                                    @foreach($product->categories as $cat)
                                        <span class="badge text-bg-secondary">{{ $cat->name }}</span>
                                    @endforeach
                                </span>
                            @else
                                <span class="text-body-secondary small">—</span>
                            @endif
                        </a>
                    </td>

                    <td>
                        <a class="admin-cell-link" href="{{ $productUrl }}">
                            <x-status-badge :active="$product->is_active" />
                        </a>
                    </td>

                    <td class="text-end row-actions">
                        @canany(['update', 'delete'], $product)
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
                                    @can('update', $product)
                                        <li>
                                            <button type="button" class="dropdown-item"
                                                    wire:click="toggleActive('{{ $product->id }}')">
                                                <i class="fa-solid {{ $product->is_active ? 'fa-toggle-off' : 'fa-toggle-on' }} fa-fw me-2" aria-hidden="true"></i>{{ $product->is_active ? 'Desativar' : 'Ativar' }}
                                            </button>
                                        </li>
                                    @endcan

                                    @can('delete', $product)
                                        <li>
                                            <button type="button" class="dropdown-item text-danger"
                                                    wire:click="delete('{{ $product->id }}')"
                                                    wire:confirm="Tem certeza que deseja excluir este produto?">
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
