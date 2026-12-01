<?php

namespace Tests\Feature\Payments;

use App\Contracts\CancelsPayments;
use App\Contracts\PaymentCancellation;
use App\Contracts\ReportsMissingPayments;
use App\Contracts\ValidatesPaymentIds;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Gateways\PagarmeGateway;
use App\Gateways\PaymentGatewayManager;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Tenant;
use App\Support\EncryptionHelper;
use App\Support\PixExpiration;
use App\Support\PixQr;
use App\Support\PixWindow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PagarmeGatewayTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'sk_test_segredo_pagarme_x9';

    private const PUBLIC = 'pk_test_publica';

    private PagarmeGateway $gateway;

    private Tenant $tenant;

    private int $sequence = 0;

    protected function setUp(): void
    {
        parent::setUp();
        PixExpiration::resetNotice();

        $this->gateway = new PagarmeGateway;
        $this->tenant = Tenant::factory()->create([
            'settings' => [
                'payment' => [
                    'pagarme' => [
                        'public_key' => self::PUBLIC,
                        'secret_key' => EncryptionHelper::encryptIfNeeded(self::SECRET),
                    ],
                ],
            ],
        ]);
    }

    public function test_pagarme_is_registered_beside_mercado_pago(): void
    {
        $manager = app(PaymentGatewayManager::class);

        $this->assertInstanceOf(PagarmeGateway::class, $manager->forProvider('pagarme'));
        $this->assertSame('pagarme', $manager->forProvider('pagarme')->key());
        $this->assertSame($manager->forProvider('pagarme'), $manager->forProvider('pagarme'));
        $this->assertInstanceOf(PagarmeGateway::class, $manager->forMethod(PaymentMethod::PAGARME_PIX, $this->tenant));
        $this->assertInstanceOf(PagarmeGateway::class, $manager->forMethod(PaymentMethod::PAGARME_CREDIT_CARD, $this->tenant));
        $this->assertInstanceOf(CancelsPayments::class, $manager->forProvider('pagarme'));
        $this->assertInstanceOf(ReportsMissingPayments::class, $manager->forProvider('pagarme'));
        $this->assertInstanceOf(ValidatesPaymentIds::class, $manager->forProvider('pagarme'));
    }

    public function test_is_configured_requires_a_public_key_and_a_decryptable_secret(): void
    {
        $this->assertTrue($this->gateway->isConfigured($this->tenant));

        $this->assertFalse($this->gateway->isConfigured(Tenant::factory()->create(['settings' => []])));
        $this->assertFalse($this->gateway->isConfigured($this->tenantWith('   ', self::SECRET)));
        $this->assertFalse($this->gateway->isConfigured($this->tenantWith(self::PUBLIC, null)));
        $this->assertFalse($this->gateway->isConfigured($this->tenantWith(self::PUBLIC, 'enc:nao-decifra')));
    }

    public function test_checkout_payload_exposes_the_public_key_and_never_the_secret(): void
    {
        $pix = $this->gateway->checkoutPayload($this->tenant, PaymentMethod::PAGARME_PIX, 2599, 'https://loja.test/pagar');
        $card = $this->gateway->checkoutPayload($this->tenant, PaymentMethod::PAGARME_CREDIT_CARD, 2599, 'https://loja.test/pagar');

        $this->assertSame([
            'provider' => 'pagarme',
            'publicKey' => self::PUBLIC,
            'flow' => 'direct',
            'amount' => 25.99,
            'processPaymentUrl' => 'https://loja.test/pagar',
            'pixExpirationSeconds' => PixExpiration::seconds(),
            'pixWindowSeconds' => PixWindow::seconds(),
        ], $pix);
        $this->assertSame('card', $card['flow']);
        $this->assertNull($card['pixExpirationSeconds']);
        $this->assertNull($card['pixWindowSeconds']);
        $this->assertStringNotContainsString(self::SECRET, (string) json_encode([$pix, $card]));
    }

    public function test_pix_posts_the_order_total_the_document_and_the_expiration_and_returns_the_qr(): void
    {
        config(['services.mercadopago.pix_expiration' => 'PT45M']);
        PixExpiration::resetNotice();

        $order = $this->order();
        $item = $this->item($order, 'Brigadeiro', 2599, 1);
        $emv = '00020126580014br.gov.bcb.pix0114pagarme-teste';
        Http::fake(['api.pagar.me/*' => Http::response($this->paidBody('pending', 'pending', $emv), 200)]);

        $before = $order->only(['total_cents', 'customer_document', 'meta']);
        $result = $this->gateway->createPayment($this->tenant, $order, $this->pixData([
            'amount' => 1,
            'customer_document' => '11111111111',
        ]));

        $this->assertTrue($result->success);
        $this->assertSame('or_test_1', $result->paymentId);
        $this->assertSame('pending', $result->status);
        $this->assertFalse($result->isApproved());
        $this->assertSame($emv, $result->meta['point_of_interaction']['transaction_data']['qr_code']);
        $this->assertSame(PixQr::base64($emv), $result->meta['point_of_interaction']['transaction_data']['qr_code_base64']);
        $this->assertStringStartsWith('iVBORw0KGgo', $result->meta['point_of_interaction']['transaction_data']['qr_code_base64']);
        $this->assertStringNotContainsString('qrcode.png', (string) json_encode($result->meta));
        $this->assertSame(0, Payment::query()->count());
        $this->assertSame($before, $order->fresh()->only(['total_cents', 'customer_document', 'meta']));

        $body = $this->posted();
        $this->assertSame($order->id, $body['code']);
        $this->assertSame('39053344705', $body['customer']['document']);
        $this->assertSame([
            'name' => 'Maria da Silva',
            'email' => 'maria@example.com',
            'type' => 'individual',
            'document' => '39053344705',
            'phones' => [
                'mobile_phone' => [
                    'country_code' => '55',
                    'area_code' => '11',
                    'number' => '987654321',
                ],
            ],
        ], $body['customer']);
        $this->assertSame([[
            'amount' => 2599,
            'description' => 'Brigadeiro',
            'quantity' => 1,
            'code' => $item->id,
        ]], $body['items']);
        $this->assertSame([[
            'payment_method' => 'pix',
            'amount' => 2599,
            'pix' => ['expires_in' => 2700],
        ]], $body['payments']);
        $this->assertArrayNotHasKey('notification_url', $body);
        $this->assertStringNotContainsString(self::SECRET, (string) json_encode($body));

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request) => $request->method() === 'POST'
            && $request->url() === 'https://api.pagar.me/core/v5/orders'
            && $request->hasHeader('Authorization', 'Basic '.base64_encode(self::SECRET.':'))
            && $request->hasHeader('Idempotency-Key', 'chave-da-tentativa')
            && ! str_contains($request->url(), 'qrcode'));
    }

    public function test_a_landline_is_sent_as_home_phone_and_an_invalid_phone_is_omitted(): void
    {
        Http::fake(['api.pagar.me/*' => Http::response($this->paidBody('pending', 'pending', '000201'), 200)]);
        $landline = $this->order(['customer_phone' => '(11) 3333-4444']);
        $this->item($landline, 'Brigadeiro', 2599, 1);

        $this->gateway->createPayment($this->tenant, $landline, $this->pixData());

        $this->assertSame([
            'country_code' => '55',
            'area_code' => '11',
            'number' => '33334444',
        ], $this->posted()['customer']['phones']['home_phone']);

        Http::fake(['api.pagar.me/*' => Http::response($this->paidBody('pending', 'pending', '000201'), 200)]);
        $blank = $this->order(['customer_phone' => '']);
        $this->item($blank, 'Brigadeiro', 2599, 1);

        $this->gateway->createPayment($this->tenant, $blank, $this->pixData());

        $this->assertArrayNotHasKey('phones', $this->posted()['customer']);
    }

    public function test_fee_and_discount_keep_the_charged_amount_on_the_order_total(): void
    {
        $order = $this->order([
            'subtotal_cents' => 5000,
            'discount_cents' => 200,
            'delivery_fee_cents' => 500,
            'total_cents' => 5300,
        ]);
        $this->item($order, 'Brigadeiro', 1500, 2);
        $this->item($order, 'Bolo', 2000, 1);
        Http::fake(['api.pagar.me/*' => Http::response($this->paidBody('pending', 'pending', '000201'), 200)]);

        $this->gateway->createPayment($this->tenant, $order, $this->pixData());

        $body = $this->posted();
        $sum = 0;
        foreach ($body['items'] as $item) {
            $sum += $item['amount'] * $item['quantity'];
        }

        $this->assertSame(5300, $sum);
        $this->assertSame(5300, $body['payments'][0]['amount']);
        $this->assertEqualsCanonicalizing(['Brigadeiro', 'Bolo'], array_column($body['items'], 'description'));
    }

    public function test_card_charges_only_with_a_token_and_installment_one(): void
    {
        $order = $this->order(['total_cents' => 5000, 'subtotal_cents' => 5000]);
        $this->item($order, 'Bolo', 5000, 1);
        $token = 'token_card_nao_persistir';
        Http::fake(['api.pagar.me/*' => Http::response($this->paidBody('paid', 'paid'), 200)]);

        $result = $this->gateway->createPayment($this->tenant, $order, $this->cardData([
            'card_token' => $token,
            'formData' => ['card_token' => $token, 'installments' => 6],
        ]));

        $this->assertTrue($result->isApproved());
        $this->assertSame(PaymentStatus::PAID, $result->gatewayStatus()?->toPaymentStatus());
        $this->assertSame([
            'payment_method' => 'credit_card',
            'amount' => 5000,
            'credit_card' => ['installments' => 1, 'card_token' => $token],
        ], $this->posted()['payments'][0]);
        $this->assertStringNotContainsString($token, (string) json_encode($result->meta));
        $this->assertSame(0, Payment::query()->count());
    }

    #[DataProvider('rawCardFields')]
    public function test_raw_card_data_fails_without_http(string $key, string $value): void
    {
        Http::fake(['api.pagar.me/*' => Http::response($this->paidBody('paid', 'paid'), 200)]);
        $order = $this->order();
        $this->item($order, 'Bolo', 2599, 1);

        $result = $this->gateway->createPayment($this->tenant, $order, $this->cardData([
            'formData' => ['card_token' => 'tok_1', $key => $value],
        ]));

        $this->assertFalse($result->success);
        $this->assertFalse($result->isApproved());
        Http::assertNothingSent();
    }

    public function test_a_nested_card_number_fails_without_http(): void
    {
        Http::fake();
        $order = $this->order();
        $this->item($order, 'Bolo', 2599, 1);

        $result = $this->gateway->createPayment($this->tenant, $order, $this->cardData([
            'formData' => ['card' => ['number' => '4111111111111111', 'cvv' => '123']],
        ]));

        $this->assertFalse($result->success);
        Http::assertNothingSent();
    }

    public function test_card_without_a_token_fails_without_http(): void
    {
        Http::fake();
        $order = $this->order();
        $this->item($order, 'Bolo', 2599, 1);

        $result = $this->gateway->createPayment($this->tenant, $order, $this->cardData(['formData' => []]));

        $this->assertFalse($result->success);
        $this->assertSame('missing_card_token', $result->meta['error']);
        Http::assertNothingSent();
    }

    public function test_pix_without_a_document_fails_without_http(): void
    {
        Http::fake();
        $order = $this->order(['customer_document' => null]);
        $this->item($order, 'Bolo', 2599, 1);

        $result = $this->gateway->createPayment($this->tenant, $order, $this->pixData());

        $this->assertFalse($result->success);
        $this->assertSame('missing_document', $result->meta['error']);
        Http::assertNothingSent();
    }

    public function test_create_payment_without_credentials_does_not_call_the_api(): void
    {
        Http::fake();
        $tenant = Tenant::factory()->create(['settings' => []]);
        $order = $this->order(['tenant_id' => $tenant->id]);
        $this->item($order, 'Bolo', 2599, 1);

        $result = $this->gateway->createPayment($tenant, $order, $this->pixData());

        $this->assertFalse($result->success);
        Http::assertNothingSent();
    }

    #[DataProvider('statusPairs')]
    public function test_paid_requires_order_and_charge_and_conflict_or_unknown_do_not_pay(
        string $orderStatus,
        ?string $chargeStatus,
        string $expected,
        bool $approved,
        ?string $note,
    ): void {
        Http::fake(['api.pagar.me/*' => Http::response($this->paidBody($orderStatus, $chargeStatus), 200)]);
        $order = $this->order();
        $this->item($order, 'Bolo', 2599, 1);

        $result = $this->gateway->createPayment($this->tenant, $order, $this->pixData());

        $this->assertTrue($result->success);
        $this->assertSame($expected, $result->status);
        $this->assertSame($approved, $result->isApproved());
        $this->assertSame($note, $result->meta['gateway_details']['note'] ?? null);

        if ($approved) {
            $this->assertSame(PaymentStatus::PAID, $result->gatewayStatus()?->toPaymentStatus());
        } else {
            $this->assertNotSame(PaymentStatus::PAID, $result->gatewayStatus()?->toPaymentStatus());
        }

        if ($expected === 'rejected') {
            $this->assertTrue($result->isDeclined());
            $this->assertArrayNotHasKey('reason', $result->meta);
        }
    }

    public function test_a_failed_order_in_an_error_response_is_a_decline_not_a_transport_error(): void
    {
        Http::fake(['api.pagar.me/*' => Http::response($this->paidBody('failed', 'failed'), 422)]);
        $order = $this->order();
        $this->item($order, 'Bolo', 2599, 1);

        $result = $this->gateway->createPayment($this->tenant, $order, $this->cardData());

        $this->assertTrue($result->success);
        $this->assertTrue($result->isDeclined());
        $this->assertFalse($result->isApproved());
        $this->assertSame('or_test_1', $result->paymentId);
    }

    public function test_an_unreachable_response_does_not_pay(): void
    {
        Http::fake(['api.pagar.me/*' => Http::response(['message' => 'erro'], 500)]);
        $order = $this->order();
        $this->item($order, 'Bolo', 2599, 1);

        $result = $this->gateway->createPayment($this->tenant, $order, $this->pixData());

        $this->assertFalse($result->success);
        $this->assertFalse($result->isApproved());
        $this->assertSame(500, $result->errorCode);
    }

    public function test_a_connection_failure_does_not_pay(): void
    {
        Http::fake(fn () => throw new ConnectionException('sem rede'));
        $order = $this->order();
        $this->item($order, 'Bolo', 2599, 1);

        $result = $this->gateway->createPayment($this->tenant, $order, $this->pixData());

        $this->assertFalse($result->success);
        $this->assertSame('unreachable', $result->meta['reason']);
    }

    public function test_connection_lists_orders_and_does_not_create_one(): void
    {
        Http::fake(['api.pagar.me/*' => Http::response(['data' => []], 200)]);

        $this->assertTrue($this->gateway->testConnection($this->tenant));

        Http::assertSent(function (Request $request) {
            $query = [];
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

            return $request->method() === 'GET'
                && parse_url($request->url(), PHP_URL_HOST) === 'api.pagar.me'
                && parse_url($request->url(), PHP_URL_PATH) === '/core/v5/orders'
                && ($query['page'] ?? null) == 1
                && ($query['size'] ?? null) == 1
                && $request->hasHeader('Authorization', 'Basic '.base64_encode(self::SECRET.':'));
        });
        Http::assertNotSent(fn (Request $request) => $request->method() === 'POST');
    }

    public function test_test_and_live_secret_keys_use_the_same_host(): void
    {
        Http::fake(['api.pagar.me/*' => Http::response(['data' => []], 200)]);

        $this->gateway->testConnection($this->tenantWith(self::PUBLIC, 'sk_test_outra'));
        $this->gateway->testConnection($this->tenantWith(self::PUBLIC, 'sk_live_outra'));

        $hosts = [];
        Http::assertSent(function (Request $request) use (&$hosts) {
            $hosts[] = parse_url($request->url(), PHP_URL_SCHEME).'://'.parse_url($request->url(), PHP_URL_HOST).parse_url($request->url(), PHP_URL_PATH);
            $this->assertSame('GET', $request->method());

            return true;
        });

        $this->assertSame([
            'https://api.pagar.me/core/v5/orders',
            'https://api.pagar.me/core/v5/orders',
        ], $hosts);
    }

    public function test_a_connection_exception_is_not_logged_and_the_secret_stays_out_of_the_log(): void
    {
        $logged = '';
        Log::listen(function (MessageLogged $event) use (&$logged) {
            $logged .= $event->message.' '.json_encode($event->context);
        });

        Http::fake(function () {
            throw new \RuntimeException('falha '.self::SECRET);
        });

        $this->assertFalse($this->gateway->testConnection($this->tenant));
        $this->assertStringNotContainsString(self::SECRET, $logged);
        $this->assertStringNotContainsString(self::SECRET, (string) json_encode(
            $this->gateway->checkoutPayload($this->tenant, PaymentMethod::PAGARME_PIX, 2599, 'https://loja.test/pagar')
        ));
    }

    public function test_get_payment_returns_null_without_http(): void
    {
        Http::fake();

        $this->assertNull($this->gateway->getPayment($this->tenant, 'or_test_1'));
        Http::assertNothingSent();
    }

    public function test_basic_auth_accepts_quitanda_and_the_stored_password(): void
    {
        $tenant = $this->withWebhook('senha-do-painel');
        $cipher = (string) data_get($tenant->settings, 'payment.pagarme.webhook_password');

        $this->assertTrue($this->gateway->validateWebhook($tenant, [], $this->basic('quitanda', 'senha-do-painel')));
        $this->assertFalse($this->gateway->validateWebhook($tenant, [], $this->basic('quitanda', 'outra')));
        $this->assertFalse($this->gateway->validateWebhook($tenant, [], $this->basic('Quitanda', 'senha-do-painel')));
        $this->assertFalse($this->gateway->validateWebhook($tenant, [], $this->basic('outro', 'senha-do-painel')));
        $this->assertFalse($this->gateway->validateWebhook($tenant, [], $this->basic('quitanda', $cipher)));
        $this->assertFalse($this->gateway->validateWebhook($tenant, [], []));
        $this->assertStringStartsWith('enc:', $cipher);

        $colon = $this->withWebhook('se:nha');
        $this->assertTrue($this->gateway->validateWebhook($colon, [], $this->basic('quitanda', 'se:nha')));
    }

    public function test_webhook_without_a_password_fails_closed_outside_local_and_testing(): void
    {
        Http::fake();

        $this->assertTrue($this->gateway->validateWebhook($this->tenant, [], []));

        $this->app['env'] = 'local';
        $this->assertTrue($this->gateway->validateWebhook($this->tenant, [], []));

        foreach (['production', 'staging'] as $env) {
            $this->app['env'] = $env;
            $this->assertFalse($this->gateway->validateWebhook($this->tenant, [], []), $env);
            $this->assertFalse($this->gateway->validateWebhook($this->tenantWith(self::PUBLIC, self::SECRET), [], []), $env);
        }

        $this->app['env'] = 'production';
        $broken = $this->withWebhook('senha-do-painel');
        $settings = $broken->settings;
        $settings['payment']['pagarme']['webhook_password'] = 'enc:nao-decifra';
        $broken->update(['settings' => $settings]);
        $this->assertFalse($this->gateway->validateWebhook($broken->fresh(), [], []));

        Http::assertNothingSent();
    }

    public function test_a_rejected_basic_does_not_log_the_password_or_the_secret(): void
    {
        $logged = '';
        Log::listen(function (MessageLogged $event) use (&$logged) {
            $logged .= $event->message.' '.json_encode($event->context);
        });

        $tenant = $this->withWebhook('senha-do-painel');
        $this->assertFalse($this->gateway->validateWebhook($tenant, [], $this->basic('quitanda', 'errada')));

        $this->assertStringNotContainsString('senha-do-painel', $logged);
        $this->assertStringNotContainsString('errada', $logged);
        $this->assertStringNotContainsString(self::SECRET, $logged);
    }

    public function test_parse_webhook_returns_the_order_id_and_not_the_status(): void
    {
        Http::fake();

        foreach (['order.paid', 'order.payment_failed', 'order.canceled'] as $type) {
            $event = $this->gateway->parseWebhook([
                'type' => $type,
                'data' => ['id' => 'or_abc123', 'status' => 'paid', 'order' => ['id' => 'or_outro999']],
            ], ['x-request-id' => 'req-1']);

            $this->assertSame('or_abc123', $event->paymentId, $type);
            $this->assertNull($event->requestId);
            $this->assertNull($event->ignoredReason);
            $this->assertNull($event->invalidReason);
            $this->assertStringNotContainsString('paid', (string) json_encode($event));
        }

        Http::assertNothingSent();
    }

    public function test_parse_webhook_of_a_charge_uses_data_order_id(): void
    {
        foreach (['charge.paid', 'charge.pending', 'charge.payment_failed', 'charge.refunded'] as $type) {
            $event = $this->gateway->parseWebhook([
                'type' => $type,
                'data' => [
                    'id' => 'ch_abc123',
                    'status' => 'paid',
                    'order' => ['id' => 'or_abc123', 'status' => 'failed'],
                ],
            ], []);

            $this->assertSame('or_abc123', $event->paymentId, $type);
            $this->assertTrue($event->isActionable());
            $this->assertStringNotContainsString('paid', (string) json_encode($event));
            $this->assertStringNotContainsString('failed', (string) json_encode($event));
        }

        $missing = $this->gateway->parseWebhook([
            'type' => 'charge.paid',
            'data' => ['id' => 'or_abc123', 'status' => 'paid'],
        ], []);
        $this->assertNotNull($missing->ignoredReason);
        $this->assertNull($missing->paymentId);
    }

    public function test_parse_webhook_ignores_events_outside_the_list_and_ids_that_are_not_orders(): void
    {
        $closed = $this->gateway->parseWebhook(['type' => 'order.closed', 'data' => ['id' => 'or_abc123', 'status' => 'canceled']], []);
        $this->assertNotNull($closed->ignoredReason);
        $this->assertNull($closed->paymentId);
        $this->assertStringNotContainsString('canceled', (string) json_encode($closed));

        $charge = $this->gateway->parseWebhook(['type' => 'charge.created', 'data' => ['order' => ['id' => 'or_abc123']]], []);
        $this->assertNotNull($charge->ignoredReason);

        $this->assertNotNull($this->gateway->parseWebhook(['type' => 'order.paid', 'data' => ['id' => 'ch_abc123']], [])->ignoredReason);
        $this->assertNotNull($this->gateway->parseWebhook(['type' => 'order.paid'], [])->ignoredReason);
        $this->assertNotNull($this->gateway->parseWebhook([], [])->ignoredReason);
    }

    public function test_get_payment_reads_the_order_and_keeps_the_charge_in_meta(): void
    {
        Http::fake(['api.pagar.me/*' => Http::response([
            'id' => 'or_abc123',
            'status' => 'paid',
            'charges' => [[
                'id' => 'ch_abc123',
                'status' => 'paid',
                'payment_method' => 'pix',
            ]],
        ], 200)]);

        $result = $this->gateway->getPayment($this->tenant, 'or_abc123');

        $this->assertNotNull($result);
        $this->assertTrue($result->isApproved());
        $this->assertSame('approved', $result->status);
        $this->assertSame('or_abc123', $result->paymentId);
        $this->assertSame('ch_abc123', $result->meta['transaction_id']);
        $this->assertSame('ch_abc123', $result->meta['gateway_details']['charge_id']);

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request) => $request->method() === 'GET'
            && $request->url() === 'https://api.pagar.me/core/v5/orders/or_abc123'
            && $request->hasHeader('Authorization', 'Basic '.base64_encode(self::SECRET.':')));
    }

    public function test_a_404_on_the_order_is_a_missing_payment(): void
    {
        Http::fake(['api.pagar.me/*' => Http::response(['message' => 'Order not found.'], 404)]);

        $this->assertNull($this->gateway->getPayment($this->tenant, 'or_abc123'));
        $this->assertTrue($this->gateway->paymentIsMissing($this->tenant, 'or_abc123'));
    }

    public function test_a_server_error_is_not_a_missing_payment(): void
    {
        Http::fake(['api.pagar.me/*' => Http::response('', 500)]);

        $this->assertFalse($this->gateway->paymentIsMissing($this->tenant, 'or_abc123'));
        $this->assertNull($this->gateway->getPayment($this->tenant, 'or_abc123'));
    }

    public function test_a_dropped_connection_is_not_a_missing_payment(): void
    {
        Http::fake(function () {
            throw new ConnectionException('cURL error 28');
        });

        $this->assertFalse($this->gateway->paymentIsMissing($this->tenant, 'or_abc123'));
        $this->assertNull($this->gateway->getPayment($this->tenant, 'or_abc123'));
    }

    public function test_an_id_that_is_not_an_order_is_not_consulted(): void
    {
        Http::fake();

        $this->assertFalse($this->gateway->isLookupableId('ch_abc123'));
        $this->assertFalse($this->gateway->isLookupableId('or_test_1'));
        $this->assertFalse($this->gateway->isLookupableId('OR_abc123'));
        $this->assertTrue($this->gateway->isLookupableId('or_abc123'));
        $this->assertNull($this->gateway->getPayment($this->tenant, 'ch_abc123'));
        $this->assertFalse($this->gateway->paymentIsMissing($this->tenant, 'ch_abc123'));
        $this->assertFalse($this->gateway->paymentIsMissing($this->tenantWith(self::PUBLIC, null), 'or_abc123'));

        Http::assertNothingSent();
    }

    public function test_cancel_deletes_the_stored_charge_with_the_pix_expiry_key(): void
    {
        $payment = $this->paymentWithCharge('or_abc123', 'ch_fromdetails', 'ch_fromtx');
        Http::fake(['api.pagar.me/*' => Http::response(['id' => 'ch_fromdetails', 'status' => 'canceled'], 200)]);

        $key = 'pix-expiry:'.$payment->id;
        $result = $this->gateway->cancelPayment($this->tenant, 'or_abc123', $key);

        $this->assertSame(PaymentCancellation::CANCELED, $result->outcome);
        $this->assertTrue($result->isCanceled());
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request) => $request->method() === 'DELETE'
            && $request->url() === 'https://api.pagar.me/core/v5/charges/ch_fromdetails'
            && $request->body() === ''
            && $request->hasHeader('Idempotency-Key', $key)
            && $request->hasHeader('Authorization', 'Basic '.base64_encode(self::SECRET.':')));
    }

    public function test_cancel_uses_the_transaction_id_when_that_is_the_only_charge_in_meta(): void
    {
        $this->paymentWithCharge('or_abc123', null, 'ch_onlytx');
        Http::fake(['api.pagar.me/*' => Http::response(['status' => 'canceled'], 200)]);

        $this->assertSame(
            PaymentCancellation::CANCELED,
            $this->gateway->cancelPayment($this->tenant, 'or_abc123', 'pix-expiry:or_abc123')->outcome,
        );

        Http::assertSent(fn (Request $request) => $request->url() === 'https://api.pagar.me/core/v5/charges/ch_onlytx'
            && $request->hasHeader('Idempotency-Key', 'pix-expiry:or_abc123'));
    }

    public function test_cancel_maps_an_already_canceled_charge(): void
    {
        $this->paymentWithCharge('or_abc123', 'ch_abc123');
        Http::fake(['api.pagar.me/*' => Http::response(['status' => 'canceled', 'message' => 'already'], 400)]);

        $already = $this->gateway->cancelPayment($this->tenant, 'or_abc123', 'pix-expiry:or_abc123');

        $this->assertSame(PaymentCancellation::ALREADY_CANCELED, $already->outcome);
        $this->assertTrue($already->isCanceled());
    }

    public function test_cancel_maps_a_refused_state(): void
    {
        $this->paymentWithCharge('or_abc123', 'ch_abc123');
        Http::fake(['api.pagar.me/*' => Http::response(['status' => 'paid', 'message' => 'This charge cannot be canceled.'], 412)]);

        $refused = $this->gateway->cancelPayment($this->tenant, 'or_abc123', 'pix-expiry:or_abc123');

        $this->assertSame(PaymentCancellation::NOT_CANCELABLE, $refused->outcome);
        $this->assertFalse($refused->isCanceled());
        $this->assertSame('paid', $refused->currentStatus);
        $this->assertSame('This charge cannot be canceled.', $refused->errorCode);
    }

    public function test_cancel_maps_a_400_without_canceled_status_to_not_cancelable(): void
    {
        $this->paymentWithCharge('or_abc123', 'ch_abc123');
        Http::fake(['api.pagar.me/*' => Http::response(['message' => 'This charge cannot be canceled.'], 400)]);

        $this->assertSame(
            PaymentCancellation::NOT_CANCELABLE,
            $this->gateway->cancelPayment($this->tenant, 'or_abc123', 'pix-expiry:or_abc123')->outcome,
        );
    }

    public function test_cancel_is_unavailable_on_a_server_error(): void
    {
        $this->paymentWithCharge('or_abc123', 'ch_abc123');
        Http::fake(['api.pagar.me/*' => Http::response(['message' => 'boom'], 500)]);

        $server = $this->gateway->cancelPayment($this->tenant, 'or_abc123', 'pix-expiry:or_abc123');

        $this->assertSame(PaymentCancellation::UNAVAILABLE, $server->outcome);
        $this->assertFalse($server->isCanceled());
        $this->assertSame(500, $server->httpStatus);
    }

    public function test_cancel_is_unavailable_when_the_api_rejects_the_key(): void
    {
        $this->paymentWithCharge('or_abc123', 'ch_abc123');
        Http::fake(['api.pagar.me/*' => Http::response(['message' => 'unauthorized'], 401)]);

        $denied = $this->gateway->cancelPayment($this->tenant, 'or_abc123', 'k');

        $this->assertSame(PaymentCancellation::UNAVAILABLE, $denied->outcome);
        $this->assertSame(401, $denied->httpStatus);
    }

    public function test_cancel_is_unavailable_when_the_connection_drops(): void
    {
        $this->paymentWithCharge('or_abc123', 'ch_abc123');
        Http::fake(function () {
            throw new ConnectionException('cURL error 28');
        });

        $down = $this->gateway->cancelPayment($this->tenant, 'or_abc123', 'pix-expiry:or_abc123');

        $this->assertSame(PaymentCancellation::UNAVAILABLE, $down->outcome);
        $this->assertNull($down->httpStatus);
        $this->assertFalse($down->isCanceled());
    }

    public function test_cancel_does_not_call_the_api_without_a_stored_charge(): void
    {
        Http::fake();

        $this->assertSame(PaymentCancellation::UNAVAILABLE, $this->gateway->cancelPayment($this->tenant, 'ch_abc123', 'pix-expiry:ch_abc123')->outcome);
        $this->assertSame(PaymentCancellation::UNAVAILABLE, $this->gateway->cancelPayment($this->tenantWith(self::PUBLIC, null), 'or_abc123', 'k')->outcome);

        $other = Tenant::factory()->create();
        $foreign = Order::factory()->create(['tenant_id' => $other->id]);
        Payment::factory()->create([
            'tenant_id' => $other->id,
            'order_id' => $foreign->id,
            'gateway' => 'pagarme',
            'gateway_payment_id' => 'or_other1',
            'amount_cents' => 1000,
            'status' => 'pending',
            'meta' => ['transaction_id' => 'ch_other1'],
        ]);
        $this->assertSame(PaymentCancellation::UNAVAILABLE, $this->gateway->cancelPayment($this->tenant, 'or_other1', 'pix-expiry:or_other1')->outcome);

        $bare = $this->order();
        Payment::factory()->create([
            'tenant_id' => $this->tenant->id,
            'order_id' => $bare->id,
            'gateway' => 'pagarme',
            'gateway_payment_id' => 'or_bare01',
            'amount_cents' => $bare->total_cents,
            'status' => 'pending',
            'meta' => [],
        ]);
        $this->assertSame(PaymentCancellation::UNAVAILABLE, $this->gateway->cancelPayment($this->tenant, 'or_bare01', 'pix-expiry:or_bare01')->outcome);

        Http::assertNothingSent();
    }

    /** @return array<string, array{0: string, 1: string}> */
    public static function rawCardFields(): array
    {
        return [
            'número' => ['number', '4111111111111111'],
            'card_number' => ['card_number', '4111111111111111'],
            'cvv' => ['cvv', '123'],
            'security_code' => ['security_code', '123'],
            'exp_month' => ['exp_month', '12'],
            'exp_year' => ['exp_year', '2030'],
            'expiration' => ['expiration', '12/30'],
            'validade' => ['validade', '12/30'],
        ];
    }

    /** @return array<string, array{0: string, 1: ?string, 2: string, 3: bool, 4: ?string}> */
    public static function statusPairs(): array
    {
        return [
            'pago nos dois' => ['paid', 'paid', 'approved', true, null],
            'falha nos dois' => ['failed', 'failed', 'rejected', false, null],
            'order paga e charge recusada' => ['paid', 'failed', 'in_process', false, 'conflict'],
            'charge paga e order cancelada' => ['canceled', 'paid', 'in_process', false, 'conflict'],
            'só a order paga' => ['paid', 'pending', 'in_process', false, null],
            'pix pendente' => ['pending', 'pending', 'pending', false, null],
            'desconhecido' => ['overpaid', 'chargedback', 'in_process', false, 'unknown'],
        ];
    }

    private function tenantWith(?string $publicKey, ?string $secret): Tenant
    {
        return Tenant::factory()->create([
            'settings' => [
                'payment' => [
                    'pagarme' => [
                        'public_key' => $publicKey,
                        'secret_key' => $secret === null ? null : EncryptionHelper::encryptIfNeeded($secret),
                    ],
                ],
            ],
        ]);
    }

    private function withWebhook(string $password): Tenant
    {
        return Tenant::factory()->create([
            'settings' => [
                'payment' => [
                    'pagarme' => [
                        'public_key' => self::PUBLIC,
                        'secret_key' => EncryptionHelper::encryptIfNeeded(self::SECRET),
                        'webhook_password' => EncryptionHelper::encryptIfNeeded($password),
                    ],
                ],
            ],
        ]);
    }

    /** @return array<string, string> */
    private function basic(string $user, string $password): array
    {
        return ['authorization' => 'Basic '.base64_encode($user.':'.$password)];
    }

    private function paymentWithCharge(string $orderId, ?string $chargeId, ?string $transactionId = null): Payment
    {
        $order = $this->order();

        return Payment::factory()->create([
            'tenant_id' => $this->tenant->id,
            'order_id' => $order->id,
            'gateway' => 'pagarme',
            'gateway_payment_id' => $orderId,
            'amount_cents' => $order->total_cents,
            'status' => 'pending',
            'meta' => array_filter([
                'transaction_id' => $transactionId ?? $chargeId,
                'gateway_details' => $chargeId === null ? null : ['charge_id' => $chargeId],
            ], fn ($value) => $value !== null),
        ]);
    }

    /** @param  array<string, mixed>  $extra */
    private function order(array $extra = []): Order
    {
        return Order::factory()->create(array_merge([
            'tenant_id' => $this->tenant->id,
            'number' => 800 + ++$this->sequence,
            'customer_name' => 'Maria da Silva',
            'customer_phone' => '11987654321',
            'customer_document' => '39053344705',
            'subtotal_cents' => 2599,
            'discount_cents' => 0,
            'delivery_fee_cents' => 0,
            'total_cents' => 2599,
            'payment_method' => PaymentMethod::PAGARME_PIX->value,
        ], $extra));
    }

    private function item(Order $order, string $name, int $unitCents, int $quantity): OrderItem
    {
        return OrderItem::query()->create([
            'tenant_id' => $order->tenant_id,
            'order_id' => $order->id,
            'name' => $name,
            'quantity' => $quantity,
            'unit_price_cents' => $unitCents,
            'total_cents' => $unitCents * $quantity,
        ]);
    }

    /** @param  array<string, mixed>  $extra */
    private function pixData(array $extra = []): array
    {
        return array_merge([
            'payment_method' => PaymentMethod::PAGARME_PIX->value,
            'customer_email' => 'maria@example.com',
            'customer_name' => 'Nome do navegador',
            'idempotency_key' => 'chave-da-tentativa',
        ], $extra);
    }

    /** @param  array<string, mixed>  $extra */
    private function cardData(array $extra = []): array
    {
        return array_merge([
            'payment_method' => PaymentMethod::PAGARME_CREDIT_CARD->value,
            'customer_email' => 'maria@example.com',
            'customer_name' => 'Nome do navegador',
            'idempotency_key' => 'chave-do-cartao',
            'formData' => ['card_token' => 'tok_1'],
        ], $extra);
    }

    /** @return array<string, mixed> */
    private function paidBody(string $orderStatus, ?string $chargeStatus, ?string $emv = null): array
    {
        $charge = [];

        if ($chargeStatus !== null) {
            $one = [
                'id' => 'ch_test_1',
                'status' => $chargeStatus,
                'payment_method' => 'pix',
            ];

            if ($emv !== null) {
                $one['last_transaction'] = [
                    'qr_code' => $emv,
                    'qr_code_url' => 'https://api.pagar.me/core/v5/transactions/x/qrcode.png',
                ];
            }

            $charge[] = $one;
        }

        return [
            'id' => 'or_test_1',
            'status' => $orderStatus,
            'charges' => $charge,
        ];
    }

    /** @return array<string, mixed> */
    private function posted(): array
    {
        $body = [];
        Http::assertSent(function (Request $request) use (&$body) {
            if ($request->method() === 'POST') {
                $body = $request->data();
            }

            return true;
        });

        return $body;
    }
}
