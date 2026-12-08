<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\Feature\Components\Support\RendersComponents;
use Tests\TestCase;

/**
 * E4.3 — `layouts/tenant-admin` renderizado por um endpoint real (autenticado), com e sem
 * permissão. O "golden" abaixo foi capturado do layout ANTES da refatoração (HTML da sidebar do
 * dashboard): se alguém mudar ordem, rótulo, rota, ícone ou id, este teste falha.
 */
class AdminLayoutTest extends TestCase
{
    use RefreshDatabase, RendersComponents;

    /** [rótulo, caminho, ícone] — ordem do menu do painel */
    private const GOLDEN_LINKS = [
        ['Dashboard', '/tenant-a/admin', 'fa-solid fa-gauge'],
        ['Pedidos', '/tenant-a/admin/pedidos', 'fa-solid fa-receipt'],
        ['Clientes', '/tenant-a/admin/clientes', 'fa-solid fa-users'],
        ['Produtos', '/tenant-a/admin/produtos', 'fa-solid fa-box'],
        ['Categorias', '/tenant-a/admin/categorias', 'fa-solid fa-tags'],
        ['Vitrines', '/tenant-a/admin/vitrines', 'fa-solid fa-window-restore'],
        ['Cupons', '/tenant-a/admin/cupons', 'fa-solid fa-ticket'],
        ['Informações', '/tenant-a/admin/informacoes', 'fa-solid fa-circle-info'],
        ['Aparência', '/tenant-a/admin/personalizacao', 'fa-solid fa-palette'],
        ['Endereço', '/tenant-a/admin/endereco', 'fa-solid fa-location-dot'],
        ['Horários', '/tenant-a/admin/horarios', 'fa-solid fa-clock'],
        ['SEO', '/tenant-a/admin/seo', 'fa-solid fa-magnifying-glass'],
        ['URL/Slug', '/tenant-a/admin/configuracoes', 'fa-solid fa-link'],
        ['Contato', '/tenant-a/admin/contato', 'fa-solid fa-phone'],
        ['WhatsApp', '/tenant-a/admin/whatsapp', 'fa-brands fa-whatsapp'],
        ['Redes Sociais', '/tenant-a/admin/redes-sociais', 'fa-solid fa-share-nodes'],
        ['Entrega', '/tenant-a/admin/entrega', 'fa-solid fa-truck'],
        ['Agendamento', '/tenant-a/admin/agendamento', 'fa-solid fa-calendar-days'],
        ['Pagamentos', '/tenant-a/admin/pagamentos', 'fa-solid fa-credit-card'],
    ];

    /** Ids e seletores que resources/js/admin/*.js procura no markup. */
    private const JS_CONTRACT_IDS = [
        'themeToggleBtn', 'themeToggleIcon', 'themeToggleBtnMobile', 'themeToggleIconMobile',
        'storeStatusBtn', 'storeStatusIcon',
        'adminSidebarOffcanvas', 'liveToast', 'toastMessage',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Tenant::factory()->create([
            'slug' => 'tenant-a',
            'name' => 'Loja A',
            'settings' => ['business_hours' => ['enabled' => true, 'auto_close' => true, 'paused' => false]],
        ]);
    }

    private function loginAdmin(): void
    {
        $this->actingAs(User::factory()->create([
            'tenant_id' => Tenant::query()->where('slug', 'tenant-a')->value('id'),
            'role' => Role::TenantAdmin,
            'name' => 'Admin Fulano',
        ]), 'tenant_admin');
    }

    private function page(string $path = '/tenant-a/admin'): string
    {
        return (string) $this->get($path)->assertOk()->getContent();
    }

    /** @return list<array{string, string, string}> */
    private function links(string $html, string $container): array
    {
        $links = [];
        foreach ($this->xpath($html)->query("{$container}//a[contains(@class,'nav-link')]") as $a) {
            assert($a instanceof \DOMElement);
            $icon = $a->getElementsByTagName('i')->item(0);
            assert($icon instanceof \DOMElement);
            $links[] = [
                trim($a->textContent),
                (string) parse_url($a->getAttribute('href'), PHP_URL_PATH),
                trim(str_replace('me-2', '', $icon->getAttribute('class'))),
            ];
        }

        return $links;
    }

