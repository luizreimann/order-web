<?php

namespace Tests\Feature\Admin;

use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Livewire\Admin\Tenant\PaymentSettings;
use App\Models\Tenant;
use App\Models\User;
use App\Support\EncryptionHelper;
use App\Support\TenantContext;
use DOMElement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\Feature\Components\Support\RendersComponents;
use Tests\Feature\Tenancy\Support\InteractsWithLivewireEndpoint;
use Tests\TestCase;

/**
 * Aba Métodos: uma lista só, badge pelo provider, forma de gateway só com a credencial que cobra.
 */
class PaymentSettingsMethodsTest extends TestCase
{
    use InteractsWithLivewireEndpoint, RefreshDatabase, RendersComponents;

    private const PAGARME_SECRET = 'sk_test_quitanda_secret';

    private const MP_TOKEN = 'APP_USR-token-12345678';

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->tenant = Tenant::factory()->create(['slug' => 'tenant-a', 'is_active' => true]);
        app(TenantContext::class)->set($this->tenant);
        $this->actingAs(User::factory()->create([
            'tenant_id' => $this->tenant->id,
            'role' => Role::TenantAdmin,
        ]), 'tenant_admin');
    }

    public function test_existing_store_gains_pagarme_methods_off_and_saving_keeps_credentials(): void
    {
        $pagarme = $this->pagarmeBlock();
        $mercadopago = $this->mercadopagoBlock();
        $this->store([
            'business_hours' => ['paused' => true],
            'payment' => [
                'mercadopago' => $mercadopago,
                'pagarme' => $pagarme,
                'note' => 'fica',
                'methods' => $this->legacyMethods(),
            ],
        ]);

        $screen = $this->screen();
        $methods = $screen->get('payment_methods');

        $this->assertSame(PaymentMethod::allIds(), array_column($methods, 'id'));
        $this->assertFalse($methods[6]['enabled']);
        $this->assertFalse($methods[7]['enabled']);
        $this->assertSame('pagarme', $methods[6]['provider']);
        $this->assertSame('pagarme', $methods[7]['provider']);
        $this->assertSame('pagarme_pix', $methods[6]['id']);
        $this->assertSame('pagarme_credit_card', $methods[7]['id']);
        $this->assertCount(6, data_get($this->tenant->fresh()->settings, 'payment.methods'));

        $html = $screen->html();
        $this->assertSame(1, $this->countNodes($html, '//tbody[@data-sortable]'));
        $this->assertStringNotContainsString('Métodos Manuais', $html);
        $this->assertStringNotContainsString('Mercado Pago não integrado', $html);
        $this->assertStringNotContainsString('Prévia da encomenda', $html);
        $this->assertSame(1, $this->countNodes($html, "//h2[normalize-space()='Prévia']"));
        foreach (['Manual', 'Mercado Pago', 'Pagar.me'] as $badge) {
            $this->assertGreaterThan(0, $this->countNodes($html, "//span[contains(@class,'badge')][normalize-space()='{$badge}']"), $badge);
        }
        $this->assertSame([
            'Dinheiro (na entrega)',
            'Cartão (na entrega)',
            'PIX (Chave)',
        ], $this->previewLabels($html));

        $screen->set('payment_methods.0.label', 'Dinheiro na porta');
        $screen->set('payment_methods.0.instructions', 'Leve troco');
        $screen->set('payment_methods.6.label', 'Pix da casa');
        $screen->call('toggleMethod', 'pagarme_pix');
        $screen->call('saveMethods');

        $saved = $this->tenant->fresh()->settings;
        $this->assertSame($mercadopago, data_get($saved, 'payment.mercadopago'));
        $this->assertSame($pagarme, data_get($saved, 'payment.pagarme'));
        $this->assertSame('fica', data_get($saved, 'payment.note'));
        $this->assertTrue(data_get($saved, 'business_hours.paused'));
        $this->assertSame('Dinheiro na porta', data_get($saved, 'payment.methods.0.label'));
        $this->assertSame('Leve troco', data_get($saved, 'payment.methods.0.instructions'));
        $this->assertSame('pagarme_pix', data_get($saved, 'payment.methods.6.id'));
        $this->assertSame('Pix da casa', data_get($saved, 'payment.methods.6.label'));
        $this->assertTrue(data_get($saved, 'payment.methods.6.enabled'));
        $this->assertSame('pagarme_credit_card', data_get($saved, 'payment.methods.7.id'));
        $this->assertFalse(data_get($saved, 'payment.methods.7.enabled'));
        $this->assertSame('pagarme', data_get($saved, 'payment.methods.6.provider'));
    }

    public function test_gateway_method_shows_only_with_the_charging_credential_and_ignores_the_connection_test(): void
    {
        Http::fake();

        $manuals = ['cash_on_delivery', 'card_on_delivery', 'pix_manual'];
        $mercadoPago = ['mp_pix', 'mp_credit_card', 'mp_debit_card'];
        $pagarme = ['pagarme_pix', 'pagarme_credit_card'];

        $cases = [
            'sem credencial' => [[], $manuals],
            'pagarme só com public key' => [['pagarme' => ['public_key' => 'pk_test_quitanda']], $manuals],
            'pagarme só com secret key' => [['pagarme' => ['secret_key' => EncryptionHelper::encryptIfNeeded(self::PAGARME_SECRET)]], $manuals],
            'mercado pago só com public key' => [['mercadopago' => ['public_key' => 'APP_USR-public']], $manuals],
            'mercado pago só com access token' => [['mercadopago' => ['access_token' => EncryptionHelper::encryptIfNeeded(self::MP_TOKEN)]], $manuals],
            'pagarme com as duas chaves' => [['pagarme' => $this->pagarmeBlock()], array_merge($manuals, $pagarme)],
            'mercado pago com public key e token' => [['mercadopago' => $this->mercadopagoBlock()], array_merge($manuals, $mercadoPago)],
        ];

        foreach ($cases as $name => [$payment, $expected]) {
            $this->store(['payment' => $payment]);
            $this->assertSame($expected, $this->listedIds($this->screen()->html()), $name);
        }

        $this->store(['payment' => [
            'pagarme' => $this->pagarmeBlock(),
            'mercadopago' => $this->mercadopagoBlock(),
        ]]);
        $html = $this->screen()->set('mpConnectionStatus', 'failed')->html();

        $this->assertSame(array_merge($manuals, $mercadoPago, $pagarme), $this->listedIds($html));
        Http::assertNothingSent();
    }

    public function test_user_without_manage_integrations_still_sees_configured_methods(): void
    {
        $this->store(['payment' => [
            'mercadopago' => $this->mercadopagoBlock(),
            'pagarme' => $this->pagarmeBlock(),
            'methods' => $this->rows([
                PaymentMethod::MP_PIX->value => ['enabled' => true, 'label' => 'Pix MP'],
                PaymentMethod::PAGARME_PIX->value => ['enabled' => true, 'label' => 'Pix da casa'],
            ]),
        ]]);

        $adminHtml = $this->screen()->html();
        $this->assertStringContainsString("setTab('integrations')", $adminHtml);
        $this->assertSame(
            ['Dinheiro (na entrega)', 'Cartão (na entrega)', 'PIX (Chave)', 'Pix MP', 'Pix da casa'],
            $this->previewLabels($adminHtml),
        );

        $cashier = User::factory()->create([
            'tenant_id' => $this->tenant->id,
            'role' => Role::TenantAdmin,
        ]);
        Gate::before(function ($user, string $ability) use ($cashier) {
            if ($user instanceof User && $user->is($cashier) && $ability === 'manageIntegrations') {
                return false;
            }

            return null;
        });
        $this->actingAs($cashier, 'tenant_admin');

        $html = $this->screen()->html();
        $this->assertStringNotContainsString("setTab('integrations')", $html);
        $this->assertStringNotContainsString(self::PAGARME_SECRET, $html);
        $this->assertStringNotContainsString(self::MP_TOKEN, $html);
        $this->assertStringNotContainsString('pk_test_quitanda', $html);
        $this->assertStringNotContainsString('APP_USR-public', $html);
        $this->assertSame(0, $this->countNodes($html, "//input[@type='password']"));
        $this->assertSame($this->listedIds($adminHtml), $this->listedIds($html));
        $this->assertSame($this->previewLabels($adminHtml), $this->previewLabels($html));
        foreach (['Manual', 'Mercado Pago', 'Pagar.me'] as $badge) {
            $this->assertGreaterThan(0, $this->countNodes($html, "//span[contains(@class,'badge')][normalize-space()='{$badge}']"), $badge);
        }
    }

    public function test_removing_the_pagarme_secret_hides_the_row_and_saving_keeps_its_place(): void
    {
        $pagarme = $this->pagarmeBlock();
        $mercadopago = $this->mercadopagoBlock();
        $this->store(['payment' => [
            'mercadopago' => $mercadopago,
            'pagarme' => $pagarme,
            'methods' => $this->rows([
                PaymentMethod::PAGARME_PIX->value => [
                    'enabled' => true,
                    'label' => 'Pix da casa',
                    'instructions' => 'Escaneie',
                ],
            ]),
        ]]);

        $visibleBefore = $this->listedIds($this->screen()->html());
        $this->assertSame('pagarme_pix', $visibleBefore[6]);

        $settings = $this->tenant->fresh()->settings;
        data_set($settings, 'payment.pagarme.secret_key', null);
        $this->tenant->settings = $settings;
        $this->tenant->save();

        $hidden = $this->screen();
        $hiddenIds = $this->listedIds($hidden->html());
        $this->assertNotContains('pagarme_pix', $hiddenIds);
        $this->assertNotContains('pagarme_credit_card', $hiddenIds);
        $this->assertContains('mp_pix', $hiddenIds);
        $this->assertNotContains('Pix da casa', $this->previewLabels($hidden->html()));
        $this->assertSame('Pix da casa', $hidden->get('payment_methods')[6]['label']);
        $this->assertTrue($hidden->get('payment_methods')[6]['enabled']);
        $this->assertSame('Escaneie', $hidden->get('payment_methods')[6]['instructions']);

        $hidden->call('saveMethods');

        $saved = $this->tenant->fresh()->settings;
        $this->assertNull(data_get($saved, 'payment.pagarme.secret_key'));
        $this->assertSame('pk_test_quitanda', data_get($saved, 'payment.pagarme.public_key'));
        $this->assertSame($pagarme['webhook_password'], data_get($saved, 'payment.pagarme.webhook_password'));
        $this->assertSame($mercadopago, data_get($saved, 'payment.mercadopago'));
        $this->assertSame('pagarme_pix', data_get($saved, 'payment.methods.6.id'));
        $this->assertTrue(data_get($saved, 'payment.methods.6.enabled'));
        $this->assertSame('Pix da casa', data_get($saved, 'payment.methods.6.label'));
        $this->assertSame('Escaneie', data_get($saved, 'payment.methods.6.instructions'));

        data_set($saved, 'payment.pagarme.secret_key', $pagarme['secret_key']);
        $this->tenant->settings = $saved;
        $this->tenant->save();

        $restored = $this->screen()->html();
        $this->assertSame($visibleBefore, $this->listedIds($restored));
        $this->assertSame([
            'Dinheiro (na entrega)',
            'Cartão (na entrega)',
            'PIX (Chave)',
            'Pix da casa',
        ], $this->previewLabels($restored));
    }

    public function test_clearing_the_mercado_pago_token_hides_the_row_and_saving_keeps_its_place(): void
    {
        $pagarme = $this->pagarmeBlock();
        $mercadopago = $this->mercadopagoBlock();
        $methods = [
            $this->row(PaymentMethod::CASH_ON_DELIVERY, ['label' => 'Dinheiro']),
            $this->row(PaymentMethod::MP_PIX, ['enabled' => true, 'label' => 'Pix MP', 'instructions' => 'No app']),
            $this->row(PaymentMethod::CARD_ON_DELIVERY, ['label' => 'Cartão']),
            $this->row(PaymentMethod::MP_CREDIT_CARD),
            $this->row(PaymentMethod::MP_DEBIT_CARD),
            $this->row(PaymentMethod::PIX_MANUAL),
            $this->row(PaymentMethod::PAGARME_PIX),
            $this->row(PaymentMethod::PAGARME_CREDIT_CARD),
        ];
        $this->store(['payment' => [
            'mercadopago' => $mercadopago,
            'pagarme' => $pagarme,
            'methods' => $methods,
        ]]);

        $screen = $this->screen();
        $this->assertSame([
            'cash_on_delivery',
            'mp_pix',
            'card_on_delivery',
            'mp_credit_card',
            'mp_debit_card',
            'pix_manual',
            'pagarme_pix',
            'pagarme_credit_card',
        ], $this->listedIds($screen->html()));

        $screen->call('clearAccessToken');

        $this->assertSame([
            'cash_on_delivery',
            'card_on_delivery',
            'pix_manual',
            'pagarme_pix',
            'pagarme_credit_card',
        ], $this->listedIds($screen->html()));
        $this->assertNotContains('Pix MP', $this->previewLabels($screen->html()));
        $this->assertSame('Pix MP', $screen->get('payment_methods')[1]['label']);
        $this->assertTrue($screen->get('payment_methods')[1]['enabled']);

        $screen->call('saveMethods');

        $saved = $this->tenant->fresh()->settings;
        $this->assertNull(data_get($saved, 'payment.mercadopago.access_token'));
        $this->assertSame('APP_USR-public', data_get($saved, 'payment.mercadopago.public_key'));
        $this->assertSame($mercadopago['webhook_secret'], data_get($saved, 'payment.mercadopago.webhook_secret'));
        $this->assertSame($pagarme, data_get($saved, 'payment.pagarme'));
        $this->assertSame('mp_pix', data_get($saved, 'payment.methods.1.id'));
        $this->assertTrue(data_get($saved, 'payment.methods.1.enabled'));
        $this->assertSame('Pix MP', data_get($saved, 'payment.methods.1.label'));
        $this->assertSame('No app', data_get($saved, 'payment.methods.1.instructions'));

        data_set($saved, 'payment.mercadopago.access_token', $mercadopago['access_token']);
        $this->tenant->settings = $saved;
        $this->tenant->save();

        $this->assertSame([
            'cash_on_delivery',
            'mp_pix',
            'card_on_delivery',
            'mp_credit_card',
            'mp_debit_card',
            'pix_manual',
            'pagarme_pix',
            'pagarme_credit_card',
        ], $this->listedIds($this->screen()->html()));
    }

    public function test_reorder_moves_only_visible_rows_and_puts_hidden_ones_back(): void
    {
        $pagarme = $this->pagarmeBlock();
        $methods = [
            $this->row(PaymentMethod::MP_PIX, ['enabled' => true, 'label' => 'Pix MP escondido']),
            $this->row(PaymentMethod::CASH_ON_DELIVERY, ['label' => 'Dinheiro']),
            $this->row(PaymentMethod::MP_CREDIT_CARD, ['enabled' => true, 'label' => 'Crédito MP escondido']),
            $this->row(PaymentMethod::CARD_ON_DELIVERY, ['label' => 'Cartão']),
            $this->row(PaymentMethod::PAGARME_PIX, ['enabled' => true, 'label' => 'Pix PG']),
            $this->row(PaymentMethod::PIX_MANUAL, ['label' => 'Pix manual']),
            $this->row(PaymentMethod::MP_DEBIT_CARD, ['label' => 'Débito MP escondido']),
            $this->row(PaymentMethod::PAGARME_CREDIT_CARD, ['enabled' => false, 'label' => 'Cartão PG']),
        ];
        $this->store(['payment' => [
            'pagarme' => $pagarme,
            'methods' => $methods,
        ]]);

        $screen = $this->screen();
        $html = $screen->html();
        $this->assertSame([
            'cash_on_delivery',
            'card_on_delivery',
            'pagarme_pix',
            'pix_manual',
            'pagarme_credit_card',
        ], $this->listedIds($html));
        $this->assertTrue($this->buttonIsDisabled($html, 'cash_on_delivery', 'moveMethodUp'));
        $this->assertTrue($this->buttonIsDisabled($html, 'pagarme_credit_card', 'moveMethodDown'));

        $screen->call('moveMethodUp', 'cash_on_delivery');
        $screen->call('moveMethodDown', 'pagarme_credit_card');
        $screen->call('moveMethodUp', 'mp_pix');
        $this->assertSame(array_column($methods, 'id'), array_column($screen->get('payment_methods'), 'id'));

        $screen->call('reorderMethod', 'pagarme_pix', 2, 0);

        $reordered = $screen->get('payment_methods');
        $this->assertSame([
            'mp_pix',
            'pagarme_pix',
            'mp_credit_card',
            'cash_on_delivery',
            'card_on_delivery',
            'pix_manual',
            'mp_debit_card',
            'pagarme_credit_card',
        ], array_column($reordered, 'id'));
        $this->assertTrue($reordered[0]['enabled']);
        $this->assertSame('Pix MP escondido', $reordered[0]['label']);
        $this->assertTrue($reordered[2]['enabled']);
        $this->assertSame('Crédito MP escondido', $reordered[2]['label']);
        $this->assertSame('Débito MP escondido', $reordered[6]['label']);
        $this->assertSame([
            'pagarme_pix',
            'cash_on_delivery',
            'card_on_delivery',
            'pix_manual',
            'pagarme_credit_card',
        ], $this->listedIds($screen->html()));
        $this->assertSame(['Pix PG', 'Dinheiro', 'Cartão', 'Pix manual'], $this->previewLabels($screen->html()));

        $screen->call('saveMethods');
        $saved = $this->tenant->fresh()->settings;
        $this->assertSame(array_column($reordered, 'id'), array_column(data_get($saved, 'payment.methods'), 'id'));
        $this->assertSame($pagarme, data_get($saved, 'payment.pagarme'));
        $this->assertNull(data_get($saved, 'payment.mercadopago'));
    }

    public function test_unknown_method_stays_out_and_provider_comes_from_the_enum(): void
    {
        $methods = PaymentMethod::defaultConfig();
        $methods[6]['provider'] = 'manual';
        $methods[6]['label'] = 'Pix renomeado';
        $duplicate = $methods[0];
        $duplicate['label'] = 'Duplicado';
        $methods[] = $duplicate;
        $methods[] = [
            'id' => 'boleto',
            'provider' => 'pagarme',
            'label' => 'Boleto',
            'enabled' => true,
            'instructions' => 'não entra',
            'config' => [],
        ];
        $this->store(['payment' => [
            'pagarme' => $this->pagarmeBlock(),
            'methods' => $methods,
        ]]);

        $screen = $this->screen();
        $normalized = $screen->get('payment_methods');
        $this->assertSame(PaymentMethod::allIds(), array_column($normalized, 'id'));
        $this->assertSame('pagarme', $normalized[6]['provider']);
        $this->assertSame('Pix renomeado', $normalized[6]['label']);
        $this->assertSame('manual', $normalized[0]['provider']);

        $screen->call('saveMethods');
        $saved = data_get($this->tenant->fresh()->settings, 'payment.methods');
        $this->assertCount(8, $saved);
        $this->assertSame('pagarme', $saved[6]['provider']);
        $this->assertSame('mercadopago', $saved[3]['provider']);
        $this->assertNotContains('boleto', array_column($saved, 'id'));
        $this->assertNotContains('Duplicado', array_column($saved, 'label'));
    }

    public function test_user_without_manage_payment_methods_does_not_save(): void
    {
        $this->store(['payment' => [
            'pagarme' => $this->pagarmeBlock(),
            'methods' => $this->legacyMethods(),
        ]]);
        $before = $this->tenant->fresh()->settings;

        $page = $this->get('/tenant-a/admin/pagamentos')->assertOk();
        $snapshot = $this->snapshotFor($page->getContent(), 'admin.tenant.payment-settings');
        $this->assertSame($before, $this->tenant->fresh()->settings);

        Gate::before(fn ($user, string $ability) => $ability === 'managePaymentMethods' ? false : null);

        $this->callLivewire($snapshot, 'saveMethods', [], [
            'payment_methods.0.label' => 'Rótulo indevido',
        ])->assertForbidden();

        $this->assertSame($before, $this->tenant->fresh()->settings);
    }

    /** @param  array<string, mixed>  $settings */
    private function store(array $settings): void
    {
        $this->tenant->settings = $settings;
        $this->tenant->save();
    }

    private function screen(): Testable
    {
        return Livewire::test(PaymentSettings::class, ['tenant' => $this->tenant->fresh()]);
    }

    /** @return array<string, mixed> */
    private function pagarmeBlock(): array
    {
        return [
            'public_key' => 'pk_test_quitanda',
            'secret_key' => EncryptionHelper::encryptIfNeeded(self::PAGARME_SECRET),
            'webhook_password' => EncryptionHelper::encryptIfNeeded('webhook-pass-quitanda'),
        ];
    }

    /** @return array<string, mixed> */
    private function mercadopagoBlock(): array
    {
        return [
            'public_key' => 'APP_USR-public',
            'access_token' => EncryptionHelper::encryptIfNeeded(self::MP_TOKEN),
            'webhook_secret' => EncryptionHelper::encryptIfNeeded('whsec_secret_1234'),
        ];
    }

    /** @return list<array<string, mixed>> */
    private function legacyMethods(): array
    {
        return array_values(array_filter(
            PaymentMethod::defaultConfig(),
            fn (array $method) => ! in_array($method['id'], [
                PaymentMethod::PAGARME_PIX->value,
                PaymentMethod::PAGARME_CREDIT_CARD->value,
            ], true),
        ));
    }

    /**
     * @param  array<string, array<string, mixed>>  $overrides
     * @return list<array<string, mixed>>
     */
    private function rows(array $overrides = []): array
    {
        return array_map(
            fn (PaymentMethod $method) => $this->row($method, $overrides[$method->value] ?? []),
            PaymentMethod::cases(),
        );
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function row(PaymentMethod $method, array $overrides = []): array
    {
        return array_merge([
            'id' => $method->value,
            'provider' => $method->provider(),
            'label' => $method->label(),
            'enabled' => $method->isManual(),
            'instructions' => null,
            'config' => $method === PaymentMethod::PIX_MANUAL ? ['pix_key' => null] : [],
        ], $overrides);
    }

    /** @return list<string> */
    private function listedIds(string $html): array
    {
        $ids = [];
        $nodes = $this->xpath($html)->query('//tbody[@data-sortable]/tr[@data-method-id]');

        foreach ($nodes ?: [] as $node) {
            if ($node instanceof DOMElement) {
                $ids[] = $node->getAttribute('data-method-id');
            }
        }

        return $ids;
    }

    /** @return list<string> */
    private function previewLabels(string $html): array
    {
        $labels = [];

        for ($i = 0; $this->countNodes($html, "//label[@for='preview_method_{$i}']") === 1; $i++) {
            $labels[] = trim($this->first($html, "//label[@for='preview_method_{$i}']")->textContent);
        }

        return $labels;
    }

    private function buttonIsDisabled(string $html, string $methodId, string $action): bool
    {
        return $this->first(
            $html,
            "//tr[@data-method-id='{$methodId}']//button[contains(@*[name()='wire:click'], '{$action}')]",
        )->hasAttribute('disabled');
    }
}
