<?php

namespace Tests\Feature\Storefront;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Showcase;
use App\Models\Tenant;
use App\Services\CustomerAuthService;
use DOMElement;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\Components\Support\RendersComponents;
use Tests\Feature\Tenancy\Support\InteractsWithLivewireEndpoint;
use Tests\TestCase;

/**
 * E4.2 (storefront) — `is-invalid` + `invalid-feedback` nos formulários públicos do tenant:
 * perfil do cliente, checkout e popup de login.
 *
 * Tudo pelo endpoint HTTP real (`POST /livewire/update`). O checkout mostrava o erro como
 * `text-danger small` solto, sem marcar o campo; o perfil e o popup já tinham `is-invalid`,
 * mas sem `aria-invalid` e sem `for` no label do checkout.
 *
 * Os ids do checkout (`customerNameInput` etc.) são lidos pelo JS do Mercado Pago
 * (`getElementById`); por isso o teste os usa como âncora.
 */
class StorefrontFormValidationMarkupTest extends TestCase
{
    use InteractsWithLivewireEndpoint, RefreshDatabase, RendersComponents;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $this->tenant = Tenant::factory()->create(['slug' => 'loja', 'is_active' => true, 'settings' => [
            'payment' => ['methods' => [['id' => 'cash_on_delivery', 'enabled' => true, 'label' => 'Dinheiro']]],
        ]]);
    }

    private function loginAsCustomer(): void
    {
        $auth = app(CustomerAuthService::class);
        $token = $auth->generateSessionToken();
        Customer::factory()->create([
            'tenant_id' => $this->tenant->id, 'name' => 'Maria', 'email' => 'maria@example.com',
            'phone' => '11999998888', 'session_token' => $token,
        ]);

        $this->withCredentials()->withCookie($auth->getCookieName($this->tenant), $token);
    }

    private function html(TestResponse $response): string
    {
        $response->assertOk();

        return (string) $response->json('components.0.effects.html');
    }

    /** @param array<string, mixed> $updates */
    private function saveProfile(array $updates): string
    {
        $this->loginAsCustomer();
        $page = $this->get('/loja/conta/perfil')->assertOk();

        return $this->html($this->callLivewire($this->snapshotFor($page->getContent(), 'tenant.account.profile'), 'save', [], $updates));
    }

    /** @param array<string, mixed> $updates */
    private function placeOrder(array $updates): string
    {
        $product = Product::factory()->create(['tenant_id' => $this->tenant->id, 'price_cents' => 1000]);
        session()->put('cart.'.$this->tenant->id, [['product_id' => $product->id, 'qty' => 1]]);

        $page = $this->get('/loja/checkout')->assertOk();

        return $this->html($this->callLivewire($this->snapshotFor($page->getContent(), 'tenant.checkout'), 'placeOrderManual', [], $updates));
    }

    private function assertMarked(string $html, string $id): void
    {
        $control = $this->first($html, "//*[@id='{$id}']");
        $this->assertContains('is-invalid', $this->classes($control), "#{$id} sem is-invalid");
        $this->assertSame('true', $control->getAttribute('aria-invalid'), "#{$id} sem aria-invalid");

        // O CSS do Bootstrap só exibe o feedback se for irmão POSTERIOR do `.is-invalid`.
        $feedback = $this->first($html, "//*[@id='{$id}']/following-sibling::div[contains(@class,'invalid-feedback')]");
        $this->assertNotSame('', trim($feedback->textContent), "#{$id} sem mensagem");
    }

    /** @return array<string, array{array<string, mixed>, string}> */
    public static function profileInputs(): array
    {
        return [
            'nome vazio' => [['name' => ''], 'name'],
            'e-mail inválido' => [['email' => 'nao-e-email'], 'email'],
            'telefone inválido' => [['phone' => 'abc'], 'phone'],
        ];
    }

    /** @param array<string, mixed> $updates */
    #[DataProvider('profileInputs')]
    public function test_profile_marks_the_invalid_field_and_only_it(array $updates, string $id): void
    {
        $html = $this->saveProfile($updates);

        $this->assertMarked($html, $id);
        $this->assertSame(1, $this->countNodes($html, '//*[contains(@class,"is-invalid")]'));
        $this->assertSame(1, $this->countNodes($html, '//div[contains(@class,"invalid-feedback")]'));
        $this->assertSame($id, $this->first($html, "//label[@for='{$id}']")->getAttribute('for'));
    }

    public function test_profile_has_no_duplicated_ids(): void
    {
        $this->loginAsCustomer();
        $html = $this->get('/loja/conta/perfil')->assertOk()->getContent();

        preg_match_all('/\sid="([^"]+)"/', $html, $m);
        $dups = array_keys(array_filter(array_count_values($m[1]), fn (int $n) => $n > 1));

        $this->assertSame([], $dups, 'ids duplicados no perfil: '.implode(', ', $dups));
        $this->assertSame(1, preg_match_all('/\sid="name"/', $html), 'id="name" gerado pelo x-form-field deve aparecer 1 vez');
    }

    /** @return array<string, array{array<string, mixed>, string}> */
    public static function checkoutInputs(): array
    {
        $valid = [
            'customer_name' => 'Maria',
            'customer_phone' => '(11) 99999-9999',
            'customer_email' => 'maria@example.com',
            'customer_document' => '39053344705',
        ];

        return [
            'nome vazio' => [array_merge($valid, ['customer_name' => '']), 'customerNameInput'],
            'telefone inválido' => [array_merge($valid, ['customer_phone' => 'abc']), 'customerPhoneInput'],
            'e-mail inválido' => [array_merge($valid, ['customer_email' => 'nao-e-email']), 'customerEmailInput'],
        ];
    }

    /** @param array<string, mixed> $updates */
    #[DataProvider('checkoutInputs')]
    public function test_checkout_marks_the_invalid_field_and_only_it(array $updates, string $id): void
    {
        $html = $this->placeOrder($updates);

        $this->assertMarked($html, $id);
        if ($id === 'customerNameInput') {
            $this->assertStringContainsString('O campo nome é obrigatório.', $html);
            $this->assertStringNotContainsString('field is required', $html);
        }
        $this->assertSame(1, $this->countNodes($html, '//*[contains(@class,"is-invalid")]'));
        $this->assertSame(1, $this->countNodes($html, '//div[contains(@class,"invalid-feedback")]'));
        $this->assertSame(1, $this->countNodes($html, "//label[@for='{$id}']"));
    }

    public function test_checkout_marks_every_invalid_field_at_once_and_drops_the_loose_text_danger(): void
    {
        $html = $this->placeOrder(['customer_name' => '', 'customer_phone' => 'abc', 'customer_email' => 'x']);

        foreach (['customerNameInput', 'customerPhoneInput', 'customerEmailInput'] as $id) {
            $this->assertMarked($html, $id);
        }

        // Antes: `<div class="text-danger small mt-1">` solto, sem marcar o campo.
        $this->assertSame(0, $this->countNodes($html, '//div[contains(@class,"text-danger")]'));
    }

    public function test_checkout_choice_groups_share_the_card_radius_and_the_mobile_bar_shows_the_total(): void
    {
        $this->tenant->forceFill(['settings' => [
            'payment' => ['methods' => [
                ['id' => 'cash_on_delivery', 'enabled' => true, 'label' => 'Dinheiro', 'instructions' => 'Leve troco.'],
                ['id' => 'card_on_delivery', 'enabled' => true, 'label' => 'Cartão', 'instructions' => 'Máquina na entrega.'],
            ]],
            'pickup' => ['enabled' => true, 'fee_cents' => 0],
            'delivery' => ['enabled' => true, 'default_fee_cents' => 0, 'regions' => []],
        ]])->save();

        $product = Product::factory()->create(['tenant_id' => $this->tenant->id, 'price_cents' => 1000]);
        session()->put('cart.'.$this->tenant->id, [['product_id' => $product->id, 'qty' => 1]]);

        $html = $this->get('/loja/checkout')->assertOk()->getContent();
        $source = (string) file_get_contents(resource_path('views/livewire/tenant/checkout.blade.php'));

        $this->assertStringContainsString('<x-form-field type="group" name="fulfillment_type">', $source);
        $this->assertStringContainsString('<x-form-field type="group" name="payment_method">', $source);

        foreach (['fulfillmentChoices', 'paymentMethodChoices'] as $id) {
            $this->assertContains('checkout-choice-group', $this->classes($this->first($html, "//*[@id='{$id}']")));
        }

        $this->assertSame(2, $this->countNodes($html, "//*[@id='fulfillmentChoices']/label[".$this->hasClass('checkout-choice').']'));
        $this->assertSame(2, $this->countNodes($html, "//*[@id='paymentMethodChoices']/label[".$this->hasClass('checkout-choice').']'));
        $this->assertStringContainsString('Leve troco.', $this->first($html, "//*[@id='paymentMethodChoices']/label[1]")->textContent);
        $this->assertStringContainsString('Máquina na entrega.', $this->first($html, "//*[@id='paymentMethodChoices']/label[2]")->textContent);
        $this->assertStringNotContainsString('Mercado Pago', $this->first($html, "//*[@id='paymentMethodChoices']")->textContent);
        $this->assertSame(0, $this->countNodes($html, "//*[@id='paymentMethodChoices']//*[contains(@class,'col-6')]"));

        $bar = "//*[@id='checkoutSubmitBar']";
        $this->assertSame(1, $this->countNodes($html, $bar.'//button[contains(normalize-space(.), "Enviar pedido")]'));
        $this->assertSame('R$ 10,00', trim($this->first($html, $bar."//*[@id='checkoutSubmitTotal']")->textContent));

        $this->assertSame(1, preg_match('/<style>(.*\.checkout-choice-group.*)<\/style>/s', $html, $style));
        $css = $style[1];
        $this->assertStringContainsString('border-radius: var(--bs-card-border-radius, 0.75rem)', $css);
        $this->assertStringContainsString('.checkout-choice-group.is-invalid', $css);
        $this->assertSame(1, preg_match('/@media \(max-width: 991\.98px\) \{(.*)\}\s*$/s', trim($css), $mobile));
        $narrow = $mobile[1];
        $this->assertStringContainsString('#paymentMethodChoices .checkout-choice', $narrow);
        $this->assertStringContainsString('width: 100%', $narrow);
        $this->assertStringContainsString('margin-right: 4.5rem', $narrow);
        $this->assertStringContainsString('position: fixed', $narrow);
        $this->assertStringContainsString('z-index: 1030', $narrow);
        $this->assertStringContainsString('padding-bottom: 11rem', $narrow);
        $this->assertStringContainsString('a.whatsapp-float', $narrow);
        $this->assertStringContainsString('bottom: calc(6rem + 12px)', $narrow);
    }

    public function test_checkout_marks_the_fulfillment_group(): void
    {
        $this->tenant->forceFill(['settings' => [
            'payment' => ['methods' => [['id' => 'cash_on_delivery', 'enabled' => true, 'label' => 'Dinheiro']]],
            'pickup' => ['enabled' => true],
            'delivery' => ['enabled' => true, 'default_fee_cents' => 0, 'regions' => []],
        ]])->save();

        $html = $this->placeOrder([
            'customer_name' => 'Maria',
            'customer_phone' => '(11) 99999-9999',
            'customer_email' => 'maria@example.com',
            'customer_document' => '39053344705',
            'fulfillment_type' => 'drone',
        ]);

        $group = $this->first($html, "//*[@id='fulfillmentChoices']");
        $this->assertContains('is-invalid', $this->classes($group));
        $this->assertSame('true', $group->getAttribute('aria-invalid'));
        $feedback = $this->first($html, "//*[@id='fulfillmentChoices']/following-sibling::div[contains(@class,'invalid-feedback') and contains(@class,'d-block')]");
        $this->assertSame('Esta forma de recebimento não está disponível.', trim($feedback->textContent));
        $this->assertNotContains('is-invalid', $this->classes($this->first($html, "//*[@id='paymentMethodChoices']")));
        $this->assertSame(0, $this->countNodes($html, '//div[contains(@class,"text-danger")]'));
    }

    public function test_checkout_marks_the_payment_method_group(): void
    {
        $html = $this->placeOrder([
            'customer_name' => 'Maria',
            'customer_phone' => '(11) 99999-9999',
            'customer_email' => 'maria@example.com',
            'customer_document' => '39053344705',
            'payment_method' => '',
        ]);

        $group = $this->first($html, "//*[@id='paymentMethodChoices']");
        $this->assertContains('is-invalid', $this->classes($group));
        $this->assertSame('true', $group->getAttribute('aria-invalid'));
        $feedback = $this->first($html, "//*[@id='paymentMethodChoices']/following-sibling::div[contains(@class,'invalid-feedback') and contains(@class,'d-block')]");
        $this->assertSame('O campo método de pagamento é obrigatório.', trim($feedback->textContent));
        $this->assertSame(0, $this->countNodes($html, "//*[@id='fulfillmentChoices']"));
    }

    public function test_login_popup_marks_the_phone_field(): void
    {
        $page = $this->get('/loja')->assertOk();
        $html = $this->html($this->callLivewire($this->snapshotFor($page->getContent(), 'tenant.auth.login-popup'), 'login', [], ['phone' => 'abc']));

        $this->assertMarked($html, 'phone');
        $this->assertSame(1, $this->countNodes($html, "//label[@for='phone']"));
    }

    public function test_product_sheet_leads_with_photo_then_name_price_quantity_and_add(): void
    {
        $this->tenant->forceFill(['name' => 'Carol Doces'])->save();
        $product = Product::factory()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Bolo de chocolate',
            'slug' => 'bolo',
            'description' => 'Massa úmida de chocolate.',
            'price_cents' => 1050,
            'meta' => ['image_path' => 'products/bolo.jpg'],
        ]);
        $product->categories()->attach(Category::factory()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Bolos',
            'slug' => 'bolos',
        ])->id);

        $html = $this->get('/loja/p/bolo')->assertOk()->getContent();
        $xpath = $this->xpath($html);

        $photo = $this->node($xpath, "//img[@alt='Bolo de chocolate' and ".$this->hasClass('img-fluid').']');
        $title = $this->node($xpath, '//nav[@aria-label="Caminho"]/following-sibling::h1');
        $price = $this->node($xpath, '//div['.$this->hasClass('text-muted')." and normalize-space()='R$ 10,50']");
        $qty = $this->node($xpath, "//input[@id='qty']");
        $add = $this->node($xpath, "//button[contains(normalize-space(.), 'Adicionar ao carrinho')]");
        $description = $this->node($xpath, '//div['.$this->hasClass('pre-wrap').']');

        $this->assertSame('Bolo de chocolate', trim($title->textContent));
        $this->assertSame(1, $this->countNodes($html, "//*[@*[name()='wire:id']]//h1"));
        $this->assertSame(['Início', 'Bolo de chocolate'], $this->crumbs($html));
        $this->assertSame(
            route('tenant.home', ['tenant' => 'loja']),
            $this->first($html, '//nav[@aria-label="Caminho"]//a')->getAttribute('href'),
        );
        $this->assertSame(0, $this->countNodes($html, '//a[normalize-space()="Voltar"] | //button[normalize-space()="Voltar"]'));
        $this->assertSame(0, $this->countNodes($html, '//h1[normalize-space()="Bolo de chocolate"]/ancestor::div[contains(@class,"container")][1]//a[normalize-space()="Carrinho"]'));
        $this->assertContains('btn-primary', $this->classes($add));
        $this->assertNotContains('btn-outline-primary', $this->classes($add));
        $this->assertNotContains('text-primary', $this->classes($price));
        $this->assertSame('Massa úmida de chocolate.', trim($description->textContent));

        $this->assertContains('col-12', $this->classes($photo->parentNode));
        $this->assertContains('col-lg-6', $this->classes($photo->parentNode));
        $this->assertSame(1, $this->countNodes($html, '//img[@alt="Bolo de chocolate"]/parent::div['.$this->hasClass('col-lg-6').']/following-sibling::div['.$this->hasClass('col-lg-6').']//h1'));

        $this->assertFollows($photo, $title);
        $this->assertFollows($title, $price);
        $this->assertFollows($price, $qty);
        $this->assertFollows($qty, $add);
        $this->assertFollows($add, $description);

        $this->assertStringNotContainsString('Bolos', $this->first($html, '//nav[@aria-label="Caminho"]')->textContent);
    }

    public function test_product_path_includes_the_category_only_from_the_category_link(): void
    {
        $this->tenant->forceFill(['name' => 'Carol Doces'])->save();
        $product = Product::factory()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Bolo de chocolate',
            'slug' => 'bolo',
            'price_cents' => 1000,
        ]);
        $bolos = Category::factory()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Bolos',
            'slug' => 'bolos',
            'description' => 'Bolos caseiros e decorados.',
        ]);
        $tortas = Category::factory()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Tortas',
            'slug' => 'tortas',
        ]);
        $product->categories()->attach([$bolos->id, $tortas->id]);
        Category::factory()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Doces',
            'slug' => 'doces',
        ]);
        Showcase::factory()->create([
            'tenant_id' => $this->tenant->id,
            'type' => Showcase::TYPE_ALL,
            'display_mode' => 'list',
        ]);

        $homeHref = $this->first(
            $this->get('/loja')->assertOk()->getContent(),
            "//a[contains(@href,'/p/bolo')]",
        )->getAttribute('href');
        $this->assertSame(
            route('tenant.product.show', ['tenant' => 'loja', 'productSlug' => 'bolo']),
            $homeHref,
        );

        $categoryPage = $this->get('/loja/categoria/bolos')->assertOk()->getContent();
        $this->assertSame(['Início', 'Bolos'], $this->crumbs($categoryPage));
        $this->assertSame(
            route('tenant.home', ['tenant' => 'loja']),
            $this->first($categoryPage, '//nav[@aria-label="Caminho"]//a')->getAttribute('href'),
        );
        $this->assertSame(0, $this->countNodes($categoryPage, '//a[normalize-space()="Voltar"] | //button[normalize-space()="Voltar"]'));
        $this->assertSame('Bolos caseiros e decorados.', trim($this->first($categoryPage, '//nav[@aria-label="Caminho"]/following-sibling::h1/following-sibling::div')->textContent));
        $this->assertSame(0, $this->countNodes($categoryPage, '//h1[normalize-space()="Bolos"]/ancestor::div[contains(@class,"container")][1]//a[normalize-space()="Carrinho"]'));
        $categoryHref = $this->first(
            $categoryPage,
            "//a[contains(@href,'/p/bolo')]",
        )->getAttribute('href');
        $this->assertSame(
            route('tenant.product.show', [
                'tenant' => 'loja',
                'productSlug' => 'bolo',
                'categoria' => 'bolos',
            ]),
            $categoryHref,
        );

        $fromCategory = $this->get('/loja/p/bolo?categoria=bolos')->assertOk()->getContent();
        $this->assertSame(['Início', 'Bolos', 'Bolo de chocolate'], $this->crumbs($fromCategory));
        $this->assertSame(
            route('tenant.category.show', ['tenant' => 'loja', 'categorySlug' => 'bolos']),
            $this->first($fromCategory, '//nav[@aria-label="Caminho"]/ol/li[2]/a')->getAttribute('href'),
        );
        $this->assertSame(0, $this->countNodes($fromCategory, '//li[contains(@class,"breadcrumb-item")][@aria-current="page"]/a'));
        $this->assertStringNotContainsString('Tortas', $this->first($fromCategory, '//nav[@aria-label="Caminho"]')->textContent);

        $direct = $this->get('/loja/p/bolo')->assertOk()->getContent();
        $this->assertSame(['Início', 'Bolo de chocolate'], $this->crumbs($direct));

        $stranger = $this->get('/loja/p/bolo?categoria=doces')->assertOk()->getContent();
        $this->assertSame(['Início', 'Bolo de chocolate'], $this->crumbs($stranger));
    }

    public function test_product_quantity_marks_the_field(): void
    {
        $this->tenant->forceFill(['name' => 'Carol Doces'])->save();
        $product = Product::factory()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Bolo de chocolate',
            'slug' => 'bolo',
            'price_cents' => 1000,
            'track_inventory' => true,
            'stock_quantity' => 3,
        ]);
        $product->categories()->attach(Category::factory()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Bolos',
            'slug' => 'bolos',
        ])->id);

        $page = $this->get('/loja/p/bolo?categoria=bolos')->assertOk()->getContent();
        $html = $this->html($this->callLivewire(
            $this->snapshotFor($page, 'tenant.product-show'),
            'addToCart',
            [],
            ['qty' => 9],
        ));

        $this->assertMarked($html, 'qty');
        $this->assertStringContainsString('Só é possível adicionar mais 3 unidade(s)', $html);
        $this->assertSame(['Início', 'Bolos', 'Bolo de chocolate'], $this->crumbs($html));
    }

    /** @return list<string> */
    private function crumbs(string $html): array
    {
        $nodes = $this->xpath($html)->query('//nav[@aria-label="Caminho"]//li[contains(@class,"breadcrumb-item")]');
        $crumbs = [];

        foreach ($nodes as $node) {
            $crumbs[] = trim($node->textContent);
        }

        return $crumbs;
    }

    private function node(DOMXPath $xpath, string $query): DOMElement
    {
        $nodes = $xpath->query($query);
        $this->assertNotFalse($nodes);
        $this->assertGreaterThan(0, $nodes->length, "XPath [{$query}] não encontrou nada");

        $node = $nodes->item(0);
        $this->assertInstanceOf(DOMElement::class, $node);

        return $node;
    }

    private function assertFollows(DOMElement $before, DOMElement $after): void
    {
        $this->assertGreaterThan(
            0,
            $before->compareDocumentPosition($after) & DOMElement::DOCUMENT_POSITION_FOLLOWING,
            trim($before->textContent).' deveria vir antes de '.trim($after->textContent),
        );
    }
}