    public function test_authenticated_layout_renders_both_menus_identical_to_the_original(): void
    {
        $this->loginAdmin();
        $html = $this->page();

        $this->assertSame(self::GOLDEN_LINKS, $this->links($html, '//aside'));
        $this->assertSame(self::GOLDEN_LINKS, $this->links($html, '//div[@id="adminSidebarOffcanvas"]'));
        $this->assertSame(1, $this->countNodes($html, '//aside[contains(@class,"admin-sidebar")]'));
        // Os links do offcanvas NÃO podem ter `data-bs-dismiss` (o Bootstrap faz preventDefault() e o link
        // não navegava no celular). Era `16` aqui. O único dismiss do offcanvas é o botão "Fechar".
        $this->assertSame(0, $this->countNodes($html, '//div[@id="adminSidebarOffcanvas"]//a[@data-bs-dismiss]'));
        $this->assertSame(1, $this->countNodes($html, '//div[@id="adminSidebarOffcanvas"]//*[@data-bs-dismiss]'));
        $this->assertSame(1, $this->countNodes($html, '//div[@id="adminSidebarOffcanvas"]//button[@data-bs-dismiss="offcanvas"][@aria-label="Fechar"]'));
        $this->assertSame(0, $this->countNodes($html, '//aside//*[@data-bs-dismiss]'));
    }

    public function test_layout_keeps_header_footer_and_shared_data(): void
    {
        $this->loginAdmin();
        $html = $this->page();

        $this->assertStringContainsString('<title>Admin - Loja A</title>', $html);
        $this->assertSame('Admin Fulano', trim($this->first($html, '//aside//*[contains(@class,"admin-account-name")]')->textContent));
        $this->assertSame('Loja A', trim($this->first($html, '//aside//*[contains(@class,"admin-store-name")]')->textContent));
        $this->assertSame('L', trim($this->first($html, '//aside//*[contains(@class,"admin-store-mark")]')->textContent));
        $storeLink = $this->first($html, '//aside//a[@target="_blank"]');
        $this->assertSame('/tenant-a', $storeLink->getAttribute('href'));
        $this->assertSame('Ver loja', trim($storeLink->textContent));
        $this->assertContains('flex-nowrap', $this->classes($this->first($html, '//aside//*[contains(@class,"admin-account")]')));
        $logout = $this->first($html, '//aside//form[contains(@action,"/logout")]//button');
        $this->assertSame('Sair', $logout->getAttribute('aria-label'));
        $this->assertSame('', trim($logout->textContent));
        $this->assertStringContainsString('fa-right-from-bracket', $this->first($html, '//aside//form//button//i')->getAttribute('class'));
        $this->assertStringNotContainsString('Olá, Admin Fulano!', $html);
        $this->assertSame(2, $this->countNodes($html, '//form[contains(@action,"/tenant-a/admin/logout")]'));
        $this->assertSame(1, $this->countNodes($html, '//nav[contains(@class,"navbar")]//button[@data-bs-target="#adminSidebarOffcanvas"][@aria-controls="adminSidebarOffcanvas"]'));
        $this->assertSame(2, $this->countNodes($html, '//main | //div[@id="liveToast"]'), 'main + container de toast');
        $main = $this->first($html, '//main');
        $this->assertNotContains('container', $this->classes($main));
        $this->assertMatchesRegularExpression('/<body class="bg-body-tertiary text-body">/', $html);
        $this->assertDoesNotMatchRegularExpression('/<body class="bg-body[\s"]/', $html);
        $this->assertSame(['card'], $this->classes($this->first($html, '//main//*['.$this->hasClass('card').']')));
    }

    public function test_every_id_and_selector_used_by_the_js_is_in_the_markup(): void
    {
        $this->loginAdmin();
        $html = $this->page();

        foreach (self::JS_CONTRACT_IDS as $id) {
            $this->assertSame(1, $this->countNodes($html, "//*[@id='{$id}']"), "#{$id} deve existir exatamente uma vez");
        }
        // o clique do toggle de status é delegado em [data-store-status-toggle] e usa data-store-status-url
        $this->assertSame(1, $this->countNodes($html, '//button[@data-store-status-toggle][@data-store-status-url][@data-label-paused][@data-label-open]'));
        $this->assertSame('/tenant-a/admin/toggle-store-status', $this->first($html, '//button[@id="storeStatusBtn"]')->getAttribute('data-store-status-url'));
        $this->assertSame(0, $this->countNodes($html, '//*[@id="storeStatusBtnMobile" or @id="storeStatusIconMobile"]'));
        $this->assertSame(5, $this->countNodes($html, '//*[@data-bs-toggle="tooltip"]'));
        $this->assertSame(1, $this->countNodes($html, '//meta[@name="csrf-token"]'));
        $this->assertSame(1, $this->countNodes($html, '//*[contains(@class,"toast-container")]'));
        $this->assertSame(1, $this->countNodes($html, '//*[@id="requestLoader"]'));
        $this->assertSame(1, $this->countNodes($html, '//*[@id="confirmModal"]'));
        $this->assertSame(1, $this->countNodes($html, '//*[contains(@class,"admin-shell")]'));
    }

