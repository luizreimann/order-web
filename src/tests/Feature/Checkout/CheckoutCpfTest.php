<?php

namespace Tests\Feature\Checkout;

use App\Livewire\Tenant\Checkout;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\Tenant;
use App\Services\CartService;
use App\Services\CustomerAuthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\Feature\Payments\Support\InteractsWithMercadoPago;
use Tests\TestCase;

/**
 * Todo pedido, manual ou Mercado Pago, exige CPF. A máscara dígito a dígito
 * não roda aqui: o teste afirma o atributo `data-cpf-mask`.
 */
class CheckoutCpfTest extends TestCase
{
    use InteractsWithMercadoPago, RefreshDatabase;

    private const CANONICAL = '39053344705';

    private const MASKED = '390.533.447-05';

    private const STORE_DOCUMENT = '27776980000175';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_the_input_has_the_cpf_mask_and_the_store_document_does_not_fill_it(): void
    {
        $tenant = $this->manualTenant('loja-cpf');
        $this->storeDocument($tenant, self::STORE_DOCUMENT);
        $product = $this->sell($tenant);

        $html = $this->checkoutHtml($tenant, $product);
        $input = $this->documentInput($html);

        $this->assertSame(1, preg_match_all('/<input\b[^>]*\bdata-cpf-mask\b/', $html));
        $this->assertStringContainsString('data-cpf-mask', $input);
        $this->assertStringNotContainsString('data-document-mask', $input);
        $this->assertMatchesRegularExpression('/wire:model\.defer="customer_document"/', $input);
        $this->assertSame('', $this->checkoutDocument($html));
        $this->assertStringNotContainsString(self::STORE_DOCUMENT, $input);
        $this->assertSame(self::STORE_DOCUMENT, $tenant->fresh()->settings['store']['document']);
    }

    public function test_manual_checkout_stores_the_masked_cpf_and_the_digits_pasted_without_a_mask(): void
    {
        $tenant = $this->manualTenant('loja-manual');
        $this->storeDocument($tenant, self::STORE_DOCUMENT);
        $product = $this->sell($tenant);

        foreach ([self::MASKED, self::CANONICAL] as $typed) {
            app(CartService::class)->add($tenant, $product->id, 1);

            $this->manual($tenant)
                ->set('customer_document', $typed)
                ->call('placeOrderManual')
                ->assertHasNoErrors()
                ->assertRedirect(route('tenant.home', ['tenant' => $tenant->slug]));
        }

        $documents = Order::withoutTenantScope()
            ->where('tenant_id', $tenant->id)
            ->orderBy('number')
            ->pluck('customer_document')
            ->all();

        $this->assertSame([self::CANONICAL, self::CANONICAL], $documents);
        $this->assertSame(self::STORE_DOCUMENT, $tenant->fresh()->settings['store']['document']);
    }

    public function test_repeated_digits_cnpj_and_empty_do_not_create_a_manual_order(): void
    {
        $tenant = $this->manualTenant('loja-recusa');
        $product = $this->sell($tenant);
        app(CartService::class)->add($tenant, $product->id, 1);

        $cases = [
            '111.111.111-11' => 'Informe um CPF válido.',
            '27.776.980/0001-75' => 'Informe um CPF válido.',
            '27776980000175' => 'Informe um CPF válido.',
            '' => 'O campo CPF é obrigatório.',
        ];

        foreach ($cases as $typed => $message) {
            $component = $this->manual($tenant)
                ->set('customer_document', $typed)
                ->call('placeOrderManual')
                ->assertHasErrors(['customer_document'])
                ->assertSee($message);

            $html = $component->html();
            $input = $this->documentInput($html);
            $slice = substr($html, (int) strpos($html, 'id="customerDocumentInput"'), 700);

            $this->assertStringContainsString('is-invalid', $input);
            $this->assertStringContainsString('data-cpf-mask', $input);
            $this->assertStringContainsString($message, $slice);
        }

        $this->assertSame(0, Order::withoutTenantScope()->where('tenant_id', $tenant->id)->count());
    }

    public function test_pay_online_requires_the_cpf_and_sends_the_pasted_digits(): void
    {
        Http::fake();
        $tenant = $this->mpTenant('loja-cpf-online');
        $product = $this->product($tenant, 2500);
        app(CartService::class)->add($tenant, $product->id, 1);

        foreach (['', '111.111.111-11', '27.776.980/0001-75'] as $bad) {
            $this->online($tenant)
                ->set('customer_document', $bad)
                ->call('payOnline')
                ->assertHasErrors(['customer_document'])
                ->assertNotDispatched('checkout-mp-pay');
        }

        $this->assertSame(0, Order::withoutTenantScope()->where('tenant_id', $tenant->id)->count());

        $this->online($tenant)
            ->set('customer_document', self::CANONICAL)
            ->call('payOnline')
            ->assertHasNoErrors()
            ->assertDispatched('checkout-mp-pay', fn (string $event, array $params): bool => ($params['customer']['document'] ?? null) === self::CANONICAL
                && ($params['customer']['name'] ?? null) === 'Maria');

        $this->assertSame(0, Order::withoutTenantScope()->where('tenant_id', $tenant->id)->count());
        Http::assertNothingSent();
    }

