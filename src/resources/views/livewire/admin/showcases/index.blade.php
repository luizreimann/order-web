<div class="vstack gap-3">
    <x-page-header title="Vitrines" subtitle="Organize a exibição dos produtos na home">
        <x-slot:actions>
            @if($canCreate)
                <x-btn :href="route('tenant.admin.showcases.create', ['tenant' => $tenant->slug])">
                    <x-slot:icon><i class="fa-solid fa-plus"></i></x-slot:icon>
                    Nova vitrine
                </x-btn>
            @else
                <x-btn variant="secondary" disabled title="Limite de {{ \App\Models\Showcase::MAX_SHOWCASES_PER_TENANT }} vitrines atingido">
                    <x-slot:icon><i class="fa-solid fa-plus"></i></x-slot:icon>
                    Nova vitrine
                </x-btn>
            @endif
        </x-slot:actions>
    </x-page-header>

    <x-card flush>
        @if($showcases->isEmpty())
            <x-empty-state message="Nenhuma vitrine cadastrada." />
        @else
            <div class="list-group list-group-flush" id="showcaseList">
                @foreach($showcases as $showcase)
                    <div class="list-group-item d-flex flex-wrap align-items-center gap-3 position-relative" data-id="{{ $showcase->id }}">
                        <div class="drag-handle cursor-grab text-body-secondary position-relative z-2">
                            <i class="fa-solid fa-grip-vertical"></i>
                        </div>

                        <a class="flex-grow-1 d-flex flex-wrap align-items-center gap-3 min-w-0 text-body text-decoration-none stretched-link"
                           href="{{ route('tenant.admin.showcases.edit', ['tenant' => $tenant->slug, 'showcaseId' => $showcase->id]) }}">
                            <span class="flex-grow-1 min-w-0">
                                <span class="d-block fw-semibold">{{ $showcase->name }}</span>
                                <span class="d-block text-body-secondary small">
                                    {{ $types[$showcase->type] ?? $showcase->type }}
                                    @if($showcase->type === 'category' && $showcase->category)
                                        — {{ $showcase->category->name }}
                                    @endif
                                    @if($showcase->type !== 'all')
                                        <span class="ms-2">Máx: {{ $showcase->max_items }} itens</span>
                                    @endif
                                </span>
                            </span>
                            <x-status-badge :active="$showcase->is_active" :label="$showcase->is_active ? 'Ativa' : 'Inativa'" />
                        </a>

                        @canany(['update', 'delete'], $showcase)
                            <div class="dropdown position-relative z-2">
                                <button type="button"
                                        class="btn btn-link btn-sm text-body-secondary text-decoration-none px-2"
                                        data-bs-toggle="dropdown"
                                        data-bs-config='{"popperConfig":{"strategy":"fixed"}}'
                                        aria-expanded="false"
                                        aria-label="Ações">
                                    <i class="fa-solid fa-ellipsis-vertical" aria-hidden="true"></i>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    @can('update', $showcase)
                                        <li>
                                            <button type="button" class="dropdown-item"
                                                    wire:click="toggleActive('{{ $showcase->id }}')">
                                                <i class="fa-solid {{ $showcase->is_active ? 'fa-toggle-off' : 'fa-toggle-on' }} fa-fw me-2" aria-hidden="true"></i>{{ $showcase->is_active ? 'Desativar' : 'Ativar' }}
                                            </button>
                                        </li>
                                    @endcan

                                    @can('delete', $showcase)
                                        <li>
                                            <button type="button" class="dropdown-item text-danger"
                                                    wire:click="delete('{{ $showcase->id }}')"
                                                    wire:confirm="Excluir esta vitrine?">
                                                <i class="fa-solid fa-trash fa-fw me-2" aria-hidden="true"></i>Excluir
                                            </button>
                                        </li>
                                    @endcan
                                </ul>
                            </div>
                        @endcanany
                    </div>
                @endforeach
            </div>
        @endif
    </x-card>

    <div class="text-body-secondary small">
        {{ $showcases->count() }} de {{ \App\Models\Showcase::MAX_SHOWCASES_PER_TENANT }} vitrines
    </div>
</div>

@script
<script>
    let sortableInstance = null;

    function initSortable() {
        const el = document.getElementById('showcaseList');
        if (!el) return;

        if (sortableInstance) {
            sortableInstance.destroy();
            sortableInstance = null;
        }

        sortableInstance = Sortable.create(el, {
            handle: '.drag-handle',
            animation: 150,
            onEnd: function() {
                const ids = Array.from(el.children).map(item => item.dataset.id);
                $wire.call('updateOrder', ids);
            }
        });
    }

    // Sortable vem do bundle admin (resources/js/admin.js). Em carga inicial o
    // módulo roda antes de DOMContentLoaded, então aguardamos esse evento.
    if (typeof Sortable === 'undefined') {
        document.addEventListener('DOMContentLoaded', initSortable, { once: true });
    } else {
        initSortable();
    }

    // Re-inicializar após updates do Livewire
    $wire.on('showcasesUpdated', () => {
        setTimeout(initSortable, 50);
    });

    // Também re-inicializar quando o DOM for atualizado
    Livewire.hook('morph.updated', ({ el }) => {
        if (el.id === 'showcaseList' || el.querySelector('#showcaseList')) {
            setTimeout(initSortable, 50);
        }
    });
</script>
@endscript