    public function test_js_modules_still_reference_the_ids_and_selectors_the_markup_provides(): void
    {
        $js = '';
        foreach (glob(dirname(__DIR__, 3).'/resources/js/admin/*.js') as $file) {
            $js .= file_get_contents($file);
        }

        foreach (array_diff(self::JS_CONTRACT_IDS, ['adminSidebarOffcanvas', 'liveToast', 'toastMessage']) as $id) {
            $this->assertStringContainsString("'{$id}'", $js, "o JS não procura mais #{$id}: atualize o contrato");
        }
        foreach (['[data-store-status-toggle]', 'storeStatusUrl', 'labelPaused', 'labelOpen', '[data-bs-toggle="tooltip"]', 'livewire:navigated', '.toast-container', '.admin-shell', 'data-bs-theme', "'theme'", 'prefers-color-scheme'] as $needle) {
            $this->assertStringContainsString($needle, $js, $needle);
        }

        $status = file_get_contents(dirname(__DIR__, 3).'/resources/js/admin/store-status.js');
        $this->assertStringContainsString('A loja aparece fechada.', $status);
        $this->assertStringContainsString('A loja aparece aberta.', $status);
        $this->assertStringNotContainsString('Pedidos pausados', $status);
        $this->assertStringNotContainsString('storeStatusBtnMobile', $status);
        $this->assertStringNotContainsString('className', $status);
    }

    public function test_active_route_highlights_only_that_link(): void
    {
        $this->loginAdmin();
        $html = $this->page('/tenant-a/admin/pedidos');

        foreach (['//aside', '//div[@id="adminSidebarOffcanvas"]'] as $container) {
            $active = [];
            foreach ($this->xpath($html)->query("{$container}//a[{$this->hasClass('active')}]") as $a) {
                $active[] = trim($a->textContent);
            }
            $this->assertSame(['Pedidos'], $active, $container);
        }

        $this->assertSame(0, $this->countNodes($html, '//*[contains(@class,"accordion") or contains(@id,"collapse")]'));
    }

    public function test_nested_route_keeps_the_parent_item_active(): void
    {
        $this->loginAdmin();
        $html = $this->page('/tenant-a/admin/produtos/novo');

        $active = [];
        foreach ($this->xpath($html)->query("//aside//a[{$this->hasClass('active')}]") as $a) {
            $active[] = trim($a->textContent);
        }
        $this->assertSame(['Produtos'], $active);
        $this->assertSame(0, $this->countNodes($html, '//*[contains(@class,"accordion") or contains(@id,"collapse")]'));
    }

    public function test_dashboard_is_active_on_its_own_and_the_menu_has_no_accordion(): void
    {
        $this->loginAdmin();
        $html = $this->page();

        $this->assertSame(['Dashboard'], array_map(fn ($a) => trim($a->textContent), iterator_to_array($this->xpath($html)->query("//aside//a[{$this->hasClass('active')}]"))));
        $this->assertSame(0, $this->countNodes($html, '//*[contains(@class,"accordion") or contains(@id,"collapse")]'));
    }

    public function test_settings_page_highlights_its_own_link(): void
    {
        $this->loginAdmin();
        $html = $this->page('/tenant-a/admin/seo');

        $active = [];
        foreach ($this->xpath($html)->query("//aside//a[{$this->hasClass('active')}]") as $a) {
            $active[] = trim($a->textContent);
        }
        $this->assertSame(['SEO'], $active);
        $this->assertSame(0, $this->countNodes($html, '//*[contains(@id,"collapse")]'));
    }

