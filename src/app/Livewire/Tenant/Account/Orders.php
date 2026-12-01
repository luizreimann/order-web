<?php

namespace App\Livewire\Tenant\Account;

use App\Livewire\Tenant\Concerns\AuthenticatesTenantCustomer;
use App\Models\Customer;
use App\Models\Tenant;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Pedidos')]
class Orders extends Component
{
    use AuthenticatesTenantCustomer;

    public Tenant $tenant;

    public Customer $customer;

    public function mount(Tenant $tenant): void
    {
        $this->tenant = $tenant;

        // A exigência de login é do middleware `tenant.customer.auth`; se
        // chegou aqui sem cliente, é 403 (nunca deixa `$customer` sem valor).
        $this->customer = $this->authenticatedCustomerOrAbort();
    }

    /**
     * O snapshot sobrevive ao logout e vem sem scope. A lista lê o cliente
     * que o guard devolve nesta request, não `$this->customer`.
     */
    public function render()
    {
        $customer = $this->authenticatedCustomerOrAbort();

        $orders = $customer->orders()
            ->orderByDesc('created_at')
            ->orderByDesc('number')
            ->get();

        return view('livewire.tenant.account.orders', [
            'orders' => $orders,
        ]);
    }
}
