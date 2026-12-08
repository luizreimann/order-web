<?php

namespace Tests\Feature\Components;

use App\Models\Tenant;
use App\Support\AdminNavigation;
use App\Support\AdminNavItem;
use App\Support\AdminNavSection;
use App\View\Components\AdminNav;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;
use Tests\Feature\Components\Support\RendersComponents;
use Tests\TestCase;

/**
 * E4.3 — `<x-admin-nav>` (sidebar | offcanvas), `<x-admin-store-actions>` e `<x-admin-account>`.
 */
class AdminNavTest extends TestCase
{
    use RendersComponents;

    /** @var list<string> */
    private array $denied = [];

    protected function setUp(): void
    {
        parent::setUp();

        // um único Gate::before (os registrados se acumulam e o primeiro a responder vence)
        Gate::before(fn ($user = null, string $ability = '') => in_array($ability, $this->denied, true) ? false : true);
    }

    private function tenant(): Tenant
    {
        return (new Tenant)->forceFill(['id' => 1, 'slug' => 'loja-x', 'name' => 'Loja X', 'settings' => []]);
    }

    private function nav(string $mode): string
    {
        view()->share('currentTenant', $this->tenant());

        return $this->render('<x-admin-nav mode="'.$mode.'" />');
    }

    /** @param  list<string>  $denied */
    private function deny(array $denied): void
    {
        $this->denied = $denied;
    }

    /** @return list<string> rótulos dos grupos, na ordem */
    private function groupLabels(string $html): array
    {
        $labels = [];
        foreach ($this->xpath($html)->query('//div['.$this->hasClass('admin-nav-label').']') as $el) {
            $labels[] = trim($el->textContent);
        }

        return $labels;
    }

    /** @return list<string> textos dos links, na ordem */
    private function linkTexts(string $html): array
    {
        $texts = [];
        foreach ($this->xpath($html)->query('//a[contains(@class,"nav-link")]') as $a) {
            $texts[] = trim($a->textContent);
        }

        return $texts;
    }

    public function test_sidebar_renders_open_groups_links_icons_and_dividers(): void
    {
        $this->deny([]);
        $html = $this->nav('sidebar');

        $this->assertSame([
            'Dashboard', 'Pedidos', 'Clientes', 'Produtos', 'Categorias', 'Vitrines', 'Cupons',
            'Informações', 'Aparência', 'Endereço', 'Horários', 'SEO', 'URL/Slug',
            'Contato', 'WhatsApp', 'Redes Sociais', 'Entrega', 'Agendamento', 'Pagamentos',
        ], $this->linkTexts($html));
        $this->assertSame(
            count($this->linkTexts($html)),
            $this->countNodes($html, '//a[contains(@class,"nav-link")]/i[contains(@class,"fa-")]'),
        );
        $this->assertSame(['Operação', 'Catálogo', 'Loja', 'Contato', 'Entrega', 'Pagamentos'], $this->groupLabels($html));

        foreach (['Operacao', 'Catalogo', 'Loja', 'Contato', 'Entrega', 'Pagamentos'] as $key) {
            $this->assertSame(1, $this->countNodes($html, "//div[@id='menu{$key}' and ".$this->hasClass('admin-nav-group').']'));
        }
        $this->assertSame(0, $this->countNodes($html, '//*[contains(@class,"accordion") or contains(@id,"collapse") or @data-bs-toggle]'));
        $this->assertSame(6, $this->countNodes($html, '//div[contains(@class,"admin-nav-divider")]'));
        $this->assertSame(0, $this->countNodes($html, '//nav[contains(@class,"admin-nav")]/*[last()][contains(@class,"admin-nav-divider")]'));
        $this->assertSame(0, $this->countNodes($html, '//*[@data-bs-dismiss]'), 'sidebar não fecha offcanvas');
        $this->assertSame(0, $this->countNodes($html, '//*[contains(@id,"Mobile")]'));
        $this->assertStringNotContainsString('wire:navigate', $html);
    }

