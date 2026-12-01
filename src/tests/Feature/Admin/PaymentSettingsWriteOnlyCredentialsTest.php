<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Tenant;
use App\Models\User;
use App\Support\EncryptionHelper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\Feature\Tenancy\Support\InteractsWithLivewireEndpoint;
use Tests\TestCase;

/**
 * E3.6 (ARC-006) — credenciais do Mercado Pago são WRITE-ONLY no admin.
 *
 * Propriedades públicas do Livewire vão no snapshot (HTML e payload de cada update).
 * Estes testes batem no ENDPOINT HTTP REAL (`POST /livewire/update`) e provam que o
 * token/segredo em claro nunca aparece no HTML, no snapshot, nas respostas nem nos logs.
 */
class PaymentSettingsWriteOnlyCredentialsTest extends TestCase
{
    use InteractsWithLivewireEndpoint, RefreshDatabase;

    private const TOKEN = 'APP_USR-1234567890-SECRETTOKEN-9876';

    private const WEBHOOK = 'whsec_ABCDEFGHIJKLMNOP-4321';

    private const PAGARME_SECRET = 'sk_test_quitanda_secret_k9z1';

    private const PAGARME_PASSWORD = 'senha-webhook-m4q8';

    private const PAGARME_PUBLIC = 'pk_test_public-key-visible';

    private const URL = '/tenant-a/admin/pagamentos';

    private const COMPONENT = 'admin.tenant.payment-settings';

    private Tenant $tenant;

    private User $admin;

    private int $logOffset = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::factory()->create([
            'slug' => 'tenant-a',
            'is_active' => true,
            'settings' => ['payment' => ['mercadopago' => [
                'public_key' => 'APP_USR-public-key-visible',
                'access_token' => EncryptionHelper::encryptIfNeeded(self::TOKEN),
                'webhook_secret' => EncryptionHelper::encryptIfNeeded(self::WEBHOOK),
            ]]],
        ]);

        $this->admin = User::factory()->create(['tenant_id' => $this->tenant->id, 'role' => Role::TenantAdmin]);
        $this->actingAs($this->admin, 'tenant_admin');

