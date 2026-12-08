<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\Showcase;
use App\Models\Tenant;
use App\Models\User;
use App\Services\CustomerAuthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Components\Support\RendersComponents;
use Tests\TestCase;

/**
 * T9 — no celular, horário, vitrine, ficha do pedido e carrinho cabem na largura.
 * A tabela que já rola por dentro continua rolando por dentro.
 */
class ResponsiveMarkupTest extends TestCase
{
    use RefreshDatabase, RendersComponents;

    private Tenant $tenant;

    private Customer $customer;

    private Order $order;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $this->tenant = Tenant::factory()->create([
            'slug' => 'tenant-a',
            'name' => 'Loja A',
            'is_active' => true,
            'settings' => ['business_hours' => [
                'enabled' => true,
                'auto_close' => true,
                'paused' => false,
            ]],
        ]);

        $this->token = app(CustomerAuthService::class)->generateSessionToken();
        $this->customer = Customer::factory()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Ana',
            'phone' => '11988887777',
            'session_token' => $this->token,
            'is_active' => true,
        ]);

        $this->order = Order::factory()->create([
            'tenant_id' => $this->tenant->id,
            'customer_id' => $this->customer->id,
            'customer_name' => 'Ana',
        ]);

        $this->actingAs(User::factory()->create([
            'tenant_id' => $this->tenant->id,
            'role' => Role::TenantAdmin,
        ]), 'tenant_admin');
    }

    public function test_business_hours_day_stacks_and_pause_stays_by_the_title(): void
    {
        $html = $this->page('/tenant-a/admin/horarios');

        $this->assertSame(0, $this->countNodes($html, '//*['.$this->hasClass('col-2').']'));
        $this->assertSame(7, $this->countNodes($html, '//strong/parent::div['.$this->hasClass('col-12').']['.$this->hasClass('col-md-3').']'));
        $this->assertSame(14, $this->countNodes($html, "//input[@type='time']/ancestor::div[".$this->hasClass('col-12').']['.$this->hasClass('col-md-2').'][1]'));

        $open = $this->first($html, "//input[@id='schedule_monday_open']/ancestor::div[".$this->hasClass('col-12').'][1]');
        $this->assertContains('col-md-2', $this->classes($open));
        $close = $this->first($html, "//input[@id='schedule_monday_close']/ancestor::div[".$this->hasClass('col-12').'][1]');
        $this->assertContains('col-md-2', $this->classes($close));

        $this->assertSame(1, $this->countNodes($html, "//h1[normalize-space()='Horário de Funcionamento']/parent::div/following-sibling::div//button[@*[name()='wire:click']='togglePause']"));
        $this->assertSame(0, $this->countNodes($html, '//*['.$this->hasClass('fixed-bottom').']'));
    }

    public function test_showcase_row_wraps_and_the_drag_handle_stays_outside_the_link(): void
    {
        $showcase = Showcase::factory()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Vitrine da casa',
            'is_active' => true,
        ]);

        $html = $this->page('/tenant-a/admin/vitrines');
        $item = "//div[@id='showcaseList']/div[@data-id='{$showcase->id}']";

        $row = $this->first($html, $item);
        $this->assertContains('d-flex', $this->classes($row));
        $this->assertContains('flex-wrap', $this->classes($row));

        $this->assertSame(1, $this->countNodes($html, "{$item}/div[".$this->hasClass('drag-handle').']['.$this->hasClass('cursor-grab').']'));
        $this->assertSame(0, $this->countNodes($html, "{$item}//a//*[".$this->hasClass('drag-handle').']'));

        $link = $this->first($html, "{$item}/a[".$this->hasClass('stretched-link').']');
        $this->assertContains('flex-wrap', $this->classes($link));
        $this->assertContains('min-w-0', $this->classes($link));
        $this->assertSame(route('tenant.admin.showcases.edit', [
            'tenant' => 'tenant-a',
            'showcaseId' => $showcase->id,
        ]), $link->getAttribute('href'));

        $this->assertSame(1, $this->countNodes($html, "{$item}/div[".$this->hasClass('dropdown')."]//button[@aria-label='Ações']"));
        $this->assertSame(0, $this->countNodes($html, "{$item}//a//button[@aria-label='Ações']"));

        $script = html_entity_decode($html, ENT_QUOTES);
        $this->assertStringContainsString('Sortable.create(el', $script);
        $this->assertStringContainsString('.drag-handle', $script);
    }

    public function test_order_totals_use_the_capped_width_outside_the_scrolling_table(): void
    {
        $css = (string) file_get_contents(resource_path('css/app.css'));
        $this->assertMatchesRegularExpression('/\.min-w-280\s*\{[^}]*min-width:\s*min\(280px,\s*100%\)/', $css);

        $this->assertTotalsFit($this->page('/tenant-a/admin/pedidos/'.$this->order->id));

        $account = $this->withCredentials()
            ->withCookie(app(CustomerAuthService::class)->getCookieName($this->tenant), $this->token)
            ->get('/tenant-a/conta/pedidos/'.$this->order->id)
            ->assertOk()
            ->getContent();

        $this->assertTotalsFit($account);
    }

    public function test_cart_line_wraps_and_keeps_the_thumbnail_and_the_quantity(): void
    {
        $product = Product::factory()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Bolo',
            'meta' => [],
        ]);

        $html = $this->withSession([
            'cart.'.$this->tenant->id => [['product_id' => $product->id, 'qty' => 2]],
        ])->get('/tenant-a/carrinho')->assertOk()->getContent();

        $line = $this->first($html, '//div['.$this->hasClass('fw-semibold')."][normalize-space()='Bolo']/ancestor::div[".$this->hasClass('flex-wrap').']['.$this->hasClass('border-bottom').'][1]');
        $this->assertContains('d-flex', $this->classes($line));
        $this->assertContains('justify-content-between', $this->classes($line));

        $this->assertSame(1, $this->countNodes($html, '//div['.$this->hasClass('border-bottom').']['.$this->hasClass('flex-wrap')."]//*[contains(@class,'size-64')][".$this->hasClass('flex-shrink-0').']'));
        $this->assertSame(1, $this->countNodes($html, '//div['.$this->hasClass('border-bottom').']['.$this->hasClass('flex-wrap')."]//div[@role='group'][@aria-label='Quantidade']"));
        $this->assertSame(1, $this->countNodes($html, '//button[@*[name()=\'wire:click\']="decrement(\''.$product->id.'\')"]'));
        $this->assertSame(1, $this->countNodes($html, '//button[@*[name()=\'wire:click\']="increment(\''.$product->id.'\')"]'));

        $details = $this->first($html, '//div['.$this->hasClass('fw-semibold')."][normalize-space()='Bolo']/parent::div");
        $this->assertContains('min-w-0', $this->classes($details));
        $this->assertContains('flex-wrap', $this->classes($this->first($html, "//div[@role='group'][@aria-label='Quantidade']/parent::div")));
    }

    private function assertTotalsFit(string $html): void
    {
        $items = "//table[.//th[normalize-space()='Produto']]";
        $this->assertSame(1, $this->countNodes($html, $items.'/parent::div['.$this->hasClass('table-responsive').']'));
        $this->assertSame(1, $this->countNodes($html, '//div['.$this->hasClass('min-w-280')."][.//div[normalize-space()='Total']]"));
        $this->assertSame(0, $this->countNodes($html, $items.'/ancestor::div['.$this->hasClass('table-responsive').'][1]//div['.$this->hasClass('min-w-280').']'));
        $this->assertSame(0, $this->countNodes($html, '//*[@style[contains(., "280px")]]'));

        $totals = $this->first($html, '//div['.$this->hasClass('min-w-280')."][.//div[normalize-space()='Total']]");
        $this->assertFalse($totals->hasAttribute('style'));
        $parent = $totals->parentNode;
        $this->assertInstanceOf(\DOMElement::class, $parent);
        $this->assertContains('justify-content-end', $this->classes($parent));
    }

    private function page(string $path): string
    {
        return (string) $this->get($path)->assertOk()->getContent();
    }
}
