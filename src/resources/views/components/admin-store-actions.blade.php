{{--
    Topo da faixa do painel: favicon (ou a inicial do nome), nome em branco e «Ver loja».
    Não desenha Pausar. O mesmo markup vale na sidebar e no offcanvas.

    O link abre /{slug} em outra aba e não passa pelo gate.
--}}
@php
    $faviconPath = data_get($currentTenant->settings, 'theme.favicon_path');
    $faviconUrl = $faviconPath ? \Illuminate\Support\Facades\Storage::url($faviconPath) : null;
    $initial = mb_strtoupper(mb_substr((string) $currentTenant->name, 0, 1));
@endphp
<div class="admin-store-brand d-flex align-items-center gap-2">
    @if ($faviconUrl)
        <img src="{{ $faviconUrl }}" alt="" class="admin-store-mark">
    @else
        <span class="admin-store-mark" aria-hidden="true">{{ $initial }}</span>
    @endif

    <div class="admin-store-copy">
        <div class="admin-store-name text-truncate">{{ $currentTenant->name }}</div>
        <a href="/{{ $currentTenant->slug }}" target="_blank" class="admin-store-link">Ver loja</a>
    </div>
</div>
