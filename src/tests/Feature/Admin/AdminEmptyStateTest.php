<?php

namespace Tests\Feature\Admin;

use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Models\Product;
use App\Models\Showcase;
use App\Models\Tenant;
use App\Models\User;
use DOMElement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Components\Support\RendersComponents;
use Tests\TestCase;

/**
 * T8 — lista vazia. A frase que já existia passa a ser `<x-empty-state>`, e o
 * texto ao lado diz o próximo passo que a própria tela já oferece. Não nasce
 * botão novo.
 */
class AdminEmptyStateTest extends TestCase
{
    use RefreshDatabase, RendersComponents;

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

    public function test_payment_preview_without_a_method_names_the_list(): void
    {
        $methods = PaymentMethod::defaultConfig();

        foreach ($methods as $index => $method) {
            $methods[$index]['enabled'] = false;
        }

        $this->tenant->settings = ['payment' => ['methods' => $methods]];
        $this->tenant->save();

        $html = $this->page('/tenant-a/admin/pagamentos');

        $state = $this->assertEmptyState($html, 'Nenhum método habilitado', 'Habilite um método na lista.');
        $this->assertSame(0, $state->getElementsByTagName('a')->length);
        $this->assertSame(1, $this->countNodes($html, '//tbody[@data-sortable]'));
        $this->assertGreaterThan(0, $this->countNodes($html, '//tbody[@data-sortable]/tr//input[@type="checkbox"]'));
        $this->assertSame(0, $this->countNodes($html, '//tbody[@data-sortable]//div['.$this->hasClass('text-center').']'));
        $this->assertStringNotContainsString('wire:model="mpAccessToken"', $html);
        $this->assertStringNotContainsString('wire:model="mpWebhookSecret"', $html);
        $this->assertStringNotContainsString('wire:model="pagarmeSecretKey"', $html);
    }

    public function test_schedule_without_an_off_day_names_the_calendar(): void
    {
        $html = $this->page('/tenant-a/admin/agendamento');

        $state = $this->assertEmptyState($html, 'Nenhuma folga.', 'Escolha um dia no calendário.');
        $this->assertSame(0, $state->getElementsByTagName('a')->length);
        $this->assertSame(0, $state->getElementsByTagName('button')->length);
        $this->assertSame(1, $this->countNodes($html, '//div[@data-schedule-off-day]'));
        $this->assertSame(0, $this->countNodes($html, '//div[@data-schedule-off-day]//input'));
    }

    public function test_delivery_without_a_neighborhood_names_the_existing_button(): void
    {
        $this->tenant->settings = [
            'delivery' => [
                'enabled' => true,
                'regions' => [],
            ],
        ];
        $this->tenant->save();

        $html = $this->page('/tenant-a/admin/entrega');

        $state = $this->assertEmptyState($html, 'Nenhum bairro cadastrado.', 'Adicione um bairro.');
        $this->assertSame(0, $state->getElementsByTagName('button')->length);
        $this->assertSame(0, $state->getElementsByTagName('a')->length);
        $this->assertSame(1, $this->countNodes($html, "//button[normalize-space()='Adicionar bairro']"));
    }

    public function test_coupon_form_without_products_or_categories_points_at_those_screens(): void
    {
        $html = $this->page('/tenant-a/admin/cupons/novo');

        $products = $this->assertEmptyState($html, 'Nenhum produto cadastrado.', 'Crie um em Produtos.');
        $this->assertSame(
            route('tenant.admin.products.index', ['tenant' => 'tenant-a']),
            $this->stepLink($products)->getAttribute('href'),
        );

        $categories = $this->assertEmptyState($html, 'Nenhuma categoria cadastrada.', 'Crie uma em Categorias.');
        $this->assertSame(
            route('tenant.admin.categories.index', ['tenant' => 'tenant-a']),
            $this->stepLink($categories)->getAttribute('href'),
        );

        $this->assertSame(2, $this->emptyStateCount($html));
    }

    public function test_showcase_without_an_active_product_points_at_products(): void
    {
        Product::factory()->inactive()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Bolo inativo',
        ]);

        $showcase = Showcase::factory()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Vitrine vazia',
            'type' => Showcase::TYPE_CUSTOM,
        ]);

        $html = $this->page('/tenant-a/admin/vitrines/'.$showcase->id.'/editar');

        $state = $this->assertEmptyState($html, 'Nenhum produto ativo encontrado.', 'Ative um em Produtos.');
        $this->assertSame(
            route('tenant.admin.products.index', ['tenant' => 'tenant-a']),
            $this->stepLink($state)->getAttribute('href'),
        );
        $this->assertSame(0, $this->countNodes($html, '//input[starts-with(@id,"product_")]'));
        $this->assertStringNotContainsString('Bolo inativo', $html);
    }

    public function test_product_form_without_a_category_keeps_the_categories_link(): void
    {
        $html = $this->page('/tenant-a/admin/produtos/novo');

        $state = $this->assertEmptyState($html, 'Nenhuma categoria cadastrada.', 'Crie uma em Categorias.');
        $this->assertSame(
            route('tenant.admin.categories.index', ['tenant' => 'tenant-a']),
            $this->stepLink($state)->getAttribute('href'),
        );
        $this->assertSame(0, $state->getElementsByTagName('button')->length);
    }

    private function page(string $path): string
    {
        return (string) $this->get($path)->assertOk()->getContent();
    }

    private function assertEmptyState(string $html, string $message, string $nextStep): DOMElement
    {
        $state = $this->first($html, '//div['.$this->hasClass('text-center').']['.$this->hasClass('py-5').']['.$this->hasClass('text-muted').'][div[1][normalize-space()="'.$message.'"]]');

        $this->assertNotContains('is-invalid', $this->classes($state));
        $this->assertSame(0, $state->getElementsByTagName('button')->length);

        $parts = [];

        foreach ($state->childNodes as $child) {
            if ($child instanceof DOMElement) {
                $parts[] = $child;
            }
        }

        $this->assertCount(2, $parts);
        $this->assertSame($message, trim($parts[0]->textContent));
        $this->assertSame($nextStep, trim(preg_replace('/\s+/', ' ', $parts[1]->textContent) ?? ''));

        return $state;
    }

    private function stepLink(DOMElement $state): DOMElement
    {
        $links = $state->getElementsByTagName('a');
        $this->assertSame(1, $links->length);

        $link = $links->item(0);
        $this->assertInstanceOf(DOMElement::class, $link);
        $this->assertNotContains('btn', $this->classes($link));

        return $link;
    }

    private function emptyStateCount(string $html): int
    {
        return $this->countNodes($html, '//div['.$this->hasClass('text-center').']['.$this->hasClass('py-5').']['.$this->hasClass('text-muted').']');
    }
}
