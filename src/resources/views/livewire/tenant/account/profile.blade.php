<div class="container py-4">
    <div class="row">
        <div class="col-12 col-md-3 mb-4">
            @include('livewire.tenant.account.menu')
        </div>

        <div class="col-12 col-md-9">
            <div class="vstack gap-4">
                <x-page-header title="Meus Dados">
                    <x-slot:breadcrumb>
                        <li class="breadcrumb-item"><a href="{{ route('tenant.account', ['tenant' => $tenant->slug]) }}">Conta</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Meus Dados</li>
                    </x-slot:breadcrumb>
                </x-page-header>

                <x-card>
                    @if (session()->has('status'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            {{ session('status') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
                        </div>
                    @endif

                    <form wire:submit="save" class="vstack gap-3">
                        <div>
                            <x-form-field name="name" label="Nome Completo" wire:model="name" />
                        </div>

                        <div>
                            <x-form-field type="email" name="email" label="E-mail" wire:model="email" />
                        </div>

                        <div>
                            <x-form-field type="tel" name="phone" label="Telefone" wire:model="phone" data-phone-mask />
                        </div>

                        <div>
                            <x-btn type="submit" loading="save">Salvar Alterações</x-btn>
                        </div>
                    </form>
                </x-card>
            </div>
        </div>
    </div>
</div>