    public function test_without_permission_protected_items_and_store_status_are_not_rendered(): void
    {
        $this->loginAdmin();
        Gate::before(fn ($user = null, string $ability = '') => in_array($ability, ['updateSlug', 'managePaymentMethods', 'toggleStoreStatus'], true) ? false : null);

        $html = $this->page();
        $golden = array_values(array_filter(self::GOLDEN_LINKS, fn ($l) => ! in_array($l[0], ['Pagamentos', 'URL/Slug'], true)));

        $this->assertSame($golden, $this->links($html, '//aside'));
        $this->assertSame($golden, $this->links($html, '//div[@id="adminSidebarOffcanvas"]'));
        $this->assertStringNotContainsString('/tenant-a/admin/pagamentos', $html);
        $this->assertStringNotContainsString('/tenant-a/admin/configuracoes', $html);
        $this->assertSame(0, $this->countNodes($html, '//*[@id="storeStatusBtn" or @id="storeStatusIcon" or @data-store-status-toggle]'));
        // o link da loja e o resto do rodapé continuam
        $this->assertSame(2, $this->countNodes($html, '//a[@target="_blank"][@href="/tenant-a"]'));
        $this->assertSame(1, $this->countNodes($html, '//*[@id="themeToggleBtn"]'));
    }

    public function test_paused_store_renders_the_closed_state(): void
    {
        $this->loginAdmin();
        Tenant::query()->where('slug', 'tenant-a')->update([
            'settings' => ['business_hours' => ['enabled' => true, 'auto_close' => true, 'paused' => true]],
        ]);

        $html = $this->page();

        $btn = $this->first($html, '//button[@id="storeStatusBtn"]');
        $this->assertSame('Loja fechada - Clique para abrir', $btn->getAttribute('title'));
        $this->assertStringContainsString('Pausar', $btn->textContent);
        $this->assertStringContainsString('fa-lock', $this->first($html, '//i[@id="storeStatusIcon"]')->getAttribute('class'));
        $this->assertStringNotContainsString('fa-lock-open', $this->first($html, '//i[@id="storeStatusIcon"]')->getAttribute('class'));
        $this->assertSame(0, $this->countNodes($html, '//aside//*[@id="storeStatusBtn" or @data-store-status-toggle]'));
    }

    public function test_the_only_inline_script_is_the_early_theme_one_and_no_inline_css_remains(): void
    {
        $this->loginAdmin();
        $html = $this->page();

        [$head] = explode('</head>', $html);
        preg_match_all('#<script\b(?![^>]*\bsrc=)[^>]*>(.*?)</script>#s', $head, $inline);

        $this->assertCount(1, $inline[1], 'só o script de tema no <head>');
        $this->assertStringContainsString("localStorage.getItem('theme')", $inline[1][0]);
        $this->assertStringContainsString('data-bs-theme', $inline[1][0]);
        $this->assertStringNotContainsString('admin-sidebar', $inline[1][0]);
        $this->assertStringNotContainsString('admin-nav', $head, 'CSS do menu mora em resources/css/admin.css');
        $this->assertStringNotContainsString('onclick=', $html);
        $this->assertStringNotContainsString('toggleStoreStatus', $html);
        $this->assertStringNotContainsString('window.showToast', $html);
    }

    public function test_layout_source_is_small_and_has_no_menu_js_or_css(): void
    {
        $source = file_get_contents(resource_path('views/layouts/tenant-admin.blade.php'));

        $this->assertLessThan(150, substr_count($source, "\n") + 1);
        $this->assertStringNotContainsString('<style', $source);
        $this->assertDoesNotMatchRegularExpression('/\sstyle\s*=\s*["\']/', $source);
        $this->assertSame(1, substr_count($source, '<script'), 'só o script do tema');
        $this->assertStringNotContainsString("route('tenant.admin.", str_replace("route('tenant.admin.logout'", '', $source), 'o layout não lista rotas de menu');
        $this->assertSame(2, substr_count($source, '<x-admin-nav'));
    }

    public function test_the_toggle_endpoint_contract_the_js_depends_on(): void
    {
        $this->loginAdmin();

        $this->postJson('/tenant-a/admin/toggle-store-status')
            ->assertOk()
            ->assertExactJson(['success' => true, 'paused' => true]);

        $html = $this->page();
        $btn = $this->first($html, '//button[@id="storeStatusBtn"]');
        $this->assertStringContainsString('Pausar', $btn->textContent);
        $this->assertStringContainsString('fa-lock', $this->first($html, '//i[@id="storeStatusIcon"]')->getAttribute('class'));
        $this->assertStringNotContainsString('fa-lock-open', $this->first($html, '//i[@id="storeStatusIcon"]')->getAttribute('class'));
    }