    public function test_process_payment_stores_pasted_digits_and_rejects_the_rest(): void
    {
        $tenant = $this->mpTenant('loja-cpf-http');
        $product = $this->product($tenant, 2500);

        foreach (['', '111.111.111-11', '27.776.980/0001-75', '27776980000175'] as $bad) {
            Http::fake();

            $this->withSession($this->checkoutSession($tenant, $product))
                ->postJson('/'.$tenant->slug.'/process_payment', $this->processPaymentBody([
                    'customer' => [
                        'name' => 'Maria',
                        'email' => 'maria@example.com',
                        'phone' => '11999990000',
                        'document' => $bad,
                    ],
                ]))
                ->assertStatus(422)
                ->assertJsonPath(
                    'errors.customer_document.0',
                    $bad === '' ? 'O campo CPF é obrigatório.' : 'Informe um CPF válido.',
                );

            $this->assertSame(0, Order::withoutTenantScope()->where('tenant_id', $tenant->id)->count());
            Http::assertNothingSent();
        }

        // O Http::fake() do laço acima é catch-all e vence o stub seguinte.
        Http::swap(new \Illuminate\Http\Client\Factory);
        $this->fakeMpOrderCreation('ORDCPF001');

        $this->withSession($this->checkoutSession($tenant, $product))
            ->postJson('/'.$tenant->slug.'/process_payment', $this->processPaymentBody([
                'formData' => [],
                'customer' => [
                    'name' => 'Maria',
                    'email' => 'maria@example.com',
                    'phone' => '11999990000',
                    'document' => self::CANONICAL,
                ],
            ]))
            ->assertOk();

        $this->assertSame(
            self::CANONICAL,
            Order::withoutTenantScope()->where('tenant_id', $tenant->id)->sole()->customer_document,
        );
    }

    public function test_a_logged_in_customer_sees_the_latest_cpf_and_replacing_it_keeps_the_old_order(): void
    {
        $tenant = $this->manualTenant('loja-conta');
        $this->storeDocument($tenant, self::STORE_DOCUMENT);
        [$customer, $auth, $token] = $this->customer($tenant, '11999990000', 'Maria');
        $product = $this->sell($tenant);

        $older = $this->orderFor($tenant, $customer, '52998224725', now()->subDays(2));
        $this->orderFor($tenant, $customer, null, now()->subDay());
        $latest = $this->orderFor($tenant, $customer, self::CANONICAL, now()->subHour());
        $this->orderFor($tenant, $customer, null, now());

        $html = $this->checkoutHtml($tenant, $product, $auth->getCookieName($tenant), $token);

        $this->assertSame(self::MASKED, $this->checkoutDocument($html));
        $this->assertStringContainsString('data-cpf-mask', $this->documentInput($html));

        app(CartService::class)->add($tenant, $product->id, 1);

        $this->manual($tenant)
            ->set('customer_name', 'Maria')
            ->set('customer_email', 'maria@example.com')
            ->set('customer_document', '11144477735')
            ->call('placeOrderManual')
            ->assertHasNoErrors();

        $this->assertSame('52998224725', $older->fresh()->customer_document);
        $this->assertSame(self::CANONICAL, $latest->fresh()->customer_document);
        $this->assertSame(
            '11144477735',
            Order::withoutTenantScope()->where('tenant_id', $tenant->id)->orderByDesc('number')->firstOrFail()->customer_document,
        );
        $this->assertSame(self::STORE_DOCUMENT, $tenant->fresh()->settings['store']['document']);
    }

