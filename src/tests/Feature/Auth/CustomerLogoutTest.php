<?php

namespace Tests\Feature\Auth;

use App\Enums\Role;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Tenant;
use App\Models\User;
use App\Services\CustomerAuthService;
use App\Services\CustomerLoginCodeService;
use App\Services\ZaptriaClient;
use App\Support\TenantContext;
use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use Illuminate\Auth\SessionGuard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Feature\Tenancy\Support\InteractsWithLivewireEndpoint;
use Tests\TestCase;

/**
 * Sair na conta encerra o cliente desta loja. A outra loja e o admin seguem.
 */
class CustomerLogoutTest extends TestCase
{
    use InteractsWithLivewireEndpoint, RefreshDatabase;

    private Tenant $tenantA;

    private Tenant $tenantB;

    private Customer $customer;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $this->tenantA = Tenant::factory()->create([
            'name' => 'Loja A',
            'slug' => 'tenant-a',
            'is_active' => true,
        ]);
        $this->tenantB = Tenant::factory()->create([
            'name' => 'Loja B',
            'slug' => 'tenant-b',
            'is_active' => true,
        ]);

        $this->token = app(CustomerAuthService::class)->generateSessionToken();
        $this->customer = Customer::factory()->create([
            'tenant_id' => $this->tenantA->id,
            'name' => 'Ana',
            'email' => 'ana@example.com',
            'phone' => '11988887777',
            'session_token' => $this->token,
            'is_active' => true,
        ]);
    }

    public function test_the_account_puts_the_greeting_and_outline_logout_at_the_top_of_the_content(): void
    {
        $order = Order::factory()->create([
            'tenant_id' => $this->tenantA->id,
            'customer_id' => $this->customer->id,
            'subtotal_cents' => 1250,
            'total_cents' => 1250,
            'created_at' => '2026-10-01 08:15:00',
        ]);

        $html = $this->account($this->tenantA, $this->token);
        $xpath = $this->dom($html);

        $column = $this->element($xpath, '//div[contains(concat(" ", normalize-space(@class), " "), " col-md-9 ")]');
        $stack = $this->element($xpath, './div[contains(concat(" ", normalize-space(@class), " "), " vstack ")]', $column);
        $header = $this->firstElement($stack);
        $this->assertInstanceOf(DOMElement::class, $header);

        $heading = $this->element($xpath, './/h1[normalize-space()="Olá, Ana!"]', $header);
        $this->assertFalse($this->insideCard($heading));
        $title = $heading->parentNode;
        $this->assertInstanceOf(DOMElement::class, $title);
        $this->assertSame(
            'Bem-vindo à sua área do cliente.',
            trim($this->element($xpath, './div[contains(@class, "text-muted")]', $title)->textContent)
        );

        $button = $this->withAttribute($xpath, 'wire:click', 'logout', $header);
        $this->assertCount(1, $button);
        $this->assertSame('button', strtolower($button[0]->tagName));
        $this->assertSame('Sair', trim($button[0]->textContent));
        $this->assertContains('btn-outline-secondary', preg_split('/\s+/', $button[0]->getAttribute('class')) ?: []);
        $this->assertFalse($button[0]->hasAttribute('href'));

        $logout = $this->withAttribute($xpath, 'wire:click', 'logout');
        $this->assertCount(1, $logout);
        foreach ($xpath->query('//a') ?: [] as $link) {
            $this->assertNotSame('Sair', trim($link->textContent));
        }
        $this->assertStringNotContainsString('11988887777', (string) $header->textContent);
        $this->assertStringNotContainsString('ana@example.com', (string) $header->textContent);

        $phone = $this->element($xpath, '//*[normalize-space()="Telefone"]');
        $this->assertTrue($this->insideCard($phone));
        $this->assertStringContainsString('11988887777', $html);
        $this->assertStringContainsString('ana@example.com', $html);

        $storeHeader = $this->element($xpath, '//header');
        $this->assertStringNotContainsString('Sair', (string) $storeHeader->textContent);
        $this->assertSame([], $this->withAttribute($xpath, 'wire:click', 'logout', $storeHeader));

        $menu = [];
        foreach ($xpath->query('//div[contains(@class, "list-group")]/a') ?: [] as $link) {
            $menu[] = trim($link->textContent);
        }
        $this->assertSame(['Início', 'Meus Dados', 'Pedidos'], $menu);

        $table = $this->element($xpath, '//table[.//th[normalize-space()="Total"]]');
        $hrefs = [];
        foreach ($xpath->query('.//a', $table) ?: [] as $link) {
            if ($link instanceof DOMElement) {
                $hrefs[] = $link->getAttribute('href');
            }
        }
        $this->assertSame(
            [route('tenant.account.orders.show', ['tenant' => 'tenant-a', 'orderId' => $order->id])],
            array_values(array_unique($hrefs)),
        );
        $this->assertStringContainsString('01/10/2026 08:15', (string) $table->textContent);
        $this->assertStringContainsString('R$ 12,50', (string) $table->textContent);

        $blankToken = app(CustomerAuthService::class)->generateSessionToken();
        Customer::factory()->create([
            'tenant_id' => $this->tenantA->id,
            'name' => '',
            'phone' => '11977776666',
            'session_token' => $blankToken,
            'is_active' => true,
        ]);

        $blank = $this->dom($this->account($this->tenantA, $blankToken));
        $fallback = $this->element($blank, '//h1[normalize-space()="Olá, Cliente!"]');
        $this->assertFalse($this->insideCard($fallback));
    }

    public function test_store_header_profile_and_home_do_not_show_logout(): void
    {
        $conta = [];
        foreach (app('router')->getRoutes()->getRoutes() as $route) {
            $uri = $route->uri();
            if (str_starts_with($uri, '{tenant}/conta')) {
                $conta[] = $uri;
            }
            if (! str_contains($uri, 'admin')) {
                $this->assertStringNotContainsString('logout', $uri);
            }
        }
        $this->assertSame([
            '{tenant}/conta',
            '{tenant}/conta/perfil',
            '{tenant}/conta/pedidos',
            '{tenant}/conta/pedidos/{orderId}',
            '{tenant}/conta/pedidos/{orderId}/fatura',
        ], $conta);

        foreach ([
            $this->get('/tenant-a')->assertOk()->getContent(),
            $this->withCredentials()->withCookie($this->cookieName($this->tenantA), $this->token)->get('/tenant-a')->assertOk()->getContent(),
            $this->get('/tenant-a/conta/perfil')->assertOk()->getContent(),
            $this->get('/tenant-a/conta/pedidos')->assertOk()->getContent(),
        ] as $html) {
            $this->assertStringNotContainsString('Sair', $html);
            $this->assertStringNotContainsString('wire:click="logout"', $html);
        }
    }

    public function test_logout_revokes_only_this_store_and_logging_in_again_lists_the_same_orders(): void
    {
        $order = Order::factory()->create([
            'tenant_id' => $this->tenantA->id,
            'customer_id' => $this->customer->id,
            'subtotal_cents' => 1250,
            'total_cents' => 1250,
            'created_at' => '2026-10-01 08:15:00',
        ]);

        $tokenB = app(CustomerAuthService::class)->generateSessionToken();
        $customerB = Customer::factory()->create([
            'tenant_id' => $this->tenantB->id,
            'name' => 'Bruno',
            'phone' => '21988887777',
            'session_token' => $tokenB,
            'is_active' => true,
        ]);

        User::factory()->create([
            'tenant_id' => $this->tenantA->id,
            'role' => Role::TenantAdmin,
            'email' => 'admin@tenant-a.test',
        ]);
        $this->post('/tenant-a/admin/login', [
            'email' => 'admin@tenant-a.test',
            'password' => 'password',
        ])->assertRedirect('/tenant-a/admin');

        $cookieA = $this->cookieName($this->tenantA);
        $cookieB = $this->cookieName($this->tenantB);
        $html = $this->withCredentials()
            ->withCookie($cookieA, $this->token)
            ->withCookie($cookieB, $tokenB)
            ->get('/tenant-a/conta')
            ->assertOk()
            ->assertSee('R$ 12,50', false)
            ->getContent();
        $snapshot = $this->snapshotFor($html, 'tenant.account');

        app(TenantContext::class)->forget();

        $response = $this->callLivewire($snapshot, 'logout')->assertOk();
        $this->withoutHeader('X-Livewire');

        $this->assertSame(
            route('tenant.home', ['tenant' => 'tenant-a']),
            $response->json('components.0.effects.redirect')
        );
        $response->assertCookieExpired($cookieA);
        foreach ($response->headers->getCookies() as $cookie) {
            $this->assertNotSame($cookieB, $cookie->getName());
        }

        $this->assertNull(Customer::withoutTenantScope()->findOrFail($this->customer->id)->session_token);
        $this->assertSame($tokenB, Customer::withoutTenantScope()->findOrFail($customerB->id)->session_token);
        $this->assertSame($this->customer->id, Order::withoutTenantScope()->findOrFail($order->id)->customer_id);
        $this->assertSame(1250, Order::withoutTenantScope()->findOrFail($order->id)->total_cents);

        $this->withCredentials()->withCookie($cookieA, $this->token)
            ->get('/tenant-a/conta')
            ->assertRedirect('/tenant-a');

        $this->get('/tenant-a/admin')->assertOk();
        $this->assertNotNull(session('login_tenant_admin_'.$this->tenantA->id.'_'.sha1(SessionGuard::class)));

        $this->withCredentials()->withCookie($cookieB, $tokenB)
            ->get('/tenant-b/conta')
            ->assertOk()
            ->assertSee('Olá, Bruno!', false);

        app(TenantContext::class)->forget();
        $this->callLivewire($snapshot, 'logout')->assertForbidden();
        $this->withoutHeader('X-Livewire');
        $this->assertSame($tokenB, Customer::withoutTenantScope()->findOrFail($customerB->id)->session_token);

        $again = $this->loginAgainWithCode();

        $this->assertNotSame($this->token, $again['session_token']);
        $this->assertSame($this->customer->id, $again['customer']->id);
        $this->assertSame($tokenB, Customer::withoutTenantScope()->findOrFail($customerB->id)->session_token);
        $this->assertSame(1, Order::withoutTenantScope()->count());

        $this->withCredentials()->withCookie($cookieA, $again['session_token'])
            ->get('/tenant-a/conta')
            ->assertOk()
            ->assertSee('Olá, Ana!', false)
            ->assertSee('01/10/2026 08:15', false)
            ->assertSee('R$ 12,50', false);

        $this->get('/tenant-a/admin')->assertOk();
    }

    /**
     * @return array{customer: Customer, session_token: string}
     */
    private function loginAgainWithCode(): array
    {
        config([
            'services.zaptria.base_url' => 'https://app.zaptria.com.br/api/v1/partner',
            'services.zaptria.key' => 'zpt_live_test_key',
            'services.zaptria.secret' => 'zpt_whsec_test_signing_secret',
            'services.zaptria.owner_email' => '',
        ]);
        $this->app->forgetInstance(ZaptriaClient::class);
        $this->app->forgetInstance(CustomerLoginCodeService::class);
        Http::fake(['*' => Http::response(['id' => '01jd'], 201)]);

        app(TenantContext::class)->forget();

        $codes = app(CustomerLoginCodeService::class);
        $this->assertTrue($codes->requestCode($this->tenantA, '11988887777'));

        $sent = Http::recorded();
        $this->assertNotEmpty($sent);
        $pair = $sent->last();
        $this->assertIsArray($pair);
        $this->assertInstanceOf(Request::class, $pair[0]);
        $body = json_decode($pair[0]->body(), true);
        $this->assertIsArray($body);
        $this->assertSame(1, preg_match('/(\d{6})$/', (string) ($body['text'] ?? ''), $match));

        $result = $codes->verifyCode($this->tenantA, '11988887777', $match[1]);

        if (! is_array($result)) {
            $this->fail('o código não abriu a sessão');
        }

        return $result;
    }

    private function cookieName(Tenant $tenant): string
    {
        return app(CustomerAuthService::class)->getCookieName($tenant);
    }

    private function account(Tenant $tenant, string $token): string
    {
        return $this->withCredentials()
            ->withCookie($this->cookieName($tenant), $token)
            ->get('/'.$tenant->slug.'/conta')
            ->assertOk()
            ->getContent();
    }

    private function dom(string $html): DOMXPath
    {
        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="UTF-8">'.$html);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return new DOMXPath($document);
    }

    /**
     * `wire:click` não entra no XPath: o `:` vira prefixo de namespace.
     *
     * @return list<DOMElement>
     */
    private function withAttribute(DOMXPath $xpath, string $name, string $value, ?DOMNode $context = null): array
    {
        $nodes = $context === null ? $xpath->query('//*') : $xpath->query('.//*', $context);
        $found = [];

        foreach ($nodes ?: [] as $node) {
            if ($node instanceof DOMElement && $node->getAttribute($name) === $value) {
                $found[] = $node;
            }
        }

        return $found;
    }

    private function element(DOMXPath $xpath, string $query, ?DOMNode $context = null): DOMElement
    {
        $nodes = $context === null ? $xpath->query($query) : $xpath->query($query, $context);
        $node = $nodes === false ? null : $nodes->item(0);

        $this->assertInstanceOf(DOMElement::class, $node, $query);

        return $node;
    }

    private function firstElement(DOMNode $node): ?DOMElement
    {
        foreach ($node->childNodes as $child) {
            if ($child instanceof DOMElement) {
                return $child;
            }
        }

        return null;
    }

    private function insideCard(DOMNode $node): bool
    {
        $current = $node->parentNode;

        while ($current instanceof DOMElement) {
            $classes = preg_split('/\s+/', $current->getAttribute('class')) ?: [];
            if (in_array('card', $classes, true)) {
                return true;
            }

            $current = $current->parentNode;
        }

        return false;
    }
}