    public function test_offcanvas_has_mobile_ids_and_links_navigate_without_data_bs_dismiss(): void
    {
        $this->deny([]);
        $html = $this->nav('offcanvas');

        // O Bootstrap faz preventDefault() em <a data-bs-dismiss>: o menu fechava e a navegação nunca
        // acontecia (bug do menu mobile). Os links só navegam; o offcanvas some porque a página recarrega
        // (o admin não usa wire:navigate). O `data-bs-dismiss` fica apenas no botão de fechar do layout.
        $this->assertSame(19, $this->countNodes($html, '//a[contains(@class,"nav-link") and @href]'));
        $this->assertSame(0, $this->countNodes($html, '//a[@data-bs-dismiss]'));
        $this->assertSame(0, $this->countNodes($html, '//*[@data-bs-dismiss]'));
        $this->assertSame(0, $this->countNodes($html, '//*[@data-bs-toggle or @data-bs-target]'));
        $this->assertStringNotContainsString('wire:navigate', $html);
        $this->assertSame(0, $this->countNodes($html, '//*[contains(@class,"accordion") or contains(@id,"collapse")]'));
        $this->assertSame(['Operação', 'Catálogo', 'Loja', 'Contato', 'Entrega', 'Pagamentos'], $this->groupLabels($html));
        $this->assertSame(6, $this->countNodes($html, '//div[contains(@class,"admin-nav-divider")]'));
        $this->assertSame(0, $this->countNodes($html, '//nav[contains(@class,"admin-nav")]/*[last()][contains(@class,"admin-nav-divider")]'));
        foreach (['Operacao', 'Catalogo', 'Loja', 'Contato', 'Entrega', 'Pagamentos'] as $key) {
            $this->assertSame(1, $this->countNodes($html, "//div[@id='menu{$key}Mobile' and ".$this->hasClass('admin-nav-group').']'));
        }
    }

    public function test_both_modes_render_the_same_items_in_the_same_order(): void
    {
        $this->deny([]);

        $this->assertSame($this->linkTexts($this->nav('sidebar')), $this->linkTexts($this->nav('offcanvas')));
    }

    public function test_ability_protected_items_are_hidden_in_both_modes(): void
    {
        $this->deny(['managePaymentMethods', 'updateSlug', 'manageCatalog']);

        foreach (['sidebar', 'offcanvas'] as $mode) {
            $html = $this->nav($mode);
            $texts = $this->linkTexts($html);
            $suffix = $mode === 'offcanvas' ? 'Mobile' : '';

            $this->assertNotContains('Pagamentos', $texts, $mode);
            $this->assertNotContains('URL/Slug', $texts, $mode);
            $this->assertNotContains('Cupons', $texts, $mode);
            $this->assertContains('SEO', $texts, $mode);
            $this->assertContains('Produtos', $texts, $mode);
            $this->assertCount(16, $texts, $mode);
            $this->assertSame(0, $this->countNodes($html, "//div[@id='menuPagamentos{$suffix}']"), $mode);
            $this->assertSame(1, $this->countNodes($html, "//div[@id='menuCatalogo{$suffix}']"), $mode);
            $this->assertSame(1, $this->countNodes($html, "//div[@id='menuLoja{$suffix}']"), $mode);
            $this->assertSame(5, $this->countNodes($html, '//div[contains(@class,"admin-nav-divider")]'), $mode);
            $this->assertSame(0, $this->countNodes($html, '//nav[contains(@class,"admin-nav")]/*[last()][contains(@class,"admin-nav-divider")]'), $mode);
        }
    }

    public function test_a_new_registered_item_shows_up_in_both_modes_and_the_protected_one_only_when_allowed(): void
    {
        $registered = new AdminNavigation([
            ...AdminNavigation::definition(),
            new AdminNavSection('Mkt', 'Marketing', 'fa-solid fa-bullhorn', [
                new AdminNavItem('Cupons', 'tenant.admin.seo', 'fa-solid fa-ticket'),
                new AdminNavItem('Campanhas', 'tenant.admin.seo', 'fa-solid fa-flag', can: 'manageCampaigns'),
            ]),
        ]);
        $this->app->instance(AdminNavigation::class, $registered);

        $this->deny(['manageCampaigns']);
        foreach (['sidebar', 'offcanvas'] as $mode) {
            $html = $this->nav($mode);
            $this->assertContains('Cupons', $this->linkTexts($html), "{$mode}: item novo");
            $this->assertNotContains('Campanhas', $this->linkTexts($html), "{$mode}: item protegido");
            $this->assertSame(2, $this->countNodes($html, '//i[contains(@class,"fa-ticket")]'), $mode);
            $this->assertStringContainsString('Marketing', $html);
        }

        $this->deny([]);
        foreach (['sidebar', 'offcanvas'] as $mode) {
            $this->assertContains('Campanhas', $this->linkTexts($this->nav($mode)), "{$mode}: com permissão");
        }
    }

