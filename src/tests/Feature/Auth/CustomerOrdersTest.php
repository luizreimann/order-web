<?php

namespace Tests\Feature\Auth;

use App\Enums\OrderStatus;
use App\Livewire\Tenant\Account\OrderShow;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderCoupon;
use App\Models\OrderItem;
use App\Models\Tenant;
use App\Services\CustomerAuthService;
use App\Support\TenantContext;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use ReflectionClass;
use ReflectionMethod;
use ReflectionProperty;
use Tests\Feature\Tenancy\Support\InteractsWithLivewireEndpoint;
use Tests\TestCase;

/**
 * Pedidos na conta lista todos desta pessoa nesta loja. A linha abre a ficha.
 */
class CustomerOrdersTest extends TestCase
{
    use InteractsWithLivewireEndpoint, RefreshDatabase;

    private Tenant $tenant;

    private Tenant $otherTenant;

    private Customer $customer;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $this->tenant = Tenant::factory()->create([
            'slug' => 'tenant-a',
            'is_active' => true,
        ]);
        $this->otherTenant = Tenant::factory()->create([
            'slug' => 'tenant-b',
            'is_active' => true,
        ]);

        $this->token = app(CustomerAuthService::class)->generateSessionToken();
        $this->customer = Customer::factory()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Ana',
            'phone' => '11988887777',
            'session_token' => $this->token,
            'is_active' => true,
        ]);
    }

    public function test_guest_does_not_open_the_orders_list(): void
    {
        $this->get('/tenant-a/conta/pedidos')
            ->assertRedirect('/tenant-a')
            ->assertSessionHas('error');

        $this->withCredentials()->withCookie($this->cookieName($this->otherTenant), $this->token)
            ->get('/tenant-a/conta/pedidos')
            ->assertRedirect('/tenant-a');
    }

    public function test_livewire_update_of_the_orders_list_without_session_is_403(): void
    {
        $html = $this->page('/tenant-a/conta/pedidos');
        $snapshot = $this->snapshotFor($html, 'tenant.account.orders');

        $this->withCookie($this->cookieName($this->tenant), 'expirado');
        app(TenantContext::class)->forget();

        $this->refreshLivewire($snapshot)->assertForbidden();
    }

    public function test_the_list_shows_every_order_of_this_customer_and_the_home_keeps_five(): void
    {
        $this->seedOrders();
        $listUrls = $this->showUrls([9, 10, 5, 4, 3, 2, 1]);
        $homeUrls = $this->showUrls([9, 10, 5, 4, 3]);

        $ordersHtml = $this->page('/tenant-a/conta/pedidos');
        $orders = $this->dom($ordersHtml);
        $table = $this->tableWithHeader($orders, 'Número');

        $this->assertSame(['Número', 'Data', 'Status', 'Total'], $this->headersOf($orders, $table));
        $this->assertSame([
            ['9', '01/06/2026 08:00', 'Pendente', 'R$ 7,00'],
            ['10', '01/05/2026 12:00', 'Pendente', 'R$ 6,00'],
            ['5', '01/05/2026 12:00', 'Pendente', 'R$ 5,00'],
            ['4', '01/04/2026 10:00', 'Cancelado', 'R$ 4,00'],
            ['3', '01/03/2026 10:00', 'Concluído', 'R$ 3,00'],
            ['2', '01/02/2026 10:00', 'Confirmado', 'R$ 2,00'],
            ['1', '01/01/2026 10:00', 'Pendente', 'R$ 1,00'],
        ], $this->rowsOf($orders, $table));
        $this->assertSame($listUrls, $this->rowUrls($orders, $table));
        $this->assertStringNotContainsString('Janela da manhã', $ordersHtml);
        $this->assertStringNotContainsString('02/05/2026', $ordersHtml);
        $this->assertStringNotContainsString('fatura', strtolower($ordersHtml));
        $this->doesNotSeeForeignOrders($ordersHtml);

        $homeHtml = $this->page('/tenant-a/conta');
        $home = $this->dom($homeHtml);
        $recent = $this->tableWithHeader($home, 'Data');

        $this->assertSame(['Data', 'Status', 'Total'], $this->headersOf($home, $recent));
        $rows = $this->rowsOf($home, $recent);
        $this->assertCount(5, $rows);
        $this->assertSame($homeUrls, $this->rowUrls($home, $recent));
        foreach ($rows as $row) {
            $this->assertMatchesRegularExpression('/^\d{2}\/\d{2}\/\d{4} /', $row[0]);
        }
        $this->assertStringContainsString('01/06/2026 08:00', $homeHtml);
        $this->assertStringContainsString('01/03/2026 10:00', $homeHtml);
        $this->assertStringContainsString('02/05/2026 Janela da manhã', $homeHtml);
        $this->assertStringContainsString('Cancelado', $homeHtml);
        $this->assertStringNotContainsString('01/02/2026 10:00', $homeHtml);
        $this->assertStringNotContainsString('01/01/2026 10:00', $homeHtml);
        $this->assertStringNotContainsString('fatura', strtolower($homeHtml));
        $this->doesNotSeeForeignOrders($homeHtml);
    }

    public function test_empty_orders_list_says_there_is_no_order_and_offers_no_invoice(): void
    {
        $html = $this->page('/tenant-a/conta/pedidos');
        $xpath = $this->dom($html);

        $this->assertStringContainsString('Você ainda não fez nenhum pedido.', $html);
        $this->assertStringNotContainsString('fatura', strtolower($html));
        $this->assertSame(0, $xpath->query('//table')->length);
        $this->assertSame(0, $xpath->query('//a[contains(@href, "fatura")]')->length);
        $this->assertStringNotContainsString('Sair', $html);
        $this->assertStringNotContainsString('wire:click="logout"', $html);
    }

    public function test_account_menu_lists_orders_and_logout_stays_on_the_home_only(): void
    {
        $order = Order::factory()->create([
            'tenant_id' => $this->tenant->id,
            'customer_id' => $this->customer->id,
        ]);

        $pages = [
            '/tenant-a/conta' => 'Início',
            '/tenant-a/conta/perfil' => 'Meus Dados',
            '/tenant-a/conta/pedidos' => 'Pedidos',
            '/tenant-a/conta/pedidos/'.$order->id => 'Pedidos',
        ];

        foreach ($pages as $uri => $active) {
            $html = $this->page($uri);
            $xpath = $this->dom($html);

            $this->assertSame(['Início', 'Meus Dados', 'Pedidos'], $this->menuLabels($xpath), $uri);
            $this->assertSame([$active], $this->activeMenu($xpath), $uri);

            $hrefs = [];
            foreach ($xpath->query('//div[contains(@class, "list-group")]/a') ?: [] as $link) {
                if ($link instanceof DOMElement) {
                    $hrefs[] = $link->getAttribute('href');
                }
            }
            $this->assertSame([
                route('tenant.account', ['tenant' => 'tenant-a']),
                route('tenant.account.profile', ['tenant' => 'tenant-a']),
                route('tenant.account.orders', ['tenant' => 'tenant-a']),
            ], $hrefs);

            if ($uri === '/tenant-a/conta') {
                $this->assertStringContainsString('wire:click="logout"', $html);

                continue;
            }

            $this->assertStringNotContainsString('Sair', $html);
            $this->assertStringNotContainsString('wire:click="logout"', $html);
        }
    }

    public function test_guest_does_not_open_an_order(): void
    {
        $order = Order::factory()->create([
            'tenant_id' => $this->tenant->id,
            'customer_id' => $this->customer->id,
        ]);

        $this->get('/tenant-a/conta/pedidos/'.$order->id)
            ->assertRedirect('/tenant-a')
            ->assertSessionHas('error');

        $this->withCredentials()->withCookie($this->cookieName($this->otherTenant), $this->token)
            ->get('/tenant-a/conta/pedidos/'.$order->id)
            ->assertRedirect('/tenant-a');
    }

    public function test_livewire_update_of_the_order_page_without_session_is_403(): void
    {
        $order = Order::factory()->create([
            'tenant_id' => $this->tenant->id,
            'customer_id' => $this->customer->id,
        ]);

        $html = $this->page('/tenant-a/conta/pedidos/'.$order->id);
        $snapshot = $this->snapshotFor($html, 'tenant.account.order-show');

        $this->withCookie($this->cookieName($this->tenant), 'expirado');
        app(TenantContext::class)->forget();

        $this->refreshLivewire($snapshot)->assertForbidden();
    }

    public function test_the_order_page_shows_the_stored_order_and_does_not_write(): void
    {
        $order = Order::factory()->create([
            'tenant_id' => $this->tenant->id,
            'customer_id' => $this->customer->id,
            'number' => 42,
            'status' => OrderStatus::CANCELLED,
            'payment_method' => 'cash_on_delivery',
            'customer_name' => 'Nome Gravado',
            'customer_phone' => '21933334444',
            'fulfillment_type' => 'delivery',
            'scheduled_on' => '2026-05-02',
            'scheduled_for' => '2026-05-02 02:30:00',
            'notes' => 'Sem açúcar',
            'subtotal_cents' => 25900,
            'discount_cents' => 1000,
            'delivery_fee_cents' => 0,
            'total_cents' => 24900,
            'address_line1' => 'Rua das Flores, 10',
            'address_line2' => 'Apto 2',
            'address_city' => 'Curitiba',
            'address_state' => 'PR',
            'address_postal_code' => '80000-000',
            'created_at' => '2026-05-02 02:30:00',
            'meta' => [
                'scheduling' => ['option' => ['label' => 'Janela da manhã']],
                'fulfillment' => ['region_name' => 'Centro'],
            ],
        ]);

        OrderItem::query()->create([
            'tenant_id' => $this->tenant->id,
            'order_id' => $order->id,
            'name' => 'Bolo',
            'quantity' => 2,
            'unit_price_cents' => 10000,
            'total_cents' => 20000,
            'notes' => 'Cobertura branca',
        ]);
        OrderItem::query()->create([
            'tenant_id' => $this->tenant->id,
            'order_id' => $order->id,
            'name' => 'Brigadeiro',
            'quantity' => 10,
            'unit_price_cents' => 590,
            'total_cents' => 5900,
            'notes' => null,
        ]);
        OrderCoupon::query()->create([
            'tenant_id' => $this->tenant->id,
            'order_id' => $order->id,
            'code' => 'SEMFRETE',
            'discount_cents' => 0,
            'free_shipping' => true,
            'position' => 0,
        ]);
        OrderCoupon::query()->create([
            'tenant_id' => $this->tenant->id,
            'order_id' => $order->id,
            'code' => 'NATAL',
            'discount_cents' => 400,
            'position' => 2,
        ]);
        OrderCoupon::query()->create([
            'tenant_id' => $this->tenant->id,
            'order_id' => $order->id,
            'code' => 'BEMVINDO',
            'discount_cents' => 600,
            'position' => 1,
        ]);

        $this->customer->update([
            'name' => 'Cadastro Novo',
            'phone' => '11911112222',
        ]);

        $before = $order->fresh()->only([
            'status',
            'payment_status',
            'payment_method',
            'subtotal_cents',
            'discount_cents',
            'delivery_fee_cents',
            'total_cents',
            'notes',
            'customer_name',
            'customer_phone',
        ]);

        $html = $this->page('/tenant-a/conta/pedidos/'.$order->id);
        $xpath = $this->dom($html);
        $content = $this->contentColumn($xpath);
        $text = trim(preg_replace('/\s+/', ' ', $content->textContent) ?? '');

        $this->assertSame($before, $order->fresh()->only(array_keys($before)));
        $this->assertStringContainsString('Pedido #42', $text);
        $this->assertStringContainsString('Criado em 02/05/2026 02:30', $text);
        $this->assertStringContainsString('Cancelado', $text);
        $this->assertStringContainsString('Bolo', $text);
        $this->assertStringContainsString('Cobertura branca', $text);
        $this->assertStringContainsString('Brigadeiro', $text);
        $this->assertStringContainsString('R$ 200,00', $text);
        $this->assertStringContainsString('R$ 59,00', $text);
        $this->assertStringContainsString('Subtotal', $text);
        $this->assertStringContainsString('R$ 259,00', $text);
        $this->assertStringContainsString('Desconto (BEMVINDO, NATAL)', $text);
        $this->assertStringContainsString('R$ 10,00', $text);
        $this->assertStringNotContainsString('SEMFRETE', $text);
        $this->assertStringContainsString('Entrega via Centro', $text);
        $this->assertStringContainsString('R$ 0,00', $text);
        $this->assertStringContainsString('R$ 249,00', $text);
        $this->assertStringContainsString('Nome Gravado', $text);
        $this->assertStringContainsString('21933334444', $text);
        $this->assertStringNotContainsString('Cadastro Novo', $text);
        $this->assertStringNotContainsString('11911112222', $text);
        $this->assertStringContainsString('Rua das Flores, 10', $text);
        $this->assertStringContainsString('Apto 2', $text);
        $this->assertStringContainsString('Curitiba - PR', $text);
        $this->assertStringContainsString('80000-000', $text);
        $this->assertStringContainsString('Data de entrega', $text);
        $this->assertStringContainsString('02/05/2026 Janela da manhã', $text);
        $this->assertStringContainsString('Dinheiro (na entrega)', $text);
        $this->assertStringContainsString('Observações', $text);
        $this->assertStringContainsString('Sem açúcar', $text);
        $this->assertStringNotContainsString('Não pago', $text);
        $this->assertStringNotContainsString('Reembolsado', $text);
        $this->assertSame(['Pedidos'], $this->activeMenu($xpath));
        $this->assertStringNotContainsString('Sair', $html);
        $this->assertStringNotContainsString('wire:click="logout"', $html);
        $invoiceLinks = [];
        foreach ($xpath->query('//a[normalize-space()="Baixar fatura"]') ?: [] as $link) {
            if ($link instanceof DOMElement) {
                $invoiceLinks[] = $link->getAttribute('href');
            }
        }
        $this->assertSame([
            route('tenant.account.orders.invoice', [
                'tenant' => 'tenant-a',
                'orderId' => $order->id,
            ]),
        ], $invoiceLinks);
        $this->assertStringNotContainsString('/pedidos/'.$order->number.'/fatura', $html);
        $this->assertStringNotContainsString('Atualizar', $text);
        $this->assertDoesNotWrite($content);

        $reflection = new ReflectionClass(OrderShow::class);
        $properties = [];
        foreach ($reflection->getProperties(ReflectionProperty::IS_PUBLIC) as $property) {
            if ($property->getDeclaringClass()->getName() === OrderShow::class) {
                $properties[] = $property->getName();
            }
        }
        $methods = [];
        foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            if ($method->getDeclaringClass()->getName() === OrderShow::class) {
                $methods[] = $method->getName();
            }
        }
        $this->assertEqualsCanonicalizing(['tenant', 'customer', 'orderId'], $properties);
        $this->assertEqualsCanonicalizing(['mount', 'render'], $methods);
    }

    public function test_pickup_fee_discount_and_payment_follow_the_invoice_rules(): void
    {
        $pickup = Order::factory()->create([
            'tenant_id' => $this->tenant->id,
            'customer_id' => $this->customer->id,
            'number' => 43,
            'customer_name' => 'Cliente Retira',
            'customer_phone' => '1133334444',
            'payment_method' => null,
            'fulfillment_type' => 'pickup',
            'notes' => null,
            'subtotal_cents' => 500,
            'discount_cents' => 0,
            'delivery_fee_cents' => 0,
            'total_cents' => 500,
            'address_line1' => 'Rua Que Não Entra',
            'address_line2' => 'Bloco oculto',
            'address_city' => 'Santos',
            'address_state' => 'SP',
            'address_postal_code' => '99999-000',
        ]);
        OrderCoupon::query()->create([
            'tenant_id' => $this->tenant->id,
            'order_id' => $pickup->id,
            'code' => 'NAOMOSTRA',
            'discount_cents' => 500,
            'position' => 0,
        ]);

        $freePickupHtml = $this->page('/tenant-a/conta/pedidos/'.$pickup->id);
        $freePickup = trim(preg_replace('/\s+/', ' ', $this->contentColumn($this->dom($freePickupHtml))->textContent) ?? '');
        $this->assertStringContainsString('Retirada', $freePickup);
        $this->assertStringNotContainsString('R$ 0,00', $freePickup);
        $this->assertStringNotContainsString('Rua Que Não Entra', $freePickup);
        $this->assertStringNotContainsString('Bloco oculto', $freePickup);
        $this->assertStringNotContainsString('Santos', $freePickup);
        $this->assertStringNotContainsString('99999-000', $freePickup);
        $this->assertStringNotContainsString('Desconto', $freePickup);
        $this->assertStringNotContainsString('NAOMOSTRA', $freePickup);
        $this->assertStringNotContainsString('Método de pagamento', $freePickup);
        $this->assertStringNotContainsString('Data de entrega', $freePickup);
        $this->assertStringNotContainsString('Data de retirada', $freePickup);
        $this->assertStringNotContainsString('Observações', $freePickup);
        $this->assertStringNotContainsString('Entrega', $freePickup);

        $charged = Order::factory()->create([
            'tenant_id' => $this->tenant->id,
            'customer_id' => $this->customer->id,
            'number' => 44,
            'customer_name' => 'Cliente Taxa',
            'customer_phone' => '1144445555',
            'payment_method' => 'vale refeição',
            'fulfillment_type' => 'pickup',
            'subtotal_cents' => 1000,
            'discount_cents' => 0,
            'delivery_fee_cents' => 2200,
            'total_cents' => 3200,
        ]);

        $chargedHtml = trim(preg_replace('/\s+/', ' ', $this->contentColumn($this->dom($this->page('/tenant-a/conta/pedidos/'.$charged->id)))->textContent) ?? '');
        $this->assertStringContainsString('Retirada', $chargedHtml);
        $this->assertStringContainsString('R$ 22,00', $chargedHtml);
        $this->assertStringContainsString('vale refeição', $chargedHtml);
        $this->assertStringNotContainsString('via', $chargedHtml);
    }

    public function test_scheduled_day_uses_the_store_timezone_and_keeps_scheduled_on(): void
    {
        $this->tenant->update([
            'settings' => ['business_hours' => ['timezone' => 'America/Sao_Paulo']],
        ]);

        $kept = Order::factory()->create([
            'tenant_id' => $this->tenant->id,
            'customer_id' => $this->customer->id,
            'number' => 45,
            'fulfillment_type' => 'delivery',
            'scheduled_on' => '2026-05-02',
            'scheduled_for' => '2026-05-02 02:30:00',
            'delivery_fee_cents' => 0,
            'created_at' => '2026-06-01 08:00:00',
            'meta' => ['scheduling' => ['option' => ['label' => 'Janela da manhã']]],
        ]);

        $keptHtml = $this->page('/tenant-a/conta/pedidos/'.$kept->id);
        $this->assertStringContainsString('Data de entrega', $keptHtml);
        $this->assertStringContainsString('02/05/2026 Janela da manhã', $keptHtml);
        $this->assertStringContainsString('01/06/2026 08:00', $keptHtml);
        $this->assertStringNotContainsString('01/05/2026', $keptHtml);

        $shifted = Order::factory()->create([
            'tenant_id' => $this->tenant->id,
            'customer_id' => $this->customer->id,
            'number' => 46,
            'fulfillment_type' => 'pickup',
            'scheduled_on' => null,
            'scheduled_for' => '2026-05-02 02:30:00',
            'created_at' => '2026-06-01 08:00:00',
            'meta' => ['scheduling' => ['option' => ['label' => 'Noite']]],
        ]);

        $shiftedHtml = $this->page('/tenant-a/conta/pedidos/'.$shifted->id);
        $this->assertStringContainsString('Data de retirada', $shiftedHtml);
        $this->assertStringContainsString('01/05/2026 Noite', $shiftedHtml);

        $this->tenant->update([
            'settings' => ['business_hours' => ['timezone' => 'Pacific/Honolulu']],
        ]);

        $honolulu = Order::factory()->create([
            'tenant_id' => $this->tenant->id,
            'customer_id' => $this->customer->id,
            'number' => 47,
            'fulfillment_type' => 'pickup',
            'scheduled_on' => null,
            'scheduled_for' => '2026-05-02 03:30:00',
            'created_at' => '2026-06-01 08:00:00',
        ]);

        $honoluluHtml = $this->page('/tenant-a/conta/pedidos/'.$honolulu->id);
        $this->assertStringContainsString('01/05/2026', $honoluluHtml);
        $this->assertStringNotContainsString('02/05/2026', $honoluluHtml);
    }

    public function test_foreign_missing_and_anonymous_orders_are_not_found(): void
    {
        $mine = Order::factory()->create([
            'tenant_id' => $this->tenant->id,
            'customer_id' => $this->customer->id,
            'number' => 48,
            'customer_name' => 'Nome Gravado',
        ]);

        $other = Customer::factory()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Bruno',
            'phone' => '11977776666',
            'is_active' => true,
        ]);
        $theirs = Order::factory()->create([
            'tenant_id' => $this->tenant->id,
            'customer_id' => $other->id,
            'number' => 49,
            'customer_name' => 'Bruno Oculto',
        ]);
        $anonymous = Order::factory()->create([
            'tenant_id' => $this->tenant->id,
            'customer_id' => null,
            'number' => 50,
            'customer_name' => 'Sem Cliente',
        ]);
        $cross = Order::factory()->create([
            'tenant_id' => $this->otherTenant->id,
            'customer_id' => $this->customer->id,
            'number' => 51,
            'customer_name' => 'Mesma Pessoa Outra Loja',
        ]);

        $tokenB = app(CustomerAuthService::class)->generateSessionToken();
        $customerB = Customer::factory()->create([
            'tenant_id' => $this->otherTenant->id,
            'name' => 'Carla',
            'phone' => '21988887777',
            'session_token' => $tokenB,
            'is_active' => true,
        ]);
        $elsewhere = Order::factory()->create([
            'tenant_id' => $this->otherTenant->id,
            'customer_id' => $customerB->id,
            'number' => 52,
            'customer_name' => 'Outra Loja',
        ]);

        $html = $this->getOrder((string) $mine->id)->assertOk()->getContent();
        $this->assertStringContainsString('Nome Gravado', $html);
        $this->assertStringNotContainsString('Bruno Oculto', $html);
        $this->assertStringNotContainsString('Sem Cliente', $html);
        $this->assertStringNotContainsString('Mesma Pessoa Outra Loja', $html);
        $this->assertStringNotContainsString('Outra Loja', $html);

        $this->getOrder((string) $theirs->id)->assertNotFound();
        $this->getOrder((string) $anonymous->id)->assertNotFound();
        $this->getOrder((string) $cross->id)->assertNotFound();
        $this->getOrder((string) $elsewhere->id)->assertNotFound();
        $this->getOrder((string) Str::uuid())->assertNotFound();
        $this->getOrder((string) $mine->number)->assertNotFound();
        $this->getOrder('nao-e-uuid')->assertNotFound();

        $this->withCredentials()->withCookie($this->cookieName($this->otherTenant), $tokenB)
            ->get('/tenant-b/conta/pedidos/'.$mine->id)
            ->assertNotFound();
    }

    private function seedOrders(): void
    {
        $rows = [
            ['number' => 1, 'total_cents' => 100, 'created_at' => '2026-01-01 10:00:00', 'status' => OrderStatus::PENDING],
            ['number' => 2, 'total_cents' => 200, 'created_at' => '2026-02-01 10:00:00', 'status' => OrderStatus::CONFIRMED],
            ['number' => 3, 'total_cents' => 300, 'created_at' => '2026-03-01 10:00:00', 'status' => OrderStatus::DONE],
            ['number' => 4, 'total_cents' => 400, 'created_at' => '2026-04-01 10:00:00', 'status' => OrderStatus::CANCELLED],
            ['number' => 5, 'total_cents' => 500, 'created_at' => '2026-05-01 12:00:00', 'status' => OrderStatus::PENDING, 'scheduled_on' => '2026-05-02', 'meta' => ['scheduling' => ['option' => ['label' => 'Janela da manhã']]]],
            ['number' => 10, 'total_cents' => 600, 'created_at' => '2026-05-01 12:00:00', 'status' => OrderStatus::PENDING],
            ['number' => 9, 'total_cents' => 700, 'created_at' => '2026-06-01 08:00:00', 'status' => OrderStatus::PENDING],
        ];

        foreach ($rows as $row) {
            Order::factory()->create(array_merge($row, [
                'tenant_id' => $this->tenant->id,
                'customer_id' => $this->customer->id,
            ]));
        }

        $other = Customer::factory()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Bruno',
            'phone' => '11977776666',
            'is_active' => true,
        ]);
        Order::factory()->create([
            'tenant_id' => $this->tenant->id,
            'customer_id' => $other->id,
            'number' => 99,
            'customer_name' => 'Bruno Oculto',
            'total_cents' => 9900,
            'created_at' => '2026-08-01 09:00:00',
        ]);

        Order::factory()->create([
            'tenant_id' => $this->tenant->id,
            'customer_id' => null,
            'number' => 98,
            'customer_name' => 'Sem Cliente',
            'total_cents' => 9800,
            'created_at' => '2026-08-02 11:00:00',
        ]);

        $elsewhere = Customer::factory()->create([
            'tenant_id' => $this->otherTenant->id,
            'name' => 'Carla',
            'phone' => '21988887777',
            'is_active' => true,
        ]);
        Order::factory()->create([
            'tenant_id' => $this->otherTenant->id,
            'customer_id' => $elsewhere->id,
            'number' => 77,
            'customer_name' => 'Outra Loja',
            'total_cents' => 7700,
            'created_at' => '2026-07-01 10:00:00',
        ]);
        Order::factory()->create([
            'tenant_id' => $this->otherTenant->id,
            'customer_id' => $this->customer->id,
            'number' => 76,
            'customer_name' => 'Mesma Pessoa Outra Loja',
            'total_cents' => 7600,
            'created_at' => '2026-07-02 10:00:00',
        ]);
    }

    private function doesNotSeeForeignOrders(string $html): void
    {
        foreach ([
            'Bruno Oculto',
            'Sem Cliente',
            'Outra Loja',
            'Mesma Pessoa Outra Loja',
            '01/08/2026',
            '01/07/2026',
            '02/07/2026',
            'R$ 99,00',
            'R$ 98,00',
            'R$ 77,00',
            'R$ 76,00',
        ] as $marker) {
            $this->assertStringNotContainsString($marker, $html);
        }
    }

    private function cookieName(Tenant $tenant): string
    {
        return app(CustomerAuthService::class)->getCookieName($tenant);
    }

    private function page(string $uri): string
    {
        return $this->withCredentials()
            ->withCookie($this->cookieName($this->tenant), $this->token)
            ->get($uri)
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

    private function tableWithHeader(DOMXPath $xpath, string $header): DOMElement
    {
        $nodes = $xpath->query('//table[.//th[normalize-space()="'.$header.'"]]');
        $node = $nodes === false ? null : $nodes->item(0);
        $this->assertInstanceOf(DOMElement::class, $node);

        return $node;
    }

    /**
     * @return list<string>
     */
    private function headersOf(DOMXPath $xpath, DOMElement $table): array
    {
        $headers = [];

        foreach ($xpath->query('.//thead//th', $table) ?: [] as $th) {
            $headers[] = trim($th->textContent);
        }

        return $headers;
    }

    /**
     * @return list<list<string>>
     */
    private function rowsOf(DOMXPath $xpath, DOMElement $table): array
    {
        $rows = [];

        foreach ($xpath->query('.//tbody/tr', $table) ?: [] as $tr) {
            if (! $tr instanceof DOMElement) {
                continue;
            }

            $cells = [];
            foreach ($xpath->query('./td', $tr) ?: [] as $td) {
                $cells[] = trim(preg_replace('/\s+/', ' ', $td->textContent) ?? '');
            }
            $rows[] = $cells;
        }

        return $rows;
    }

    /**
     * @return list<string>
     */
    private function menuLabels(DOMXPath $xpath): array
    {
        $menu = [];

        foreach ($xpath->query('//div[contains(@class, "list-group")]/a') ?: [] as $link) {
            $menu[] = trim($link->textContent);
        }

        return $menu;
    }

    /**
     * @return list<string>
     */
    private function activeMenu(DOMXPath $xpath): array
    {
        $menu = [];

        foreach ($xpath->query('//div[contains(@class, "list-group")]/a[contains(concat(" ", normalize-space(@class), " "), " active ")]') ?: [] as $link) {
            $menu[] = trim($link->textContent);
        }

        return $menu;
    }

    /**
     * @param  list<int>  $numbers
     * @return list<string>
     */
    private function showUrls(array $numbers): array
    {
        $urls = [];

        foreach ($numbers as $number) {
            $id = Order::query()
                ->where('tenant_id', $this->tenant->id)
                ->where('number', $number)
                ->firstOrFail()
                ->id;

            $urls[] = route('tenant.account.orders.show', [
                'tenant' => 'tenant-a',
                'orderId' => $id,
            ]);
        }

        return $urls;
    }

    /**
     * @return list<string>
     */
    private function rowUrls(DOMXPath $xpath, DOMElement $table): array
    {
        $urls = [];

        foreach ($xpath->query('.//tbody/tr', $table) ?: [] as $tr) {
            if (! $tr instanceof DOMElement) {
                continue;
            }

            $hrefs = [];
            foreach ($xpath->query('.//a', $tr) ?: [] as $link) {
                if ($link instanceof DOMElement) {
                    $hrefs[] = $link->getAttribute('href');
                }
            }

            $unique = array_values(array_unique($hrefs));
            $this->assertCount(1, $unique);
            $urls[] = $unique[0];
        }

        return $urls;
    }

    private function contentColumn(DOMXPath $xpath): DOMElement
    {
        $nodes = $xpath->query('//div[contains(concat(" ", normalize-space(@class), " "), " col-md-9 ")]');
        $node = $nodes === false ? null : $nodes->item(0);
        $this->assertInstanceOf(DOMElement::class, $node);

        return $node;
    }

    private function getOrder(string $orderId): \Illuminate\Testing\TestResponse
    {
        return $this->withCredentials()
            ->withCookie($this->cookieName($this->tenant), $this->token)
            ->get('/tenant-a/conta/pedidos/'.$orderId);
    }

    private function assertDoesNotWrite(DOMElement $content): void
    {
        $html = $content->ownerDocument?->saveHTML($content);

        $this->assertIsString($html);
        $this->assertStringNotContainsString('<form', strtolower($html));
        $this->assertStringNotContainsString('wire:click', $html);
        $this->assertStringNotContainsString('wire:model', $html);
    }
}
