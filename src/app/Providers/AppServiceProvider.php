<?php

namespace App\Providers;

use App\Auth\CustomerSessionGuard;
use App\Auth\TenantAdminGuard;
use App\Gateways\PaymentGatewayManager;
use App\Http\Middleware\EnsureTenantAdminAuthenticated;
use App\Http\Middleware\ResolveTenantFromPath;
use App\Http\Middleware\TenantCustomerAuth;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Showcase;
use App\Models\Tenant;
use App\Policies\CategoryPolicy;
use App\Policies\CouponPolicy;
use App\Policies\CustomerPolicy;
use App\Policies\OrderPolicy;
use App\Policies\PaymentPolicy;
use App\Policies\ProductPolicy;
use App\Policies\ShowcasePolicy;
use App\Policies\TenantPolicy;
use App\Services\CustomerAuthService;
use App\Livewire\Admin\Concerns\FlashesToast;
use App\Support\TenantContext;
use Livewire\ComponentHookRegistry;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // `scoped` (e não `singleton`): uma instância por requisição/job.
        // Em Octane o container de request é reciclado, então o tenant de uma
        // requisição não vaza para a próxima do mesmo worker.
        $this->app->scoped(TenantContext::class);

        // Resolver de gateways de pagamento (D4/E3.5). Singleton: só guarda as fábricas e as
        // instâncias (sem estado de requisição) dos gateways registrados.
        $this->app->singleton(PaymentGatewayManager::class);

        // Antes do boot do Livewire: o registro dos hooks já fechou a lista.
        ComponentHookRegistry::register(FlashesToast::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->usePortugueseValidation();

        // Replica TUDO o que `AuthManager::createSessionDriver()` entrega ao SessionGuard padrão.
        // Sem o cookie jar, `logout()` estoura RuntimeException (HTTP 500 em "Sair"); sem o
        // dispatcher, os eventos Login/Logout não disparam; `refresh` mantém o request em dia.
        Auth::extend('tenant_session', function ($app, string $name, array $config) {
            $guard = new TenantAdminGuard(
                $name,
                Auth::createUserProvider($config['provider'] ?? null),
                $app['session.store'],
                rehashOnLogin: $app['config']->get('hashing.rehash_on_login', true),
                timeboxDuration: $app['config']->get('auth.timebox_duration', 200000),
            );

            $guard->setCookieJar($app['cookie']);
            $guard->setDispatcher($app['events']);
            $guard->setRequest($app->refresh('request', $guard, 'setRequest'));

            if (isset($config['remember'])) {
                $guard->setRememberDuration($config['remember']);
            }

            return $guard;
        });

        Auth::extend('customer_session', fn ($app, string $name, array $config) => new CustomerSessionGuard(
            $name,
            Auth::createUserProvider($config['provider']),
            fn () => $app['request'],
            $app->make(CustomerAuthService::class),
        ));

        /*
         * E1.6 — Policies e Gate.
         *
         * O guard default é `web`, onde NUNCA há usuário: sem o resolvedor
         * abaixo, `Gate::allows()`, `$this->authorize()` e `@can` veriam
         * sempre um convidado. O resolvedor devolve o admin do guard
         * `tenant_admin` (já validado por tenant e papel em `TenantAdminGuard`).
         * Registro explícito (não auto-discovery) para que a lista seja auditável.
         */
        Auth::resolveUsersUsing(fn () => Auth::guard('tenant_admin')->user());

        Gate::policy(Product::class, ProductPolicy::class);
        Gate::policy(Category::class, CategoryPolicy::class);
        Gate::policy(Coupon::class, CouponPolicy::class);
        Gate::policy(Customer::class, CustomerPolicy::class);
        Gate::policy(Order::class, OrderPolicy::class);
        Gate::policy(Showcase::class, ShowcasePolicy::class);
        Gate::policy(Payment::class, PaymentPolicy::class);
        Gate::policy(Tenant::class, TenantPolicy::class);

        /*
         * ACH-01 / ACH-02 — middleware persistente do Livewire.
         *
         * O `POST /livewire/update` é uma rota própria do Livewire (com o grupo
         * `web` apenas). Ele NÃO re-executa o middleware da rota que renderizou
         * o componente: reconstrói a rota original a partir de `memo.path` do
         * snapshot e re-aplica só os middlewares que constem na allowlist de
         * `Livewire\Mechanisms\PersistentMiddleware\PersistentMiddleware`
         * (vendor, linhas 14-23 — que traz apenas middlewares de Laravel/
         * Jetstream/Sanctum).
         *
         * Sem o registro abaixo:
         * - `ResolveTenantFromPath` não roda, o `TenantContext` fica VAZIO e o
         *   global scope `TenantScope` não filtra nada em NENHUMA interação do
         *   Livewire (filtrar, paginar, salvar, deletar, mudar status);
         * - `EnsureTenantAdminAuthenticated` não roda, e ações destrutivas de
         *   admin (`Admin\Products\Index::delete()`, `toggleActive()`,
         *   `Admin\Orders\Show::updateStatus()`, `Admin\Tenant\Settings::save()`)
         *   executam sem revalidar a sessão.
         *
         * Só é re-aplicado o que estava na rota ORIGINAL do componente, então
         * componentes públicos do storefront (Cart, Checkout, Home, ProductShow)
         * recebem apenas `tenant` — nunca `tenant.auth`. A ordem da rota
         * original também é preservada (`gatherRouteMiddleware`), logo
         * `ResolveTenantFromPath` roda antes de `EnsureTenantAdminAuthenticated`,
         * que depende do `TenantContext`.
         *
         * Coberto por tests/Feature/Tenancy/LivewirePersistentMiddlewareTest.php.
         *
         * ------------------------------------------------------------------
         * ORDEM
         * ------------------------------------------------------------------
         * A ordem desta lista é irrelevante: ela é só uma ALLOWLIST. O que
         * define a ordem de execução é a pilha da rota original, obtida em
         * `PersistentMiddleware::getApplicablePersistentMiddleware()`
         * (vendor:136-145) via `app('router')->gatherRouteMiddleware($route)`
         * e depois apenas FILTRADA por esta allowlist — o `array_filter`
         * preserva a ordem. Logo `SubstituteBindings` → `ResolveTenantFromPath`
         * → (`EnsureTenantAdminAuthenticated` | `TenantCustomerAuth`), que é a
         * ordem de que ambos dependem (`$request->route('tenant')` já
         * substituído e tenant já resolvido).
         * Asseverado em LivewirePersistentMiddlewareTest::
         * test_only_middleware_of_the_original_route_is_reapplied() e em
         * TenantCustomerSessionRevocationTest::
         * test_customer_auth_runs_after_tenant_resolution_on_the_account_routes().
         *
         * ------------------------------------------------------------------
         * `TenantCustomerAuth` NÃO fecha o buraco sozinho — duas razões
         * ------------------------------------------------------------------
         * 1. (histórico) ele nunca abortava e só anotava
         *    `authenticated_customer` no request. Desde E1.5 ele BLOQUEIA
         *    (403 no update) e a identidade vem do guard `customer`, que lê o
         *    cookie do request real;
         * 2. o middleware persistente roda sobre uma requisição DUPLICADA
         *    (`PersistentMiddleware::makeFakeRequest()`, vendor:101-129, usa
         *    `request()->duplicate()`), então tudo que ele escreve no request
         *    (`$request->merge()`, `$request->attributes->set()`) morre com a
         *    cópia e NÃO é visível via `request()` dentro do componente.
         *
         * Por isso as ações de cliente revalidam a sessão elas mesmas — ver
         * `App\Livewire\Tenant\Concerns\AuthenticatesTenantCustomer`. O registro
         * abaixo permanece porque mantém o contrato do middleware uniforme
         * entre a requisição de página e a de update (e faz a limpeza de cookie
         * inválido acontecer nos dois).
         */
        Livewire::addPersistentMiddleware([
            ResolveTenantFromPath::class,
            EnsureTenantAdminAuthenticated::class,
            TenantCustomerAuth::class,
        ]);

        $this->registerRateLimiters();
    }

    /**
     * Polling da tela de PIX (`GET /{tenant}/checkout/status`, ~15 req/min por aba aberta).
     * Por SESSÃO (o navegador que criou o pedido): clientes atrás do mesmo NAT não competem
     * entre si; o teto por IP, bem mais folgado, só segura quem ignora a sessão (rotação de
     * cookies).
     */
    private function registerRateLimiters(): void
    {
        RateLimiter::for('checkout-status', function (Request $request) {
            $session = $request->hasSession() ? $request->session()->getId() : '';

            return [
                Limit::perMinute(40)->by('checkout-status:s:'.($session !== '' ? $session : $request->ip())),
                Limit::perMinute(300)->by('checkout-status:ip:'.$request->ip()),
            ];
        });
    }

    /**
     * A interface é em português. `APP_LOCALE` continua `en`; as frases de validação
     * vêm de `lang/pt_BR/validation.php` e valem no locale que estiver ativo.
     */
    private function usePortugueseValidation(): void
    {
        $nested = require lang_path('pt_BR/validation.php');
        $flat = [];

        $walk = function (array $node, string $prefix) use (&$walk, &$flat): void {
            foreach ($node as $key => $value) {
                $path = $prefix.'.'.$key;

                if (is_array($value)) {
                    $walk($value, $path);

                    continue;
                }

                $flat[$path] = $value;
            }
        };

        $walk($nested, 'validation');

        foreach (array_unique([$this->app->getLocale(), 'pt_BR']) as $locale) {
            Lang::addLines($flat, $locale);
        }
    }
}
