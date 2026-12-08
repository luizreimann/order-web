<?php

namespace Tests\Feature\Storefront;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Tenant;
use App\Services\CustomerAuthService;
use App\Support\TenantContext;
use DOMElement;
use DOMNode;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Tenancy\Support\InteractsWithLivewireEndpoint;
use Tests\TestCase;

/**
 * Sair fica uma vez no menu Minha Conta, nas quatro telas da conta.
 * O clique é o mesmo do Início: guard, CustomerAuthService::logout e a home.
 */
class AccountMenuTest extends TestCase
{
    use InteractsWithLivewireEndpoint, RefreshDatabase;

    private Tenant $tenant;

    private Customer $customer;

    private Order $order;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $this->tenant = Tenant::factory()->create([
            'name' => 'Loja A',
            'slug' => 'tenant-a',
            'is_active' => true,
        ]);

        $this->token = app(CustomerAuthService::class)->generateSessionToken();
        $this->customer = Customer::factory()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Ana',
            'email' => 'ana@example.com',
            'phone' => '11988887777',
            'session_token' => $this->token,
            'is_active' => true,
        ]);
        $this->order = Order::factory()->create([
            'tenant_id' => $this->tenant->id,
            'customer_id' => $this->customer->id,
        ]);
    }

    public function test_logout_appears_once_in_the_account_menu_on_the_four_screens(): void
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

        $pages = [
            '/tenant-a/conta',
            '/tenant-a/conta/perfil',
            '/tenant-a/conta/pedidos',
            '/tenant-a/conta/pedidos/'.$this->order->id,
        ];

        foreach ($pages as $uri) {
            $xpath = $this->dom($this->page($uri));
            $menu = $this->element($xpath, '//div[contains(concat(" ", normalize-space(@class), " "), " col-md-3 ")]');
            $content = $this->element($xpath, '//div[contains(concat(" ", normalize-space(@class), " "), " col-md-9 ")]');
            $header = $this->element($xpath, '//header');

            $logout = $this->withAttribute($xpath, 'wire:click', 'logout');
            $this->assertCount(1, $logout, $uri);
            $button = $logout[0];
            $this->assertTrue($menu->contains($button), $uri);
            $this->assertFalse($content->contains($button), $uri);
            $this->assertFalse($header->contains($button), $uri);
            $this->assertSame('button', strtolower($button->tagName), $uri);
            $this->assertSame('Sair', trim($button->textContent), $uri);
            $this->assertFalse($button->hasAttribute('href'), $uri);

            $line = $this->previousElement($button);
            $this->assertInstanceOf(DOMElement::class, $line, $uri);
            $this->assertSame('hr', strtolower($line->tagName), $uri);

            $links = $this->element($xpath, './/div[contains(concat(" ", normalize-space(@class), " "), " list-group ")]', $menu);
            $this->assertFalse($links->contains($button), $uri);
            $this->assertSame(
                DOMNode::DOCUMENT_POSITION_FOLLOWING,
                $links->compareDocumentPosition($line) & DOMNode::DOCUMENT_POSITION_FOLLOWING,
                $uri,
            );

            $labels = [];
            foreach ($xpath->query('.//a', $links) ?: [] as $link) {
                $labels[] = trim($link->textContent);
                $this->assertNotSame('Sair', trim($link->textContent));
            }
            $this->assertSame(['Início', 'Meus Dados', 'Pedidos'], $labels, $uri);
            $this->assertStringNotContainsString('Sair', (string) $header->textContent, $uri);
        }

        $home = $this->withCredentials()
            ->withCookie($this->cookieName(), $this->token)
            ->get('/tenant-a')
            ->assertOk()
            ->getContent();
        $this->assertStringNotContainsString('wire:click="logout"', (string) $home);
    }

    public function test_logout_uses_the_guard_and_returns_home(): void
    {
        $pages = [
            '/tenant-a/conta' => 'tenant.account',
            '/tenant-a/conta/perfil' => 'tenant.account.profile',
            '/tenant-a/conta/pedidos' => 'tenant.account.orders',
            '/tenant-a/conta/pedidos/'.$this->order->id => 'tenant.account.order-show',
        ];

        foreach ($pages as $uri => $component) {
            $token = app(CustomerAuthService::class)->generateSessionToken();
            $this->customer->forceFill(['session_token' => $token])->save();

            $this->withoutHeader('X-Livewire');
            $html = $this->page($uri);
            $snapshot = $this->snapshotFor($html, $component);

            app(TenantContext::class)->forget();

            $response = $this->callLivewire($snapshot, 'logout')->assertOk();
            $this->withoutHeader('X-Livewire');

            $this->assertSame(
                route('tenant.home', ['tenant' => 'tenant-a']),
                $response->json('components.0.effects.redirect'),
                $uri,
            );
            $response->assertCookieExpired($this->cookieName());
            $this->assertNull($this->customer->fresh()->session_token, $uri);
        }
    }

    private function cookieName(): string
    {
        return app(CustomerAuthService::class)->getCookieName($this->tenant);
    }

    private function page(string $uri): string
    {
        $html = $this->withCredentials()
            ->withCookie($this->cookieName(), $this->customer->session_token)
            ->get($uri)
            ->assertOk()
            ->getContent();

        $this->assertIsString($html);

        return $html;
    }

    private function dom(string $html): DOMXPath
    {
        $document = new \DOMDocument;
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
    private function withAttribute(DOMXPath $xpath, string $name, string $value): array
    {
        $found = [];

        foreach ($xpath->query('//*') ?: [] as $node) {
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

    private function previousElement(DOMNode $node): ?DOMElement
    {
        $previous = $node->previousSibling;

        while ($previous !== null && ! $previous instanceof DOMElement) {
            $previous = $previous->previousSibling;
        }

        return $previous instanceof DOMElement ? $previous : null;
    }
}