    public function test_another_customer_and_another_store_do_not_see_the_cpf(): void
    {
        $tenant = $this->manualTenant('loja-a');
        [$owner, $auth, $token] = $this->customer($tenant, '11999990000', 'Dona');
        $product = $this->sell($tenant);
        $this->orderFor($tenant, $owner, self::CANONICAL, now());
        [, $otherAuth, $otherToken] = $this->customer($tenant, '11988887777', 'Outra');
        $stranger = $this->customer($tenant, '11966665555', 'Alheia')[0];
        $this->orderFor($tenant, $stranger, '11144477735', now()->addMinute());
        $elsewhere = $this->manualTenant('loja-b');
        [, $visitorAuth, $visitorToken] = $this->customer($elsewhere, '11977776666', 'Visita');
        $foreign = $this->sell($elsewhere);

        $this->assertSame(self::MASKED, $this->checkoutDocument(
            $this->checkoutHtml($tenant, $product, $auth->getCookieName($tenant), $token),
        ));

        $otherHtml = $this->checkoutHtml(
            $tenant,
            $product,
            $otherAuth->getCookieName($tenant),
            $otherToken,
        );

        $this->assertSame('', $this->checkoutDocument($otherHtml));
        $this->assertStringNotContainsString(self::MASKED, $this->documentInput($otherHtml));
        $this->assertStringNotContainsString('111.444.777-35', $this->documentInput($otherHtml));

        $foreignHtml = $this->checkoutHtml(
            $elsewhere,
            $foreign,
            $visitorAuth->getCookieName($elsewhere),
            $visitorToken,
        );

        $this->assertSame('', $this->checkoutDocument($foreignHtml));
        $this->assertStringNotContainsString(self::MASKED, $this->documentInput($foreignHtml));
        $this->assertStringNotContainsString('111.444.777-35', $this->documentInput($foreignHtml));
    }

    private function manualTenant(string $slug): Tenant
    {
        return Tenant::factory()->create([
            'slug' => $slug,
            'is_active' => true,
            'settings' => [
                'payment' => [
                    'methods' => [
                        ['id' => 'cash_on_delivery', 'provider' => 'manual', 'label' => 'Dinheiro', 'enabled' => true],
                    ],
                ],
            ],
        ]);
    }

    private function storeDocument(Tenant $tenant, string $document): void
    {
        $settings = $tenant->settings ?? [];
        $settings['store']['document'] = $document;
        $tenant->update(['settings' => $settings]);
        $tenant->refresh();
    }

    private function sell(Tenant $tenant): Product
    {
        return Product::factory()->create([
            'tenant_id' => $tenant->id,
            'price_cents' => 1500,
            'name' => 'Bolo',
        ]);
    }

    private function manual(Tenant $tenant): Testable
    {
        return Livewire::test(Checkout::class, ['tenant' => $tenant->fresh()])
            ->set('customer_name', 'Maria')
            ->set('customer_phone', '(11) 99999-9999')
            ->set('customer_email', 'maria@example.com')
            ->set('payment_method', 'cash_on_delivery');
    }

    private function online(Tenant $tenant): Testable
    {
        return Livewire::test(Checkout::class, ['tenant' => $tenant->fresh()])
            ->set('customer_name', 'Maria')
            ->set('customer_phone', '(11) 99999-9999')
            ->set('customer_email', 'maria@example.com')
            ->set('payment_method', 'mp_pix');
    }

    /**
     * @return array{0: Customer, 1: CustomerAuthService, 2: string}
     */
    private function customer(Tenant $tenant, string $phone, string $name): array
    {
        $auth = app(CustomerAuthService::class);
        $token = $auth->generateSessionToken();
        $customer = Customer::factory()->create([
            'tenant_id' => $tenant->id,
            'name' => $name,
            'email' => $phone.'@example.com',
            'phone' => $phone,
            'session_token' => $token,
            'is_active' => true,
        ]);

        return [$customer, $auth, $token];
    }

    private function orderFor(Tenant $tenant, Customer $customer, ?string $document, \DateTimeInterface $at): Order
    {
        return Order::factory()->create([
            'tenant_id' => $tenant->id,
            'customer_id' => $customer->id,
            'customer_name' => $customer->name,
            'customer_document' => $document,
            'created_at' => $at,
            'updated_at' => $at,
        ]);
    }

    private function checkoutHtml(Tenant $tenant, Product $product, ?string $cookie = null, ?string $token = null): string
    {
        $request = $this->withSession($this->checkoutSession($tenant, $product))->withCredentials();

        if ($cookie !== null && $token !== null) {
            $request = $request->withCookie($cookie, $token);
        }

        return $request->get('/'.$tenant->slug.'/checkout')->assertOk()->getContent();
    }

    private function documentInput(string $html): string
    {
        $this->assertSame(
            1,
            preg_match('/<input\b(?=[^>]*\bid="customerDocumentInput")[^>]*>/', $html, $matches),
            'o checkout não tem o campo de CPF',
        );

        return $matches[0];
    }

    private function checkoutDocument(string $html): string
    {
        preg_match_all('/wire:snapshot="([^"]*)"/', $html, $matches);

        foreach ($matches[1] as $raw) {
            $decoded = json_decode(html_entity_decode($raw, ENT_QUOTES), true);

            if (! is_array($decoded) || data_get($decoded, 'memo.name') !== 'tenant.checkout') {
                continue;
            }

            $value = data_get($decoded, 'data.customer_document');

            if (is_array($value)) {
                $value = $value[0] ?? '';
            }

            return is_string($value) ? $value : '';
        }

        $this->fail('snapshot do checkout sem o CPF');
    }
}
