<!DOCTYPE html>
<html lang="pt-BR" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Admin - {{ $currentTenant->name ?? 'Tenant' }}</title>

    {{-- Único script inline (E4.3): aplica o tema salvo ANTES do primeiro paint. O módulo do Vite é
         deferido (roda depois do render), então aplicar lá causaria flash do tema claro em quem
         usa o escuro. Mesma regra de resources/js/admin/theme.js (localStorage `theme`, senão
         prefers-color-scheme). Todo o resto do JS está em resources/js/admin/. --}}
    <script>
        (function () {
            var t;
            try { t = localStorage.getItem('theme'); } catch (e) {}
            if (t !== 'light' && t !== 'dark') {
                t = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
            }
            document.documentElement.setAttribute('data-bs-theme', t);
            window.addEventListener('admin-toast', function (event) {
                var detail = event.detail || {};
                if (!detail.message) return;
                if (window.__toastReady) window.__toastReady(detail);
                else (window.__toastQueue = window.__toastQueue || []).push(detail);
            });
        })();
    </script>

    @vite(['resources/css/app.css', 'resources/js/admin.js'])
    @include('partials.tenant-theme')
    @livewireStyles
</head>

<body class="bg-body-tertiary text-body">
<div class="admin-shell d-flex min-vh-100">

    {{-- Faixa escura (desktop). A cor mora em admin.css e não segue o tema. --}}
    <aside class="admin-sidebar d-none d-lg-flex flex-column">
        <div class="admin-sidebar-head">
            <x-admin-store-actions />
        </div>

        <div class="admin-sidebar-scroll">
            <div class="admin-sidebar-fade admin-sidebar-fade-top" aria-hidden="true"></div>
            <x-admin-nav />
            <div class="admin-sidebar-fade admin-sidebar-fade-bottom" aria-hidden="true"></div>
        </div>

        <div class="admin-sidebar-foot">
            <x-admin-account />
        </div>
    </aside>

    {{-- Main --}}
    <div class="admin-main-col flex-grow-1 d-flex flex-column">

        {{-- Barra do celular: a mesma faixa escura, e abre o drawer. --}}
        <nav class="navbar admin-sidebar admin-mobile-bar d-lg-none px-3">
            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-sm admin-chrome-btn d-flex align-items-center justify-content-center size-38 flex-shrink-0" type="button"
                        data-bs-toggle="offcanvas" data-bs-target="#adminSidebarOffcanvas"
                        aria-controls="adminSidebarOffcanvas" aria-label="Abrir menu">
                    <i class="fa-solid fa-bars"></i>
                </button>

                <div class="admin-store-name text-truncate">{{ $currentTenant->name }}</div>
            </div>
        </nav>

        {{-- Drawer (mobile): a mesma faixa escura. --}}
        <div class="offcanvas offcanvas-start admin-sidebar d-lg-none" tabindex="-1" id="adminSidebarOffcanvas" aria-label="{{ $currentTenant->name }}">
            <div class="offcanvas-header admin-sidebar-head align-items-center gap-2">
                <x-admin-store-actions />

                <button type="button" class="btn-close flex-shrink-0" data-bs-dismiss="offcanvas" aria-label="Fechar"></button>
            </div>

            <div class="offcanvas-body admin-sidebar-scroll">
                <div class="admin-sidebar-fade admin-sidebar-fade-top" aria-hidden="true"></div>
                <x-admin-nav mode="offcanvas" />
                <div class="admin-sidebar-fade admin-sidebar-fade-bottom" aria-hidden="true"></div>
            </div>

            <div class="admin-sidebar-foot">
                <x-admin-account mode="offcanvas" />
            </div>
        </div>

        {{-- Coluna de leitura só no formulário de configuração. Lista, ficha e pagamento de pedido ficam na largura do miolo. --}}
        <main class="admin-main flex-grow-1">
            @if (request()->routeIs([
                'tenant.admin.store-info',
                'tenant.admin.customization',
                'tenant.admin.address',
                'tenant.admin.business-hours',
                'tenant.admin.seo',
                'tenant.admin.settings',
                'tenant.admin.contact',
                'tenant.admin.whatsapp',
                'tenant.admin.social-links',
                'tenant.admin.delivery',
                'tenant.admin.scheduling',
                'tenant.admin.payment-settings',
            ]))
                <div class="admin-settings-column">{{ $slot }}</div>
            @else
                {{ $slot }}
            @endif
        </main>

    </div>
</div>

@livewireScripts

<x-request-loader />
<x-confirm-modal />
<x-toast-container />

@stack('scripts')
</body>
</html>
