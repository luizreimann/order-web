<?php

namespace App\Livewire\Admin\Tenant;

use App\Livewire\Admin\Concerns\AuthorizesOnHydrate;
use App\Models\Tenant;
use App\Rules\ValidCpfCnpj;
use App\Support\CpfCnpj;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.tenant-admin')]
class StoreInfo extends Component
{
    use AuthorizesOnHydrate;

    public Tenant $tenant;

    public string $short_description = '';

    public string $full_description = '';

    public bool $show_about = true;

    public string $document = '';

    public function mount(Tenant $tenant): void
    {
        $this->tenant = $tenant;

        $this->authorizeView();

        $store = data_get($tenant->settings, 'store', []);

        $this->short_description = data_get($store, 'short_description', '');
        $this->full_description = data_get($store, 'full_description', '');
        $this->show_about = data_get($store, 'show_about', true);
        $stored = data_get($store, 'document');
        $this->document = CpfCnpj::format(is_string($stored) ? $stored : null);
    }

    protected function rules(): array
    {
        return [
            'short_description' => ['nullable', 'string', 'max:160'],
            'full_description' => ['nullable', 'string', 'max:2000'],
            'show_about' => ['boolean'],
            'document' => ['nullable', 'string', new ValidCpfCnpj],
        ];
    }

    public function save(): void
    {
        $this->authorize('manageSettings', $this->tenant);

        $this->validate();

        $document = CpfCnpj::canonical($this->document);

        $settings = $this->tenant->settings ?? [];

        data_set($settings, 'store', [
            'short_description' => $this->short_description,
            'full_description' => $this->full_description,
            'show_about' => $this->show_about,
            'document' => $document,
        ]);

        $this->tenant->settings = $settings;
        $this->tenant->save();

        $this->document = CpfCnpj::format($document);

        session()->flash('status', 'Informações da loja salvas com sucesso!');
    }

    protected function authorizeView(): void
    {
        $this->authorize('manageSettings', $this->tenant);
    }

    public function render()
    {
        return view('livewire.admin.tenant.store-info');
    }
}