    public function test_links_point_at_the_tenant_routes(): void
    {
        $this->deny([]);
        $html = $this->nav('sidebar');

        $hrefs = [];
        foreach ($this->xpath($html)->query('//a[contains(@class,"nav-link")]') as $a) {
            assert($a instanceof \DOMElement);
            $hrefs[] = parse_url($a->getAttribute('href'), PHP_URL_PATH);
        }

        $this->assertSame('/loja-x/admin', $hrefs[0]);
        $this->assertContains('/loja-x/admin/pagamentos', $hrefs);
        $this->assertContains('/loja-x/admin/configuracoes', $hrefs);
    }

    public function test_invalid_mode_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new AdminNav('drawer');
    }

    public function test_markup_has_no_livewire_marker_inside_tags(): void
    {
        $this->deny([]);
        view()->share('currentTenant', $this->tenant());

        foreach (['sidebar', 'offcanvas'] as $mode) {
            $html = $this->renderInsideLivewire('<x-admin-nav mode="'.$mode.'" />');
            $this->assertNoMarkerInsideTags($html);
        }
    }

    public function test_store_actions_show_the_brand_and_the_store_link_without_pause(): void
    {
        view()->share('currentTenant', $this->tenant());
        $this->deny(['toggleStoreStatus']);

        $html = $this->render('<x-admin-store-actions />');

        $this->assertSame('L', trim($this->first($html, '//*[contains(@class,"admin-store-mark")]')->textContent));
        $this->assertSame('Loja X', trim($this->first($html, '//*[contains(@class,"admin-store-name")]')->textContent));
        $link = $this->first($html, '//a[@target="_blank"]');
        $this->assertSame('/loja-x', $link->getAttribute('href'));
        $this->assertSame('Ver loja', trim($link->textContent));
        $this->assertSame(0, $this->countNodes($html, '//*[@data-store-status-toggle or @id="storeStatusBtn" or @id="storeStatusBtnMobile"]'));
    }

    public function test_store_actions_show_the_favicon_when_present(): void
    {
        $tenant = $this->tenant();
        $tenant->forceFill(['settings' => ['theme' => ['favicon_path' => 'tenants/x/f.png']]]);
        view()->share('currentTenant', $tenant);

        $html = $this->render('<x-admin-store-actions />');

        $this->assertStringContainsString('tenants/x/f.png', $this->first($html, '//img[contains(@class,"admin-store-mark")]')->getAttribute('src'));
        $this->assertSame(0, $this->countNodes($html, '//span[contains(@class,"admin-store-mark")]'));
    }

    public function test_account_footer_has_theme_toggle_ids_per_mode_and_logout(): void
    {
        view()->share('currentTenant', $this->tenant());

        $desktop = $this->render('<x-admin-account />');
        $mobile = $this->render('<x-admin-account mode="offcanvas" />');

        $this->assertSame(1, $this->countNodes($desktop, '//button[@id="themeToggleBtn" and @aria-label="Alternar tema"]/i[@id="themeToggleIcon" and contains(@class,"fa-moon")]'));
        $this->assertSame(1, $this->countNodes($mobile, '//button[@id="themeToggleBtnMobile"]/i[@id="themeToggleIconMobile"]'));
        $this->assertSame(1, $this->countNodes($desktop, '//form[@method="POST" and substring(@action, string-length(@action) - 19) = "/loja-x/admin/logout"]//input[@name="_token"]'));
        $this->assertContains('flex-nowrap', $this->classes($this->first($desktop, '//*[contains(@class,"admin-account")]')));
        $logout = $this->first($desktop, '//form//button');
        $this->assertSame('Sair', $logout->getAttribute('aria-label'));
        $this->assertSame('', trim($logout->textContent));
        $this->assertStringContainsString('fa-right-from-bracket', $this->first($desktop, '//form//button//i')->getAttribute('class'));
    }
}
