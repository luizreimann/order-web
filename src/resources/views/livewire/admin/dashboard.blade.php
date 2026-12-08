@php
    $hours = data_get($tenant->settings, 'business_hours', []);
    $isPaused = (bool) data_get($hours, 'paused', false);
    $showPause = (bool) data_get($hours, 'enabled', false) && (bool) data_get($hours, 'auto_close', true);
    $labelPaused = 'Loja fechada - Clique para abrir';
    $labelOpen = 'Loja aberta - Clique para fechar';
@endphp
<div class="vstack gap-3">
    <x-page-header title="Dashboard">
        <x-slot:actions>
            @if($showPause)
            @can('toggleStoreStatus', $tenant)
                <button type="button"
                        class="btn btn-primary d-inline-flex align-items-center gap-2"
                        data-bs-toggle="tooltip"
                        data-bs-placement="bottom"
                        title="{{ $isPaused ? $labelPaused : $labelOpen }}"
                        data-store-status-toggle
                        data-store-status-url="{{ route('tenant.admin.toggle-store-status', ['tenant' => $tenant->slug], false) }}"
                        data-label-paused="{{ $labelPaused }}"
                        data-label-open="{{ $labelOpen }}"
                        id="storeStatusBtn">
                    <i class="fa-solid fa-{{ $isPaused ? 'lock' : 'lock-open' }}" id="storeStatusIcon"></i>
                    Pausar
                </button>
            @endcan
            @endif
        </x-slot:actions>
    </x-page-header>

    <x-card>
        <div class="fw-semibold">{{ $tenant->name }}</div>
        <div class="text-muted small">/{{ $tenant->slug }}</div>
    </x-card>
</div>
