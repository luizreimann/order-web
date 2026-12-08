{{--
    Menu do painel admin. Renderiza AdminNavigation; NÃO liste itens aqui:
    para adicionar/alterar um item edite App\Support\AdminNavigation::definition().

    <x-admin-nav />                    sidebar (desktop)
    <x-admin-nav mode="offcanvas" />   offcanvas (mobile): ids com sufixo "Mobile"; links SEM data-bs-dismiss
                                       (o Bootstrap faz preventDefault() nele e o link não navegaria)

    Grupos abertos, sem acordeão. Uma linha entre um grupo e o próximo; o último não tem linha.
    Sem @if/@foreach dentro de tags (marcadores do Livewire quebram atributos): o que varia
    por modo chega pronto de App\View\Components\AdminNav ($idSuffix).
    Sem wire:navigate.
--}}
<nav class="nav flex-column gap-1 admin-nav">
    @foreach ($entries as $entry)
        @if ($entry instanceof \App\Support\AdminNavSection)
            <div class="admin-nav-group" id="menu{{ $entry->key }}{{ $idSuffix }}">
                <div class="admin-nav-label">{{ $entry->label }}</div>
                <div class="nav flex-column gap-1">
                    @foreach ($entry->items as $item)
                        <a class="nav-link {{ $item->isActive(request()) ? 'active' : '' }}"
                           href="{{ $item->url($tenant) }}">
                            <i class="{{ $item->icon }} me-2"></i> {{ $item->label }}
                        </a>
                    @endforeach
                </div>
            </div>
        @else
            <a class="nav-link {{ $entry->isActive(request()) ? 'active' : '' }}"
               href="{{ $entry->url($tenant) }}">
                <i class="{{ $entry->icon }} me-2"></i> {{ $entry->label }}
            </a>
        @endif
        @if (! $loop->last)
            <div class="admin-nav-divider"></div>
        @endif
    @endforeach
</nav>
