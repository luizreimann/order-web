<?php

namespace Tests\Feature\Storefront;

use App\Models\Category;
use App\Models\Product;
use App\Models\Showcase;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Components\Support\RendersComponents;
use Tests\Feature\Tenancy\Support\InteractsWithLivewireEndpoint;
use Tests\TestCase;

/**
 * T11 — grade da vitrine e seção Sobre. O texto sai de `settings.store` no
 * render e não é propriedade pública. O preço do card é cor de texto.
 */
class StorefrontCatalogMarkupTest extends TestCase
{
    use InteractsWithLivewireEndpoint, RefreshDatabase, RendersComponents;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $this->tenant = Tenant::factory()->create([
            'slug' => 'loja-sobre',
            'name' => 'Loja Sobre',
            'is_active' => true,
            'primary_color' => '#e91e63',
            'settings' => [],
        ]);
    }

    public function test_about_sits_between_the_banner_and_the_showcases(): void
    {
        $this->putStore([
            'show_about' => true,
            'full_description' => "Primeira linha da casa.\nSegunda linha da casa.",
        ], [
            'theme' => ['banner_path' => 'banners/loja.jpg'],
        ]);
        $this->product(['name' => 'Bolo', 'slug' => 'bolo', 'price_cents' => 1050]);
        $this->showcase();

        $html = $this->get('/loja-sobre')->assertOk()->getContent();

        $bannerAt = strpos($html, 'banner-home');
        $aboutAt = strpos($html, '>Sobre<');
        $showcaseAt = strpos($html, '>Vitrine da casa<');
        $this->assertNotFalse($bannerAt);
        $this->assertNotFalse($aboutAt);
        $this->assertNotFalse($showcaseAt);
        $this->assertLessThan($aboutAt, $bannerAt);
        $this->assertLessThan($showcaseAt, $aboutAt);

        $copy = $this->first($html, "//h2[normalize-space()='Sobre']/following-sibling::div[".$this->hasClass('pre-line').']');
        $this->assertStringContainsString('Primeira linha da casa.', $copy->textContent);
        $this->assertStringContainsString('Segunda linha da casa.', $copy->textContent);
        $this->assertSame(0, $this->countNodes($html, "//h2[normalize-space()='Sobre'][".$this->hasClass('h5').']'));

        $this->assertSame('Vitrine da casa', trim($this->first($html, '//h2['.$this->hasClass('h5').']')->textContent));
        $this->assertSame(1, $this->countNodes($html, '//h1'));
        $this->assertSame('Loja Sobre', trim($this->first($html, '//h1')->textContent));
        $this->assertSame(0, $this->countNodes($html, "//*[@*[name()='wire:id']]//h1"));

        $data = json_decode($this->snapshotFor($html, 'tenant.home'), true);
        $this->assertIsArray($data);
        $this->assertArrayNotHasKey('full_description', $data['data']);
        $this->assertArrayNotHasKey('show_about', $data['data']);
        $this->assertArrayNotHasKey('aboutText', $data['data']);
        $this->assertStringContainsString('--tenant-primary: #e91e63;', $html);
    }

    public function test_about_is_hidden_when_the_switch_is_off_or_the_text_is_blank(): void
    {
        $phrase = 'Texto que não pode aparecer na vitrine.';

        foreach ([
            ['show_about' => false, 'full_description' => $phrase],
            ['show_about' => true, 'full_description' => ''],
            ['show_about' => true, 'full_description' => " \n\t "],
        ] as $store) {
            $this->putStore($store);

            $html = $this->get('/loja-sobre')->assertOk()->getContent();

            $this->assertStringNotContainsString($phrase, $html);
            $this->assertStringNotContainsString('>Sobre<', $html);
        }
    }

    public function test_about_text_stays_on_its_own_store(): void
    {
        $this->putStore([
            'show_about' => true,
            'full_description' => 'Segredo da cozinha da loja A.',
        ]);

        Tenant::factory()->create([
            'slug' => 'loja-outra',
            'name' => 'Loja Outra',
            'is_active' => true,
            'settings' => ['store' => [
                'show_about' => true,
                'full_description' => 'Texto da outra loja.',
            ]],
        ]);

        $this->get('/loja-sobre')->assertOk()
            ->assertSee('Segredo da cozinha da loja A.')
            ->assertDontSee('Texto da outra loja.');

        $this->get('/loja-outra')->assertOk()
            ->assertSee('Texto da outra loja.')
            ->assertDontSee('Segredo da cozinha da loja A.');
    }

    public function test_home_and_category_are_a_grid_of_photo_name_and_text_price(): void
    {
        $cake = $this->product([
            'name' => 'Bolo',
            'slug' => 'bolo',
            'price_cents' => 1050,
            'meta' => ['image_path' => 'products/bolo.jpg'],
        ]);
        $gone = $this->product([
            'name' => 'Torta Seca',
            'slug' => 'torta-seca',
            'price_cents' => 2500,
            'track_inventory' => true,
            'stock_quantity' => 0,
        ]);
        $this->showcase();
        $category = $this->categoryWith($cake, $gone);

        foreach (['/loja-sobre', '/loja-sobre/categoria/'.$category->slug] as $uri) {
            $html = $this->get($uri)->assertOk()->getContent();

            $this->assertSame(0, $this->countNodes($html, '//*['.$this->hasClass('list-group').']'));
            $this->assertSame(0, $this->countNodes($html, '//*['.$this->hasClass('text-tenant-primary').']'));
            $this->assertGreaterThan(0, $this->countNodes($html, '//div['.$this->hasClass('col-12').']['.$this->hasClass('col-md-6').']['.$this->hasClass('col-lg-4').']//div['.$this->hasClass('card').']'));

            $this->assertCatalogCard($html, '/p/bolo', 'Bolo', 'R$ 10,50', false);
            $this->assertSame(1, $this->countNodes($html, "//a[contains(@href,'/p/bolo')]//img[".$this->hasClass('card-img-top').']'));
            $this->assertCatalogCard($html, '/p/torta-seca', 'Torta Seca', 'R$ 25,00', true);
            $this->assertSame(1, $this->countNodes($html, "//a[contains(@href,'/p/torta-seca')]//div[".$this->hasClass('card-img-top').']'));
        }
    }

    public function test_carousel_slide_holds_one_whole_card(): void
    {
        $this->product([
            'name' => 'Bolo',
            'slug' => 'bolo',
            'price_cents' => 1050,
            'meta' => ['image_path' => 'products/bolo.jpg'],
        ]);
        $this->product([
            'name' => 'Torta Seca',
            'slug' => 'torta-seca',
            'price_cents' => 2500,
            'track_inventory' => true,
            'stock_quantity' => 0,
        ]);
        $carousel = $this->showcase('carousel', 'Vitrine em faixa');

        $html = $this->get('/loja-sobre')->assertOk()->getContent();

        $this->assertSame(2, $this->countNodes($html, "//div[@id='showcase-{$carousel->id}']//li[".$this->hasClass('splide__slide').']'));
        $this->assertSame(2, $this->countNodes($html, "//div[@id='showcase-{$carousel->id}']//li[".$this->hasClass('splide__slide').']/a/div['.$this->hasClass('card').']'));
        $this->assertSame(0, $this->countNodes($html, '//li['.$this->hasClass('splide__slide').']//div['.$this->hasClass('card').'][2]'));

        $this->assertCatalogCard($html, '/p/bolo', 'Bolo', 'R$ 10,50', false);
        $this->assertCatalogCard($html, '/p/torta-seca', 'Torta Seca', 'R$ 25,00', true);

        $js = file_get_contents(base_path('resources/js/carousel.js'));
        $this->assertIsString($js);
        $this->assertDoesNotMatchRegularExpression('/padding\s*:/', $js);
        $this->assertStringContainsString('perMove: 1', $js);

        $css = file_get_contents(base_path('resources/css/app.css'));
        $this->assertIsString($css);
        $this->assertMatchesRegularExpression('/\.showcase-carousel\s*\{[^}]*padding-inline:\s*2\.75rem/s', $css);
        $this->assertStringContainsString('.showcase-carousel .splide__arrow--next', $css);
    }

    private function assertCatalogCard(string $html, string $href, string $name, string $price, bool $soldOut): void
    {
        $link = $this->first($html, "//a[contains(@href,'{$href}')]");
        $this->assertContains('text-body', $this->classes($link));

        $card = $this->first($html, "//a[contains(@href,'{$href}')]//div[".$this->hasClass('card').']');
        $this->assertStringContainsString($name, $card->textContent);

        $amount = $this->first($html, "//a[contains(@href,'{$href}')]//div[".$this->hasClass('card-body').']/div['.$this->hasClass('text-body').']');
        $this->assertSame($price, trim($amount->textContent));
        $this->assertNotContains('text-primary', $this->classes($amount));
        $this->assertNotContains('text-tenant-primary', $this->classes($amount));

        $badges = $this->countNodes($html, "//a[contains(@href,'{$href}')]//span[".$this->hasClass('badge').']['.$this->hasClass('text-bg-secondary').']');
        $this->assertSame($soldOut ? 1 : 0, $badges);
        if ($soldOut) {
            $this->assertStringContainsString('Esgotado', $card->textContent);
        } else {
            $this->assertStringNotContainsString('Esgotado', $card->textContent);
        }
    }

    /** @param  array<string, mixed>  $store
     * @param  array<string, mixed>  $extra
     */
    private function putStore(array $store, array $extra = []): void
    {
        $this->tenant->settings = array_merge($extra, ['store' => $store]);
        $this->tenant->save();
    }

    /** @param  array<string, mixed>  $attrs */
    private function product(array $attrs = []): Product
    {
        return Product::factory()->create(array_merge([
            'tenant_id' => $this->tenant->id,
            'meta' => [],
        ], $attrs));
    }

    private function showcase(string $mode = 'list', string $name = 'Vitrine da casa'): Showcase
    {
        return Showcase::factory()->create([
            'tenant_id' => $this->tenant->id,
            'name' => $name,
            'type' => Showcase::TYPE_ALL,
            'display_mode' => $mode,
        ]);
    }

    private function categoryWith(Product ...$products): Category
    {
        $category = Category::factory()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Bolos',
            'slug' => 'bolos',
        ]);

        foreach ($products as $product) {
            $product->categories()->attach($category->id);
        }

        return $category;
    }
}
