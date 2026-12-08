{{--
    Pé da faixa do painel, numa linha: nome de quem entrou, tema e Sair só com ícone.

    <x-admin-account />                     ids: themeToggleBtn / themeToggleIcon
    <x-admin-account mode="offcanvas" />    ids: themeToggleBtnMobile / themeToggleIconMobile

    O JS (resources/js/admin/theme.js) liga o clique em #themeToggleBtn[Mobile] e troca o ícone
    #themeToggleIcon[Mobile] (fa-moon <-> fa-sun). O POST de logout não muda.
--}}
@props(['mode' => 'sidebar'])
@php($suffix = $mode === 'offcanvas' ? 'Mobile' : '')
<div class="admin-account d-flex align-items-center gap-2 flex-nowrap">
    <div class="admin-account-name">{{ $tenantAdmin->name ?? '' }}</div>

    <button type="button"
            class="btn btn-sm admin-chrome-btn d-flex align-items-center justify-content-center size-38 flex-shrink-0"
            data-bs-toggle="tooltip"
            data-bs-placement="top"
            title="Alternar tema claro/escuro"
            id="themeToggleBtn{{ $suffix }}"
            aria-label="Alternar tema">
        <i class="fa-solid fa-moon" id="themeToggleIcon{{ $suffix }}"></i>
    </button>

    <form method="POST" action="{{ route('tenant.admin.logout', ['tenant' => $currentTenant->slug]) }}" class="flex-shrink-0">
        @csrf
        <button type="submit"
                class="btn btn-sm admin-chrome-btn d-flex align-items-center justify-content-center size-38"
                data-bs-toggle="tooltip"
                data-bs-placement="top"
                title="Sair"
                aria-label="Sair">
            <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>
        </button>
    </form>
</div>
