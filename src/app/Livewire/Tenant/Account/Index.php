<?php

namespace App\Livewire\Tenant\Account;

use App\Livewire\Tenant\Concerns\AuthenticatesTenantCustomer;
use App\Models\Customer;
use App\Models\Tenant;
use App\Services\CustomerAuthService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Minha conta')]
class Index extends Component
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
     * Encerra só o cliente desta loja. O token vem do guard, não do snapshot.
     * O cookie sai do serviço; a sessão de admin não é invalidada.
     */
    public function logout(CustomerAuthService $auth): void
    {
        $customer = $this->authenticatedCustomerOrAbort();
        $token = $customer->session_token;

        if (! is_string($token) || $token === '') {
            abort(403, 'Sessão de cliente inválida ou expirada.');
        }

        $auth->logout($this->tenant, $token);

        cookie()->queue($auth->deleteCookie($this->tenant));

        $this->redirectRoute('tenant.home', ['tenant' => $this->tenant->slug]);
    }

    /**
     * Não há ação de escrita no render, mas há LEITURA de dados do cliente a partir
     * do model do snapshot — que sobrevive à revogação da sessão. Revalidar no
     * render fecha também o vazamento de leitura num `POST /livewire/update`
     * replayado.
     *
     * No caminho de página o comportamento não muda: quando não há cliente
     * autenticado, `mount()` redireciona e o Livewire pula o render
     * (`SupportRedirects/HandlesRedirects.php:15-17`).
     */
    public function render()
    {
        $customer = $this->authenticatedCustomerOrAbort();

        $recentOrders = $customer->orders()
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        return view('livewire.tenant.account.index', [
            'recentOrders' => $recentOrders,
        ]);
    }
}
