@props(['tenant', 'cartCount' => 0, 'customer' => null])

@php
    $isOpen = \App\Support\TenantHelper::isOpen($tenant);
    $deliveryInfo = \App\Support\TenantHelper::getDeliveryInfo($tenant);
    $logoUrl = $tenant->logo_path ? \Illuminate\Support\Facades\Storage::url($tenant->logo_path) : null;
@endphp

<header class="bg-body shadow-sm sticky-top">
    <div class="container py-3">
        <div class="d-flex flex-nowrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-2 min-w-0">
                <a href="{{ route('tenant.home', ['tenant' => $tenant->slug]) }}" class="text-decoration-none min-w-0">
                    @if($logoUrl)
                        <img src="{{ $logoUrl }}" alt="{{ $tenant->name }}" class="logo-header">
                    @else
                        <h1 class="h4 mb-0 text-body text-truncate">{{ $tenant->name }}</h1>
                    @endif
                </a>
                <span class="flex-shrink-0">
                    <x-status-badge :active="$isOpen" :label="$isOpen ? 'Aberto' : 'Fechado'" />
                </span>
            </div>

            <div class="d-flex gap-2 align-items-center flex-shrink-0">
                <x-btn variant="secondary" outline
                       data-bs-toggle="modal"
                       data-bs-target="#contactModal"
                       title="Horário e Contato">
                    <i class="fa-solid fa-clock"></i>
                    <span class="d-none d-md-inline ms-1">Horário</span>
                </x-btn>

                <x-btn outline class="position-relative"
                       :href="route('tenant.cart', ['tenant' => $tenant->slug])"
                       title="Carrinho">
                    <i class="fa-solid fa-shopping-cart"></i>
                    @if($cartCount > 0)
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                            {{ $cartCount }}
                        </span>
                    @endif
                    <span class="d-none d-md-inline ms-1">Carrinho</span>
                </x-btn>

                @if($customer)
                    <x-btn variant="secondary" outline
                           :href="route('tenant.account', ['tenant' => $tenant->slug])"
                           title="Minha Conta">
                        <i class="fa-solid fa-user"></i>
                        <span class="d-none d-md-inline ms-1">Conta</span>
                    </x-btn>
                @else
                    <x-btn variant="secondary" outline type="button" data-open-login
                           title="Minha Conta">
                        <i class="fa-solid fa-user"></i>
                        <span class="d-none d-md-inline ms-1">Conta</span>
                    </x-btn>
                @endif
            </div>
        </div>
        @php
            // Cada item só entra se existir; o separador fica ENTRE os que existem (nunca no começo).
            $infoParts = [];
            if ($deliveryInfo['estimated_time']) {
                $infoParts[] = '<i class="fa-solid fa-clock me-1"></i> '.e($deliveryInfo['estimated_time']).' min';
            }
            if ($deliveryInfo['fee'] > 0) {
                $infoParts[] = '<i class="fa-solid fa-truck me-1"></i> '.($deliveryInfo['fee_from'] ? 'a partir de ' : '').'R$ '.e(number_format($deliveryInfo['fee'], 2, ',', '.'));
            }
            if ($deliveryInfo['minimum_order'] > 0) {
                $infoParts[] = 'Pedido mín. R$ '.e(number_format($deliveryInfo['minimum_order'], 2, ',', '.'));
            }
        @endphp
        @if($infoParts !== [])
            <div class="text-muted small mt-1">{!! implode('<span class="mx-1">•</span>', $infoParts) !!}</div>
        @endif
    </div>
</header>
