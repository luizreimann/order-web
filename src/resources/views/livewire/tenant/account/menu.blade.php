<x-card>
    <div class="vstack gap-2">
        <x-section-title>Minha Conta</x-section-title>
        <div class="list-group list-group-flush">
            <a href="{{ route('tenant.account', ['tenant' => $tenant->slug]) }}" @class(['list-group-item', 'list-group-item-action', 'active' => request()->routeIs('tenant.account')])>
                <i class="fa-solid fa-home me-2"></i>
                Início
            </a>
            <a href="{{ route('tenant.account.profile', ['tenant' => $tenant->slug]) }}" @class(['list-group-item', 'list-group-item-action', 'active' => request()->routeIs('tenant.account.profile')])>
                <i class="fa-solid fa-user me-2"></i>
                Meus Dados
            </a>
            <a href="{{ route('tenant.account.orders', ['tenant' => $tenant->slug]) }}" @class(['list-group-item', 'list-group-item-action', 'active' => request()->routeIs('tenant.account.orders', 'tenant.account.orders.show')])>
                <i class="fa-solid fa-receipt me-2"></i>
                Pedidos
            </a>
        </div>
        <hr class="my-2">
        <button type="button" class="list-group-item list-group-item-action border-0" wire:click="logout">
            Sair
        </button>
    </div>
</x-card>