        $this->logOffset = $this->logSize();
    }

    // ------------------------------------------------------------------
    // helpers
    // ------------------------------------------------------------------

    private function logPath(): string
    {
        return storage_path('logs/laravel.log');
    }

    private function logSize(): int
    {
        return is_file($this->logPath()) ? (int) filesize($this->logPath()) : 0;
    }

    private function newLogContents(): string
    {
        if (! is_file($this->logPath())) {
            return '';
        }

        return (string) file_get_contents($this->logPath(), false, null, $this->logOffset);
    }

    /** @return array{0: string, 1: string} [snapshot, html] da página já na aba de integrações */
    private function openIntegrationsTab(): array
    {
        $page = $this->get(self::URL)->assertOk()->getContent();
        $snapshot = $this->snapshotFor((string) $page, self::COMPONENT);

        $response = $this->callLivewire($snapshot, 'setTab', ['integrations'])->assertOk();

        return [(string) $response->json('components.0.snapshot'), (string) $response->json('components.0.effects.html')];
    }

    private function assertNoSecretLeak(string $haystack, string $where): void
    {
        foreach ([self::TOKEN, self::WEBHOOK, base64_encode(self::TOKEN), base64_encode(self::WEBHOOK)] as $secret) {
            $this->assertStringNotContainsString($secret, $haystack, "Segredo em claro vazou em: {$where}");
        }
    }

    private function assertResponseHasNoSecret(TestResponse $response, string $where): void
    {
        $this->assertNoSecretLeak((string) $response->getContent(), $where);
    }

    /** @return array<string, mixed> */
    private function storedMercadoPago(): array
    {
        return (array) data_get(Tenant::query()->findOrFail($this->tenant->id)->settings, 'payment.mercadopago', []);
    }

    private function storedToken(): ?string
    {
        return EncryptionHelper::decryptIfNeeded($this->storedMercadoPago()['access_token'] ?? null);
    }

    private function storedWebhook(): ?string
    {
        return EncryptionHelper::decryptIfNeeded($this->storedMercadoPago()['webhook_secret'] ?? null);
    }

    /** @param  array<string, mixed>  $extra */
    private function storePagarme(array $extra = []): void
    {
        $settings = $this->tenant->fresh()->settings ?? [];
        data_set($settings, 'payment.pagarme', array_merge([
            'public_key' => self::PAGARME_PUBLIC,
            'secret_key' => EncryptionHelper::encryptIfNeeded(self::PAGARME_SECRET),
            'webhook_password' => EncryptionHelper::encryptIfNeeded(self::PAGARME_PASSWORD),
        ], $extra));
        data_set($settings, 'payment.note', 'fica');
        $this->tenant->settings = $settings;
        $this->tenant->save();
    }

    /** @return array<string, mixed> */
    private function storedPagarme(): array
    {
        return (array) data_get(Tenant::query()->findOrFail($this->tenant->id)->settings, 'payment.pagarme', []);
    }

    private function storedPagarmeSecret(): ?string
    {
        return EncryptionHelper::decryptIfNeeded($this->storedPagarme()['secret_key'] ?? null);
    }

    private function storedPagarmePassword(): ?string
    {
        return EncryptionHelper::decryptIfNeeded($this->storedPagarme()['webhook_password'] ?? null);
    }

    private function assertNoPagarmeSecretLeak(string $haystack, string $where): void
    {
        foreach ([self::PAGARME_SECRET, self::PAGARME_PASSWORD, base64_encode(self::PAGARME_SECRET), base64_encode(self::PAGARME_PASSWORD)] as $secret) {
            $this->assertStringNotContainsString($secret, $haystack, "Segredo em claro vazou em: {$where}");
        }
    }

    // ------------------------------------------------------------------
    // 1) segredo fora de HTML / snapshot, antes e depois de update
    // ------------------------------------------------------------------

    public function test_secrets_are_not_in_page_html_nor_snapshot_before_and_after_updates(): void
    {
        $pageResponse = $this->get(self::URL)->assertOk();
        $this->assertResponseHasNoSecret($pageResponse, 'HTML inicial da página (inclui wire:snapshot)');

        $snapshot = $this->snapshotFor((string) $pageResponse->getContent(), self::COMPONENT);
        $this->assertNoSecretLeak($snapshot, 'snapshot inicial');

        $tabResponse = $this->callLivewire($snapshot, 'setTab', ['integrations'])->assertOk();
        $this->assertResponseHasNoSecret($tabResponse, 'resposta do update (setTab integrations)');
        $this->assertNoSecretLeak((string) $tabResponse->json('components.0.snapshot'), 'snapshot do update');
        $this->assertNoSecretLeak((string) $tabResponse->json('components.0.effects.html'), 'HTML renderizado do update');

        $afterSnapshot = (string) $tabResponse->json('components.0.snapshot');
        $data = $this->unwrap($this->returnedData($tabResponse));
        foreach (['mp_access_token', 'mp_webhook_secret'] as $property) {
            $this->assertArrayNotHasKey($property, $data, "Propriedade pública [{$property}] não pode existir no estado.");
        }

        $refresh = $this->refreshLivewire($afterSnapshot)->assertOk();
        $this->assertResponseHasNoSecret($refresh, 'resposta de um re-render puro');

        // A public key NÃO é segredo: continua editável e visível.
        $this->assertStringContainsString('APP_USR-public-key-visible', (string) $tabResponse->json('components.0.snapshot'));
    }

    public function test_typed_secret_is_never_echoed_back_in_state_or_html(): void
    {
        [$snapshot] = $this->openIntegrationsTab();

        $typed = 'APP_USR-DIGITADO-NOVO-TOKEN-5555';
        $response = $this->callLivewire($snapshot, 'saveIntegrations', [$typed, 'whsec_DIGITADO-7777'])->assertOk();

        foreach ([$typed, 'whsec_DIGITADO-7777'] as $secret) {
            $this->assertStringNotContainsString($secret, (string) $response->getContent());
        }
    }

    public function test_mask_shows_at_most_the_last_four_characters(): void
    {
        [, $html] = $this->openIntegrationsTab();

        $this->assertStringContainsString('••••9876', $html);
        $this->assertStringContainsString('••••4321', $html);

        // Nada além dos 4 últimos: nem 5 caracteres finais, nem o prefixo.
        $this->assertStringNotContainsString('N-9876', $html);
        $this->assertStringNotContainsString('P-4321', $html);
        $this->assertStringNotContainsString('APP_USR-1234', $html);
        $this->assertStringNotContainsString('whsec_', $html);
    }

    public function test_short_secrets_are_fully_masked(): void
    {
        $this->tenant->settings = ['payment' => ['mercadopago' => [
            'public_key' => 'PUB',
            'access_token' => EncryptionHelper::encryptIfNeeded('abc123'),
        ]]];
        $this->tenant->save();

        [, $html] = $this->openIntegrationsTab();

        $this->assertStringContainsString('••••', $html);
        $this->assertStringNotContainsString('abc123', $html);
        $this->assertStringNotContainsString('c123', $html);
    }

    // ------------------------------------------------------------------
    // 2) salvar preserva / substitui / limpa
    // ------------------------------------------------------------------

    public function test_saving_with_empty_secret_fields_preserves_stored_credentials(): void
    {
        [$snapshot] = $this->openIntegrationsTab();
        $rawBefore = $this->storedMercadoPago();

        $this->callLivewire($snapshot, 'saveIntegrations', ['', ''], ['mp_public_key' => 'APP_USR-nova-public'])->assertOk();

        $after = $this->storedMercadoPago();
        $this->assertSame('APP_USR-nova-public', $after['public_key']);
        $this->assertSame(self::TOKEN, $this->storedToken());
        $this->assertSame(self::WEBHOOK, $this->storedWebhook());
        $this->assertSame($rawBefore['access_token'], $after['access_token']);
        $this->assertSame($rawBefore['webhook_secret'], $after['webhook_secret']);
    }

    public function test_saving_without_params_also_preserves_stored_credentials(): void
    {
        [$snapshot] = $this->openIntegrationsTab();

        $this->callLivewire($snapshot, 'saveIntegrations')->assertOk();

        $this->assertSame(self::TOKEN, $this->storedToken());
        $this->assertSame(self::WEBHOOK, $this->storedWebhook());
    }

    public function test_saving_a_new_value_replaces_and_stores_it_encrypted(): void
    {
        [$snapshot] = $this->openIntegrationsTab();

        $this->callLivewire($snapshot, 'saveIntegrations', ['APP_USR-NOVO-TOKEN-0001', 'whsec_NOVO-0002'])->assertOk();

        $stored = $this->storedMercadoPago();
        $this->assertStringStartsWith('enc:', (string) $stored['access_token']);
        $this->assertStringStartsWith('enc:', (string) $stored['webhook_secret']);
        $this->assertStringNotContainsString('NOVO-TOKEN-0001', (string) $stored['access_token']);
        $this->assertStringNotContainsString('NOVO-0002', (string) $stored['webhook_secret']);
        $this->assertSame('APP_USR-NOVO-TOKEN-0001', $this->storedToken());
        $this->assertSame('whsec_NOVO-0002', $this->storedWebhook());
    }

    public function test_replacing_only_the_token_keeps_the_webhook_secret(): void
    {
        [$snapshot] = $this->openIntegrationsTab();

        $this->callLivewire($snapshot, 'saveIntegrations', ['APP_USR-SO-TOKEN-0003', ''])->assertOk();

        $this->assertSame('APP_USR-SO-TOKEN-0003', $this->storedToken());
        $this->assertSame(self::WEBHOOK, $this->storedWebhook());
    }

    public function test_explicit_clear_removes_only_the_chosen_credential(): void
    {
        [$snapshot] = $this->openIntegrationsTab();

        $this->callLivewire($snapshot, 'clearWebhookSecret')->assertOk();

        $this->assertNull($this->storedMercadoPago()['webhook_secret'] ?? null);
        $this->assertSame(self::TOKEN, $this->storedToken());

        $this->callLivewire($snapshot, 'clearAccessToken')->assertOk();

        $this->assertNull($this->storedMercadoPago()['access_token'] ?? null);
        $this->assertSame('APP_USR-public-key-visible', $this->storedMercadoPago()['public_key']);
    }

    public function test_oversized_secret_is_rejected_and_changes_nothing(): void
    {
        [$snapshot] = $this->openIntegrationsTab();

        $response = $this->callLivewire($snapshot, 'saveIntegrations', [str_repeat('x', 300), ''])->assertOk();

        $this->assertSame(self::TOKEN, $this->storedToken());
        $this->assertStringNotContainsString(str_repeat('x', 300), (string) $response->getContent());
        // O erro de validação é renderizado (sem ecoar o valor), no padrão <x-form-field>
        // (E4.2): `invalid-feedback` irmão do input, que também recebe `is-invalid`.
        $html = (string) $response->json('components.0.effects.html');
        $this->assertStringContainsString('invalid-feedback', $html);
        $this->assertMatchesRegularExpression('/<input[^>]*id="mp_access_token"[^>]*class="[^"]*\bis-invalid\b/', $html);
    }

    // ------------------------------------------------------------------
    // 3) testMercadoPagoConnection
    // ------------------------------------------------------------------

    public function test_connection_test_uses_the_stored_token_when_the_field_is_empty(): void
    {
        Http::fake(['*' => Http::response([], 200)]);
        [$snapshot] = $this->openIntegrationsTab();

        $response = $this->callLivewire($snapshot, 'testMercadoPagoConnection', [''])->assertOk();

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $r) => $r->hasHeader('Authorization', 'Bearer '.self::TOKEN));
        $this->assertSame('connected', $this->unwrap($this->returnedData($response))['mpConnectionStatus'] ?? null);
        $this->assertResponseHasNoSecret($response, 'resposta do teste de conexão (token salvo)');
    }

    public function test_connection_test_uses_the_typed_token_when_filled(): void
    {
        Http::fake(['*' => Http::response([], 401)]);
        [$snapshot] = $this->openIntegrationsTab();
        $typed = 'APP_USR-DIGITADO-TESTE-4242';

        $response = $this->callLivewire($snapshot, 'testMercadoPagoConnection', [$typed])->assertOk();

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $r) => $r->hasHeader('Authorization', 'Bearer '.$typed));
        $this->assertSame('failed', $this->unwrap($this->returnedData($response))['mpConnectionStatus'] ?? null);
        $this->assertStringNotContainsString($typed, (string) $response->getContent());
        // O teste NÃO persiste a credencial digitada.
        $this->assertSame(self::TOKEN, $this->storedToken());
    }

    public function test_connection_test_exception_does_not_leak_the_token(): void
    {
        Http::fake(function (Request $request) {
            throw new \RuntimeException('boom '.$request->header('Authorization')[0]);
        });
        [$snapshot] = $this->openIntegrationsTab();

        $response = $this->callLivewire($snapshot, 'testMercadoPagoConnection', [''])->assertOk();

        $this->assertSame('failed', $this->unwrap($this->returnedData($response))['mpConnectionStatus'] ?? null);
        $this->assertResponseHasNoSecret($response, 'resposta com exceção no teste de conexão');
        $this->assertNoSecretLeak($this->newLogContents(), 'storage/logs durante exceção');
    }

    public function test_connection_test_without_any_token_reports_missing_credentials(): void
    {
        Http::fake();
        $this->tenant->settings = ['payment' => ['mercadopago' => ['public_key' => 'PUB']]];
        $this->tenant->save();
        [$snapshot] = $this->openIntegrationsTab();

        $response = $this->callLivewire($snapshot, 'testMercadoPagoConnection', [''])->assertOk();

        Http::assertNothingSent();
        $this->assertSame('missing_credentials', $this->unwrap($this->returnedData($response))['mpConnectionStatus'] ?? null);
    }

    // ------------------------------------------------------------------
    // 4) logs
    // ------------------------------------------------------------------

    public function test_logs_never_contain_the_secrets_during_the_whole_flow(): void
    {
        Http::fake(['*' => Http::response([], 200)]);
        [$snapshot] = $this->openIntegrationsTab();

        $this->callLivewire($snapshot, 'testMercadoPagoConnection', [''])->assertOk();
        $this->callLivewire($snapshot, 'saveIntegrations', ['APP_USR-LOGCHECK-1111', ''])->assertOk();

        $log = $this->newLogContents();
        $this->assertNoSecretLeak($log, 'storage/logs');
        $this->assertStringNotContainsString('LOGCHECK-1111', $log);
    }

    // ------------------------------------------------------------------
    // 5) autorização (manageIntegrations)
    // ------------------------------------------------------------------

    public function test_user_without_manage_integrations_neither_loads_nor_changes_credentials(): void
    {
        // Pode gerir métodos de pagamento (abre a página), mas NÃO integrações.
        Gate::before(fn ($user, string $ability) => $ability === 'manageIntegrations' ? false : null);
        Http::fake();

        $pageResponse = $this->get(self::URL)->assertOk();
        $this->assertResponseHasNoSecret($pageResponse, 'HTML sem permissão');
        $this->assertStringNotContainsString('APP_USR-public-key-visible', (string) $pageResponse->getContent());

        $snapshot = $this->snapshotFor((string) $pageResponse->getContent(), self::COMPONENT);
        $before = $this->storedMercadoPago();

        $this->callLivewire($snapshot, 'saveIntegrations', ['APP_USR-HACK-0000', 'whsec_HACK'])->assertForbidden();
        $this->callLivewire($snapshot, 'clearAccessToken')->assertForbidden();
        $this->callLivewire($snapshot, 'clearWebhookSecret')->assertForbidden();
        $this->callLivewire($snapshot, 'testMercadoPagoConnection', ['APP_USR-HACK-0000'])->assertForbidden();
        $this->callLivewire($snapshot, 'savePagarmeIntegrations', ['sk_test_HACK-0000', 'pw_HACK'])->assertForbidden();
        $this->callLivewire($snapshot, 'clearPagarmeSecretKey')->assertForbidden();
        $this->callLivewire($snapshot, 'clearPagarmeWebhookPassword')->assertForbidden();
        $this->callLivewire($snapshot, 'testPagarmeConnection', ['sk_test_HACK-0000'])->assertForbidden();

        Http::assertNothingSent();
        $this->assertSame($before, $this->storedMercadoPago());
        $this->assertSame(self::TOKEN, $this->storedToken());
    }

    public function test_user_without_manage_integrations_does_not_see_the_mask_after_a_refresh(): void
    {
        Gate::before(fn ($user, string $ability) => $ability === 'manageIntegrations' ? false : null);

        $snapshot = $this->snapshotFor((string) $this->get(self::URL)->assertOk()->getContent(), self::COMPONENT);
        $response = $this->refreshLivewire($snapshot)->assertOk();

        $this->assertResponseHasNoSecret($response, 'refresh sem permissão');
        $this->assertStringNotContainsString('••••', (string) $response->getContent());
    }

    // ------------------------------------------------------------------
    // Pagar.me — write-only, ao lado do Mercado Pago
    // ------------------------------------------------------------------

    public function test_pagarme_secrets_stay_out_of_html_snapshot_and_state(): void
    {
        $this->storePagarme();

        $pageResponse = $this->get(self::URL)->assertOk();
        $this->assertNoPagarmeSecretLeak((string) $pageResponse->getContent(), 'HTML inicial');

        [$snapshot, $html] = $this->openIntegrationsTab();
        $this->assertNoPagarmeSecretLeak($snapshot, 'snapshot da aba');
        $this->assertNoPagarmeSecretLeak($html, 'HTML da aba');
        $this->assertStringContainsString(self::PAGARME_PUBLIC, $snapshot);
        $this->assertStringContainsString('••••k9z1', $html);
        $this->assertStringContainsString('••••m4q8', $html);
        $this->assertStringNotContainsString('secret_k9', $html);
        $this->assertStringNotContainsString('webhook-m', $html);
        $this->assertStringNotContainsString('sk_test_', $html);
        $this->assertStringNotContainsString('senha-', $html);

        $data = $this->unwrap(json_decode($snapshot, true)['data'] ?? []);
        foreach (['pagarme_secret_key', 'pagarme_webhook_password'] as $property) {
            $this->assertArrayNotHasKey($property, $data, "Propriedade pública [{$property}] não pode existir no estado.");
        }
    }

    public function test_pagarme_short_secrets_are_fully_masked(): void
    {
        $settings = $this->tenant->settings;
        data_set($settings, 'payment.pagarme', [
            'public_key' => 'pk_short',
            'secret_key' => EncryptionHelper::encryptIfNeeded('abc123'),
            'webhook_password' => EncryptionHelper::encryptIfNeeded('xy'),
        ]);
        $this->tenant->settings = $settings;
        $this->tenant->save();

        [, $html] = $this->openIntegrationsTab();

        $this->assertStringContainsString('••••', $html);
        $this->assertStringNotContainsString('abc123', $html);
        $this->assertStringNotContainsString('c123', $html);
        $this->assertStringNotContainsString('••••xy', $html);
    }

    public function test_saving_pagarme_with_empty_secrets_preserves_them_and_drops_extra_keys(): void
    {
        $this->storePagarme(['extra' => 'lixo']);
        $rawBefore = $this->storedPagarme();
        $mpBefore = $this->storedMercadoPago();
        [$snapshot] = $this->openIntegrationsTab();

        $this->callLivewire($snapshot, 'savePagarmeIntegrations', ['', ''], [
            'pagarme_public_key' => 'pk_test_nova',
        ])->assertOk();

        $after = $this->storedPagarme();
        $keys = array_keys($after);
        sort($keys);
        $this->assertSame(['public_key', 'secret_key', 'webhook_password'], $keys);
        $this->assertSame('pk_test_nova', $after['public_key']);
        $this->assertSame(self::PAGARME_SECRET, $this->storedPagarmeSecret());
        $this->assertSame(self::PAGARME_PASSWORD, $this->storedPagarmePassword());
        $this->assertSame($rawBefore['secret_key'], $after['secret_key']);
        $this->assertSame($rawBefore['webhook_password'], $after['webhook_password']);
        $this->assertArrayNotHasKey('extra', $after);
        $this->assertSame($mpBefore, $this->storedMercadoPago());
        $this->assertSame('fica', data_get(Tenant::query()->findOrFail($this->tenant->id)->settings, 'payment.note'));
        $this->assertNotContains('quitanda', $after);
    }

    public function test_saving_pagarme_without_params_preserves_secrets_and_mercado_pago(): void
    {
        $this->storePagarme();
        $mpBefore = $this->storedMercadoPago();
        [$snapshot] = $this->openIntegrationsTab();

        $this->callLivewire($snapshot, 'savePagarmeIntegrations')->assertOk();

        $this->assertSame(self::PAGARME_SECRET, $this->storedPagarmeSecret());
        $this->assertSame(self::PAGARME_PASSWORD, $this->storedPagarmePassword());
        $this->assertSame($mpBefore, $this->storedMercadoPago());
    }

    public function test_saving_a_new_pagarme_secret_replaces_only_that_value_and_keeps_mercado_pago(): void
    {
        $this->storePagarme();
        $mpBefore = $this->storedMercadoPago();
        [$snapshot] = $this->openIntegrationsTab();

        $this->callLivewire($snapshot, 'savePagarmeIntegrations', ['sk_test_NOVA-SECRET-0001', ''])->assertOk();

        $stored = $this->storedPagarme();
        $this->assertStringStartsWith('enc:', (string) $stored['secret_key']);
        $this->assertStringNotContainsString('NOVA-SECRET-0001', (string) $stored['secret_key']);
        $this->assertSame('sk_test_NOVA-SECRET-0001', $this->storedPagarmeSecret());
        $this->assertSame(self::PAGARME_PASSWORD, $this->storedPagarmePassword());
        $this->assertSame($mpBefore, $this->storedMercadoPago());
        $this->assertSame(self::TOKEN, $this->storedToken());
    }

    public function test_typed_pagarme_secret_is_never_echoed_back(): void
    {
        $this->storePagarme();
        [$snapshot] = $this->openIntegrationsTab();

        $typed = 'sk_test_DIGITADO-NOVO-5555';
        $password = 'senha-DIGITADA-7777';
        $response = $this->callLivewire($snapshot, 'savePagarmeIntegrations', [$typed, $password])->assertOk();

        foreach ([$typed, $password] as $secret) {
            $this->assertStringNotContainsString($secret, (string) $response->getContent());
        }
    }

    public function test_clearing_one_pagarme_credential_leaves_the_other_and_mercado_pago(): void
    {
        $this->storePagarme();
        $mpBefore = $this->storedMercadoPago();
        [$snapshot] = $this->openIntegrationsTab();

        $this->callLivewire($snapshot, 'clearPagarmeWebhookPassword')->assertOk();

        $this->assertNull($this->storedPagarme()['webhook_password'] ?? null);
        $this->assertSame(self::PAGARME_SECRET, $this->storedPagarmeSecret());
        $this->assertSame(self::PAGARME_PUBLIC, $this->storedPagarme()['public_key']);

        $this->callLivewire($snapshot, 'clearPagarmeSecretKey')->assertOk();

        $this->assertNull($this->storedPagarme()['secret_key'] ?? null);
        $this->assertSame(self::PAGARME_PUBLIC, $this->storedPagarme()['public_key']);
        $this->assertSame($mpBefore, $this->storedMercadoPago());
    }

    public function test_oversized_pagarme_secret_is_rejected_and_changes_nothing(): void
    {
        $this->storePagarme(['extra' => 'lixo']);
        $before = $this->storedPagarme();
        [$snapshot] = $this->openIntegrationsTab();

        $response = $this->callLivewire($snapshot, 'savePagarmeIntegrations', [str_repeat('x', 300), ''])->assertOk();

        $this->assertSame($before, $this->storedPagarme());
        $this->assertStringNotContainsString(str_repeat('x', 300), (string) $response->getContent());
        $html = (string) $response->json('components.0.effects.html');
        $this->assertStringContainsString('invalid-feedback', $html);
        $this->assertMatchesRegularExpression('/<input[^>]*id="pagarme_secret_key"[^>]*class="[^"]*\bis-invalid\b/', $html);
    }

    public function test_save_methods_does_not_touch_the_pagarme_block(): void
    {
        $this->storePagarme(['extra' => 'lixo']);
        $before = $this->storedPagarme();
        $mpBefore = $this->storedMercadoPago();
        $snapshot = $this->snapshotFor((string) $this->get(self::URL)->assertOk()->getContent(), self::COMPONENT);

        $this->callLivewire($snapshot, 'saveMethods')->assertOk();

        $this->assertSame($before, $this->storedPagarme());
        $this->assertSame($mpBefore, $this->storedMercadoPago());
        $this->assertSame('fica', data_get(Tenant::query()->findOrFail($this->tenant->id)->settings, 'payment.note'));
    }

    public function test_saving_mercado_pago_does_not_drop_the_pagarme_block(): void
    {
        $this->storePagarme(['extra' => 'lixo']);
        $before = $this->storedPagarme();
        [$snapshot] = $this->openIntegrationsTab();

        $this->callLivewire($snapshot, 'saveIntegrations', ['', ''])->assertOk();

        $this->assertSame($before, $this->storedPagarme());
        $this->assertSame(self::TOKEN, $this->storedToken());
        $this->assertSame(self::WEBHOOK, $this->storedWebhook());
    }

    public function test_pagarme_connection_test_uses_the_stored_secret_and_does_not_create_an_order(): void
    {
        Http::fake(['api.pagar.me/*' => Http::response(['data' => []], 200)]);
        $this->storePagarme();
        $orders = Order::query()->count();
        $payments = Payment::query()->count();
        [$snapshot] = $this->openIntegrationsTab();

        $response = $this->callLivewire($snapshot, 'testPagarmeConnection', [''])->assertOk();

        Http::assertSentCount(1);
        Http::assertSent(function (Request $request) {
            $query = [];
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

            return $request->method() === 'GET'
                && parse_url($request->url(), PHP_URL_HOST) === 'api.pagar.me'
                && parse_url($request->url(), PHP_URL_PATH) === '/core/v5/orders'
                && ($query['page'] ?? null) == 1
                && ($query['size'] ?? null) == 1
                && $request->hasHeader('Authorization', 'Basic '.base64_encode(self::PAGARME_SECRET.':'));
        });
        Http::assertNotSent(fn (Request $request) => $request->method() === 'POST');
        $this->assertSame($orders, Order::query()->count());
        $this->assertSame($payments, Payment::query()->count());
        $this->assertSame('connected', $this->unwrap($this->returnedData($response))['pagarmeConnectionStatus'] ?? null);
        $html = (string) $response->json('components.0.effects.html');
        $this->assertStringContainsString('Conectado', $html);
        $this->assertStringNotContainsString('Não verificado', $html);
        $this->assertStringNotContainsString('Falha na conexão', $html);
        $this->assertNoPagarmeSecretLeak((string) $response->getContent(), 'resposta do teste de conexão');
        $this->assertSame(self::PAGARME_SECRET, $this->storedPagarmeSecret());
    }

    public function test_pagarme_connection_test_uses_the_typed_secret_without_persisting_it(): void
    {
        Http::fake(['api.pagar.me/*' => Http::response([], 401)]);
        $this->storePagarme();
        [$snapshot] = $this->openIntegrationsTab();
        $typed = 'sk_test_DIGITADO-TESTE-4242';

        $response = $this->callLivewire($snapshot, 'testPagarmeConnection', [$typed])->assertOk();

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request) => $request->method() === 'GET'
            && $request->hasHeader('Authorization', 'Basic '.base64_encode($typed.':')));
        Http::assertNotSent(fn (Request $request) => $request->method() === 'POST');
        $this->assertSame('failed', $this->unwrap($this->returnedData($response))['pagarmeConnectionStatus'] ?? null);
        $html = (string) $response->json('components.0.effects.html');
        $this->assertStringContainsString('Falha na conexão', $html);
        $this->assertStringNotContainsString('Não verificado', $html);
        $this->assertStringNotContainsString($typed, (string) $response->getContent());
        $this->assertSame(self::PAGARME_SECRET, $this->storedPagarmeSecret());
    }

    public function test_pagarme_connection_exception_does_not_leak_the_secret(): void
    {
        Http::fake(function (Request $request) {
            throw new \RuntimeException('boom '.($request->header('Authorization')[0] ?? ''));
        });
        $this->storePagarme();
        [$snapshot] = $this->openIntegrationsTab();

        $response = $this->callLivewire($snapshot, 'testPagarmeConnection', [''])->assertOk();

        $this->assertSame('failed', $this->unwrap($this->returnedData($response))['pagarmeConnectionStatus'] ?? null);
        $this->assertNoPagarmeSecretLeak((string) $response->getContent(), 'resposta com exceção no teste');
        $this->assertStringNotContainsString('boom', (string) $response->getContent());
        $this->assertNoPagarmeSecretLeak($this->newLogContents(), 'storage/logs durante exceção do Pagar.me');
    }

    public function test_pagarme_connection_without_credentials_discards_the_status_and_sends_nothing(): void
    {
        Http::fake();
        $this->tenant->settings = ['payment' => ['pagarme' => ['public_key' => 'pk_only'], 'mercadopago' => [
            'public_key' => 'APP_USR-public-key-visible',
            'access_token' => EncryptionHelper::encryptIfNeeded(self::TOKEN),
            'webhook_secret' => EncryptionHelper::encryptIfNeeded(self::WEBHOOK),
        ]]];
        $this->tenant->save();
        [$snapshot] = $this->openIntegrationsTab();

        $response = $this->callLivewire($snapshot, 'testPagarmeConnection', [''])->assertOk();

        Http::assertNothingSent();
        $this->assertNull($this->unwrap($this->returnedData($response))['pagarmeConnectionStatus'] ?? null);
        $html = (string) $response->json('components.0.effects.html');
        $this->assertStringContainsString('Não configurado', $html);
        $this->assertStringNotContainsString('Não verificado', $html);
        $this->assertStringNotContainsString('Conectado', $html);
        $this->assertStringNotContainsString('Falha na conexão', $html);
    }

    public function test_integration_badges_omit_unverified_when_credentials_are_saved(): void
    {
        $this->storePagarme();
        [, $html] = $this->openIntegrationsTab();

        $this->assertStringNotContainsString('Não verificado', $html);
        $this->assertStringNotContainsString('Conectado', $html);
        $this->assertStringNotContainsString('Falha na conexão', $html);
        $this->assertStringNotContainsString('Não configurado', $html);
        $this->assertStringContainsString('Em breve', $html);
        $this->assertStringContainsString('Stripe', $html);
        $this->assertStringContainsString('PagSeguro', $html);
    }

    public function test_pagarme_without_credentials_shows_not_configured_and_mercado_pago_has_no_unverified_badge(): void
    {
        [, $html] = $this->openIntegrationsTab();

        $this->assertStringNotContainsString('Não verificado', $html);
        $this->assertStringContainsString('Não configurado', $html);
        $this->assertSame(1, substr_count($html, 'Não configurado'));
    }

    public function test_reopening_the_component_does_not_restore_connection_badges(): void
    {
        Http::fake(['*' => Http::response([], 200)]);
        $this->storePagarme();
        [$snapshot] = $this->openIntegrationsTab();

        $tested = $this->callLivewire($snapshot, 'testPagarmeConnection', [''])->assertOk();
        $this->assertStringContainsString('Conectado', (string) $tested->json('components.0.effects.html'));

        $mp = $this->callLivewire((string) $tested->json('components.0.snapshot'), 'testMercadoPagoConnection', [''])->assertOk();
        $this->assertSame(2, substr_count((string) $mp->json('components.0.effects.html'), 'Conectado'));

        $page = $this->get(self::URL)->assertOk()->getContent();
        $fresh = $this->snapshotFor((string) $page, self::COMPONENT);
        $reopened = $this->callLivewire($fresh, 'setTab', ['integrations'])->assertOk();
        $html = (string) $reopened->json('components.0.effects.html');
        $data = $this->unwrap($this->returnedData($reopened));

        $this->assertStringNotContainsString('Não verificado', $html);
        $this->assertStringNotContainsString('Conectado', $html);
        $this->assertStringNotContainsString('Falha na conexão', $html);
        $this->assertStringNotContainsString('Não configurado', $html);
        $this->assertNull($data['mpConnectionStatus'] ?? null);
        $this->assertNull($data['pagarmeConnectionStatus'] ?? null);
    }

    public function test_saving_or_clearing_pagarme_credentials_clears_the_connection_badge(): void
    {
        Http::fake(['api.pagar.me/*' => Http::response([], 200)]);
        $this->storePagarme();
        [$snapshot] = $this->openIntegrationsTab();
        $connected = (string) $this->callLivewire($snapshot, 'testPagarmeConnection', [''])->assertOk()->json('components.0.snapshot');

        $saved = $this->callLivewire($connected, 'savePagarmeIntegrations', ['sk_test_TROCADA-SECRET-1111', ''])->assertOk();
        $savedHtml = (string) $saved->json('components.0.effects.html');
        $this->assertNull($this->unwrap($this->returnedData($saved))['pagarmeConnectionStatus'] ?? null);
        $this->assertStringNotContainsString('Conectado', $savedHtml);
        $this->assertStringNotContainsString('Falha na conexão', $savedHtml);
        $this->assertStringNotContainsString('Não verificado', $savedHtml);
        $this->assertStringNotContainsString('Não configurado', $savedHtml);

        $again = (string) $this->callLivewire(
            (string) $saved->json('components.0.snapshot'),
            'testPagarmeConnection',
            [''],
        )->assertOk()->json('components.0.snapshot');

        $cleared = $this->callLivewire($again, 'clearPagarmeSecretKey')->assertOk();
        $clearedHtml = (string) $cleared->json('components.0.effects.html');
        $this->assertNull($this->unwrap($this->returnedData($cleared))['pagarmeConnectionStatus'] ?? null);
        $this->assertStringNotContainsString('Conectado', $clearedHtml);
        $this->assertStringNotContainsString('Falha na conexão', $clearedHtml);
        $this->assertStringNotContainsString('Não verificado', $clearedHtml);
        $this->assertStringContainsString('Não configurado', $clearedHtml);
    }

    public function test_mercado_pago_save_and_clear_also_clear_its_connection_badge(): void
    {
        Http::fake(['*' => Http::response([], 401)]);
        [$snapshot] = $this->openIntegrationsTab();
        $failed = $this->callLivewire($snapshot, 'testMercadoPagoConnection', [''])->assertOk();
        $this->assertStringContainsString('Falha na conexão', (string) $failed->json('components.0.effects.html'));

        $saved = $this->callLivewire((string) $failed->json('components.0.snapshot'), 'saveIntegrations', ['', ''])->assertOk();
        $this->assertNull($this->unwrap($this->returnedData($saved))['mpConnectionStatus'] ?? null);
        $this->assertStringNotContainsString('Falha na conexão', (string) $saved->json('components.0.effects.html'));
        $this->assertStringNotContainsString('Não verificado', (string) $saved->json('components.0.effects.html'));
        $this->assertStringNotContainsString('Conectado', (string) $saved->json('components.0.effects.html'));
    }

    public function test_pagarme_webhook_url_appears_only_on_public_https_and_names_quitanda(): void
    {
        $this->storePagarme();
        config(['app.url' => 'http://localhost']);
        [, $local] = $this->openIntegrationsTab();

        $this->assertStringNotContainsString('/webhooks/pagarme/', $local);
        $this->assertStringContainsString('<code>quitanda</code>', $local);
        foreach ([
            'order.paid', 'order.payment_failed', 'order.canceled',
            'charge.paid', 'charge.pending', 'charge.payment_failed', 'charge.refunded',
            'Configurações',
        ] as $text) {
            $this->assertStringContainsString($text, $local, $text);
        }
        $this->assertNoPagarmeSecretLeak($local, 'passo a passo local');

        config(['app.url' => 'https://app.quitanda.app']);
        [, $public] = $this->openIntegrationsTab();
        $expected = 'https://app.quitanda.app/webhooks/pagarme/'.$this->tenant->id;
        $this->assertStringContainsString('value="'.$expected.'"', $public);
        $this->assertStringContainsString('<code>quitanda</code>', $public);
        $this->assertNoPagarmeSecretLeak($public, 'passo a passo público');

        $block = $this->storedPagarme();
        $this->assertNotSame('quitanda', $block['public_key'] ?? null);
        $this->assertNotSame('quitanda', $this->storedPagarmeSecret());
        $this->assertNotSame('quitanda', $this->storedPagarmePassword());
    }

    public function test_user_without_manage_integrations_does_not_see_pagarme_secrets(): void
    {
        $this->storePagarme();
        $before = $this->storedPagarme();
        Gate::before(fn ($user, string $ability) => $ability === 'manageIntegrations' ? false : null);
        Http::fake();

        $page = (string) $this->get(self::URL)->assertOk()->getContent();
        $this->assertNoPagarmeSecretLeak($page, 'HTML sem permissão');
        $this->assertStringNotContainsString(self::PAGARME_PUBLIC, $page);
        $this->assertStringNotContainsString('••••k9z1', $page);
        $this->assertStringNotContainsString('<code>quitanda</code>', $page);

        $snapshot = $this->snapshotFor($page, self::COMPONENT);
        $forced = $this->callLivewire($snapshot, 'setTab', ['integrations'])->assertOk();
        $html = (string) $forced->json('components.0.effects.html');
        $this->assertStringNotContainsString(self::PAGARME_PUBLIC, $html);
        $this->assertStringNotContainsString('••••', $html);
        $this->assertStringNotContainsString('testPagarmeConnection', $html);
        $this->assertStringNotContainsString('/webhooks/pagarme/', $html);
        $this->assertNoPagarmeSecretLeak((string) $forced->getContent(), 'aba forçada sem permissão');

        $this->assertSame($before, $this->storedPagarme());
        Http::assertNothingSent();
    }

    public function test_pagarme_flow_does_not_write_secrets_to_the_log(): void
    {
        Http::fake(['api.pagar.me/*' => Http::response([], 200)]);
        $this->storePagarme();
        [$snapshot] = $this->openIntegrationsTab();

        $this->callLivewire($snapshot, 'testPagarmeConnection', [''])->assertOk();
        $this->callLivewire($snapshot, 'savePagarmeIntegrations', ['sk_test_LOGCHECK-1111', ''])->assertOk();

        $log = $this->newLogContents();
        $this->assertNoPagarmeSecretLeak($log, 'storage/logs');
        $this->assertStringNotContainsString('LOGCHECK-1111', $log);
        $this->assertSame(0, Order::query()->count());
    }
}
