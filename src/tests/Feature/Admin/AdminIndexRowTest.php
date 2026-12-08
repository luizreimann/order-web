<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\Showcase;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Components\Support\RendersComponents;
use Tests\Feature\Tenancy\Support\InteractsWithLivewireEndpoint;
use Tests\TestCase;

/**
 * T7 — a linha da lista abre a ficha ou a edição. Ativar, desativar e excluir
 * ficam num menu só. O botão cheio do cabeçalho continua sendo o Novo.
 */
class AdminIndexRowTest extends TestCase
{
    use InteractsWithLivewireEndpoint, RefreshDatabase, RendersComponents;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $this->tenant = Tenant::factory()->create([
            'slug' => 'tenant-a',
            'name' => 'Loja A',
            'is_active' => true,
        ]);

        $this->actingAs(User::factory()->create([
            'tenant_id' => $this->tenant->id,
            'role' => Role::TenantAdmin,
        ]), 'tenant_admin');
    }

    public function test_toggling_a_product_dispatches_a_toast(): void
    {
        $product = Product::factory()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Bolo',
            'is_active' => true,
        ]);

        $html = $this->page('/tenant-a/admin/produtos');
        $response = $this->callLivewire($this->snapshotFor($html, 'admin.products'), 'toggleActive', [$product->id]);

        $response->assertOk();
        $toast = collect($response->json('components.0.effects.dispatches') ?? [])->firstWhere('name', 'admin-toast');
        $this->assertSame('Produto desativado.', $toast['params']['message'] ?? null);
        $this->assertFalse((bool) $product->fresh()->is_active);
    }

    public function test_product_row_opens_edit_and_keeps_activate_and_delete_in_one_menu(): void
    {
        $product = Product::factory()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Bolo',
            'is_active' => true,
        ]);

        $html = $this->page('/tenant-a/admin/produtos');

        $this->assertRowOpens($html, 'Bolo', route('tenant.admin.products.edit', [
            'tenant' => 'tenant-a',
            'productId' => $product->id,
        ]));
        $this->assertFilledCreate($html, 'Produtos', 'Novo produto', '/tenant-a/admin/produtos/novo');
        $this->assertOneMenu($html);
        $this->assertMenuAction($html, "toggleActive('{$product->id}')", 'Desativar');
        $this->assertMenuAction(
            $html,
            "delete('{$product->id}')",
            'Excluir',
            'Tem certeza que deseja excluir este produto?',
        );
    }

    public function test_category_row_opens_edit_and_keeps_the_product_count_link(): void
    {
        $category = Category::factory()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Doces',
            'is_active' => true,
        ]);

        $html = $this->page('/tenant-a/admin/categorias');

        $this->assertRowOpens($html, 'Doces', route('tenant.admin.categories.edit', [
            'tenant' => 'tenant-a',
            'categoryId' => $category->id,
        ]));
        $this->assertSame(
            route('tenant.admin.products.index', ['tenant' => 'tenant-a', 'category' => $category->id]),
            $this->first($html, "//main//tbody//a[contains(@class,'badge')]")->getAttribute('href'),
        );
        $this->assertFilledCreate($html, 'Categorias', 'Nova categoria', '/tenant-a/admin/categorias/nova');
        $this->assertOneMenu($html);
        $this->assertMenuAction($html, "toggleActive('{$category->id}')", 'Desativar');
        $this->assertMenuAction($html, "delete('{$category->id}')", 'Excluir', 'Excluir esta categoria?');
    }

    public function test_customer_row_opens_edit_and_keeps_activate_and_delete_in_one_menu(): void
    {
        $customer = Customer::factory()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Marina',
            'is_active' => true,
        ]);

        $html = $this->page('/tenant-a/admin/clientes');

        $this->assertRowOpens($html, 'Marina', route('tenant.admin.customers.edit', [
            'tenant' => 'tenant-a',
            'customerId' => $customer->id,
        ]));
        $this->assertFilledCreate($html, 'Clientes', 'Novo cliente', '/tenant-a/admin/clientes/novo');
        $this->assertOneMenu($html);
        $this->assertMenuAction($html, "toggleActive('{$customer->id}')", 'Desativar');
        $this->assertMenuAction($html, "delete('{$customer->id}')", 'Excluir', 'Excluir este cliente?');
    }

    public function test_order_row_opens_the_show_page_and_has_no_create_button(): void
    {
        $order = Order::factory()->create([
            'tenant_id' => $this->tenant->id,
            'customer_name' => 'Ana',
            'payment_method' => 'mp_pix',
        ]);

        $html = $this->page('/tenant-a/admin/pedidos');

        $link = $this->first($html, '//main//tbody/tr/td[1]//a');
        $this->assertSame('#'.$order->number, trim($link->textContent));
        $this->assertSame(route('tenant.admin.orders.show', [
            'tenant' => 'tenant-a',
            'orderId' => $order->id,
        ]), $link->getAttribute('href'));
        $this->assertStringNotContainsString('/editar', $link->getAttribute('href'));
        $this->assertSame(0, $this->countNodes($html, "//main//h1[normalize-space()='Pedidos']/parent::div/following-sibling::div"));
        $this->assertSame(0, $this->countNodes($html, "//main//a[normalize-space()='Ver']"));
        $this->assertSame(0, $this->countNodes($html, "//main//*[contains(@class,'btn-outline')]"));
        $this->assertStringContainsString('PIX (Mercado Pago)', $html);
        $this->assertStringNotContainsString('mp_pix', $html);
        $this->assertSame(6, $this->countNodes($html, '//main//tbody/tr/td/a[contains(@class,"admin-cell-link")]'));
        $this->assertOneMenu($html);
        $this->assertMenuAction($html, "setStatus('{$order->id}', 'cancelled')", 'Cancelar pedido', 'Cancelar este pedido?');
        $this->assertMenuAction($html, "setStatus('{$order->id}', 'confirmed')", 'Confirmar pedido');
        $this->assertSame(0, $this->countNodes($html, "//main//button[contains(@*[name()='wire:click'], \"'done'\")]"));
        $invoice = $this->first($html, "//main//a[contains(@class,'dropdown-item')][contains(., 'Baixar fatura')]");
        $this->assertSame(route('tenant.admin.orders.invoice', [
            'tenant' => 'tenant-a',
            'orderId' => $order->id,
        ]), $invoice->getAttribute('href'));
        $this->assertSame(1, $this->countNodes($html, "//main//a[contains(@class,'dropdown-item')][contains(., 'Baixar fatura')]//i[contains(@class,'fa-file-arrow-down')]"));
    }

    public function test_coupon_row_opens_edit_and_keeps_delete_in_one_menu(): void
    {
        $coupon = Coupon::factory()->create([
            'tenant_id' => $this->tenant->id,
            'code' => 'VERAO',
        ]);

        $html = $this->page('/tenant-a/admin/cupons');

        $this->assertRowOpens($html, 'VERAO', route('tenant.admin.coupons.edit', [
            'tenant' => 'tenant-a',
            'couponId' => $coupon->id,
        ]));
        $this->assertFilledCreate($html, 'Cupons', 'Novo cupom', '/tenant-a/admin/cupons/novo');
        $this->assertOneMenu($html);
        $this->assertMenuAction(
            $html,
            "delete('{$coupon->id}')",
            'Excluir',
            'Tem certeza que deseja excluir este cupom?',
        );
        $this->assertSame(0, $this->countNodes($html, "//main//button[contains(@*[name()='wire:click'], 'toggleActive')]"));
    }

    public function test_showcase_name_opens_edit_and_the_drag_handle_stays(): void
    {
        $showcase = Showcase::factory()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Vitrine da casa',
            'is_active' => true,
        ]);

        $html = $this->page('/tenant-a/admin/vitrines');

        $item = "//main//div[@id='showcaseList']/div[@data-id='{$showcase->id}']";
        $link = $this->first($html, "{$item}//a[contains(@class,'stretched-link')][.//*[contains(@class,'fw-semibold')][normalize-space()='Vitrine da casa']]");
        $this->assertSame(route('tenant.admin.showcases.edit', [
            'tenant' => 'tenant-a',
            'showcaseId' => $showcase->id,
        ]), $link->getAttribute('href'));
        $this->assertSame(1, $this->countNodes($html, "{$item}/div[contains(@class,'drag-handle')][contains(@class,'cursor-grab')]"));
        $this->assertSame(0, $this->countNodes($html, "{$item}//a//*[contains(@class,'drag-handle')]"));
        $script = html_entity_decode($html, ENT_QUOTES);
        $this->assertStringContainsString('Sortable.create(el', $script);
        $this->assertStringContainsString('.drag-handle', $script);
        $this->assertFilledCreate($html, 'Vitrines', 'Nova vitrine', '/tenant-a/admin/vitrines/nova');
        $this->assertOneMenu($html);
        $this->assertMenuAction($html, "toggleActive('{$showcase->id}')", 'Desativar');
        $this->assertMenuAction($html, "delete('{$showcase->id}')", 'Excluir', 'Excluir esta vitrine?');
    }

    private function page(string $path): string
    {
        return (string) $this->get($path)->assertOk()->getContent();
    }

    private function assertRowOpens(string $html, string $name, string $href): void
    {
        $link = $this->first($html, "//main//tbody//a[contains(@class,'admin-cell-link')][(.//*[contains(@class,'fw-semibold')][normalize-space()='{$name}']) or normalize-space()='{$name}']");
        $this->assertSame($href, $link->getAttribute('href'));
        $this->assertContains('admin-cell-link', $this->classes($link));
        $this->assertSame(0, $this->countNodes($html, "//main//a[normalize-space()='Editar' or normalize-space()='Ver']"));
        $this->assertSame(0, $this->countNodes($html, "//main//*[contains(@class,'btn-outline')]"));
    }

    private function assertFilledCreate(string $html, string $title, string $label, string $path): void
    {
        $create = $this->first($html, "//main//h1[normalize-space()='{$title}']/parent::div/following-sibling::div//a[contains(@class,'btn-primary')]");
        $this->assertSame($label, trim(preg_replace('/\s+/', ' ', $create->textContent) ?? ''));
        $this->assertNotContains('btn-outline-primary', $this->classes($create));
        $this->assertSame(1, $create->getElementsByTagName('i')->length);
        $this->assertSame($path, parse_url($create->getAttribute('href'), PHP_URL_PATH));
    }

    private function assertOneMenu(string $html): void
    {
        $this->assertSame(1, $this->countNodes($html, '//main//div['.$this->hasClass('dropdown').']'));
        $this->assertSame(1, $this->countNodes($html, '//main//button[@data-bs-toggle="dropdown"][@aria-label="Ações"]'));
        $this->assertSame(0, $this->countNodes($html, '//main//div['.$this->hasClass('btn-group').']'));
    }

    private function assertMenuAction(string $html, string $wireClick, string $label, ?string $confirm = null): void
    {
        $button = $this->first($html, "//main//ul[contains(@class,'dropdown-menu')]//button[@*[name()='wire:click']=\"{$wireClick}\"]");

        $this->assertSame($label, trim($button->textContent));
        $this->assertContains('dropdown-item', $this->classes($button));
        $this->assertSame(1, $this->countNodes($html, "//main//ul[contains(@class,'dropdown-menu')]//button[@*[name()='wire:click']=\"{$wireClick}\"]//i[contains(@class,'fa-solid')]"));
        $this->assertDoesNotMatchRegularExpression('/btn-outline/', $button->getAttribute('class'));
        $this->assertSame(1, $this->countNodes($html, "//main//button[@*[name()='wire:click']=\"{$wireClick}\"]"));

        if ($confirm !== null) {
            $this->assertSame($confirm, $button->getAttribute('wire:confirm'));
        }
    }
}