    public function test_the_dark_strip_is_fixed_in_css_and_wraps_sidebar_bar_and_drawer(): void
    {
        $this->loginAdmin();
        $html = $this->page();

        foreach (['//aside', '//nav[contains(@class,"navbar")]', '//div[@id="adminSidebarOffcanvas"]'] as $chrome) {
            $this->assertContains('admin-sidebar', $this->classes($this->first($html, $chrome)), $chrome);
        }

        $css = file_get_contents(resource_path('css/admin.css'));
        $this->assertMatchesRegularExpression('/\.admin-sidebar\s*\{[^}]*background-color:\s*#141414/s', $css);
        $this->assertMatchesRegularExpression('/\.admin-main\s*\{[^}]*background-color:\s*var\(--bs-tertiary-bg\)/s', $css);
        $this->assertMatchesRegularExpression('/\.admin-main \.card\s*\{[^}]*--bs-card-bg:\s*var\(--bs-body-bg\)/s', $css);
        $this->assertDoesNotMatchRegularExpression('/\.admin-main\s*\{[^}]*max-width\s*:/s', $css);
        $this->assertMatchesRegularExpression('/\.admin-settings-column\s*\{[^}]*max-width:\s*40rem/s', $css);
        $this->assertSame(1, substr_count($css, '40rem'));
        $this->assertSame(0, $this->countNodes($html, '//*['.$this->hasClass('admin-settings-column').']'));
        foreach (['bg-black', 'bg-dark', 'bg-white', 'text-dark', 'text-white'] as $class) {
            $this->assertDoesNotMatchRegularExpression('/(?<![\w-])'.preg_quote($class, '/').'(?![\w-])/', $css);
        }
        $this->assertMatchesRegularExpression('/\.admin-store-name\s*\{[^}]*color:\s*#fff/s', $css);
        $this->assertMatchesRegularExpression('/\.admin-store-link\s*\{[^}]*color:\s*#[0-9a-fA-F]{3,8}/s', $css);
    }

    public function test_pause_button_hides_when_the_schedule_does_not_block_orders(): void
    {
        $this->loginAdmin();
        Tenant::query()->where('slug', 'tenant-a')->update([
            'settings' => ['business_hours' => ['enabled' => true, 'auto_close' => false, 'paused' => true]],
        ]);

        $html = $this->page();

        $this->assertSame(0, $this->countNodes($html, '//*[@id="storeStatusBtn" or @data-store-status-toggle]'));
    }

    public function test_dashboard_shows_the_store_and_pause_beside_the_title(): void
    {
        $this->loginAdmin();
        $html = $this->page();

        $this->assertSame(1, $this->countNodes($html, '//main//div[contains(@class,"justify-content-between")][.//h1[normalize-space()="Dashboard"]][.//button[@id="storeStatusBtn"]]'));
        $this->assertSame(0, $this->countNodes($html, '//aside//*[@data-store-status-toggle]'));
        $this->assertSame(0, $this->countNodes($html, '//div[@id="adminSidebarOffcanvas"]//*[@data-store-status-toggle]'));
        $btn = $this->first($html, '//main//button[@id="storeStatusBtn"]');
        $this->assertStringContainsString('Pausar', $btn->textContent);
        $this->assertStringContainsString('fa-lock-open', $this->first($html, '//i[@id="storeStatusIcon"]')->getAttribute('class'));

        $card = $this->first($html, '//main//*['.$this->hasClass('card').']');
        $this->assertStringContainsString('Loja A', $card->textContent);
        $this->assertStringContainsString('/tenant-a', $card->textContent);
        $this->assertStringNotContainsString('Tenant', $card->textContent);
        $this->assertStringNotContainsString('Em seguida: contadores reais', $html);
        $this->assertStringNotContainsString('Em breve', $html);
        $this->assertStringNotContainsString('Visão geral do tenant', $html);
        $this->assertSame(1, $this->countNodes($html, '//main//*['.$this->hasClass('card').']'));

        $php = file_get_contents(app_path('Livewire/Admin/Dashboard.php'));
        $this->assertDoesNotMatchRegularExpression('/\b(Order|Product|Category)::/', $php);
    }

    public function test_sidebar_brand_uses_the_favicon_when_the_store_has_one(): void
    {
        $this->loginAdmin();
        Tenant::query()->where('slug', 'tenant-a')->update([
            'settings' => ['theme' => ['favicon_path' => 'tenants/a/favicon.png']],
        ]);

        $html = $this->page();

        $this->assertStringContainsString(
            'tenants/a/favicon.png',
            $this->first($html, '//aside//img[contains(@class,"admin-store-mark")]')->getAttribute('src'),
        );
        $this->assertSame(0, $this->countNodes($html, '//aside//span[contains(@class,"admin-store-mark")]'));
    }
}
