<?php

namespace Tests\Feature\Payments;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Tenant;
use App\Support\EncryptionHelper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\Feature\Payments\Support\InteractsWithMercadoPago;
use Tests\Support\MercadoPagoOrders;
use Tests\TestCase;

/**
 * Cobrança do checkout no Pagar.me, pelo `POST /{tenant}/process_payment`.
 * `Http::fake` no lugar da API. O valor e o CPF são os do pedido; número,
 * validade e CVV param no controller.
 */
class PagarmeCheckoutChargeTest extends TestCase
{
    use InteractsWithMercadoPago, RefreshDatabase;

    private const SECRET = 'sk_test_segredo_checkout_pagarme';

    private const DOCUMENT = '39053344705';

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::factory()->create([
            'slug' => 'pagarme-loja',
            'is_active' => true,
            'settings' => [
                'payment' => [
                    'mercadopago' => [
                        'public_key' => 'TEST-public-key',
                        'access_token' => EncryptionHelper::encryptIfNeeded('TEST-access-token-pagarme-loja'),
                        'webhook_secret' => EncryptionHelper::encryptIfNeeded('whsec-test'),
                    ],
                    'pagarme' => [
                        'public_key' => 'pk_test_publica',
                        'secret_key' => EncryptionHelper::encryptIfNeeded(self::SECRET),
                    ],
                    'methods' => [
                        ['id' => 'pagarme_pix', 'provider' => 'pagarme', 'enabled' => true],
                        ['id' => 'pagarme_credit_card', 'provider' => 'pagarme', 'enabled' => true],
                        ['id' => 'mp_pix', 'provider' => 'mercadopago', 'enabled' => true],
                        ['id' => 'mp_credit_card', 'provider' => 'mercadopago', 'enabled' => true],
                    ],
                ],
            ],
        ]);
    }

    public function test_pix_charges_the_order_total_and_the_cpf_and_does_not_call_mercado_pago(): void
    {
        $product = $this->product($this->tenant, 2500, stock: 5);
        $emv = '00020126580014br.gov.bcb.pix0114pagarme-checkout';
        $this->fakePagarme($this->pagarmeBody('pending', 'pending', 'or_pixcheckout1', $emv));

        $response = $this->pay($product, [
            'amount' => 0.01,
            'total_cents' => 1,
            'transaction_amount' => 1,
            'formData' => [
                'amount' => 1,
                'transaction_amount' => 0.01,
                'document' => '11111111111',
            ],
        ], 2)->assertOk();

        $order = Order::withoutTenantScope()->sole();
        $payment = Payment::withoutTenantScope()->sole();
        $body = $this->posted();
        $sum = 0;

        foreach ($body['items'] as $item) {
            $sum += $item['amount'] * $item['quantity'];
        }

        $this->assertSame(5000, $order->total_cents);
        $this->assertSame(self::DOCUMENT, $order->customer_document);
        $this->assertSame(5000, $sum);
        $this->assertSame(5000, $body['payments'][0]['amount']);
        $this->assertSame('pix', $body['payments'][0]['payment_method']);
        $this->assertSame(self::DOCUMENT, $body['customer']['document']);
        $this->assertSame($emv, $response->json('point_of_interaction.transaction_data.qr_code'));
        $this->assertSame('pending', $response->json('status'));

        $this->assertSame(PaymentMethod::PAGARME_PIX->value, $order->payment_method);
        $this->assertSame('PIX (Pagar.me)', PaymentMethod::from($order->payment_method)->label());
        $this->assertSame('pagarme', $order->meta['payment']['provider']);
        $this->assertArrayHasKey('pagarme', $order->meta);
        $this->assertArrayNotHasKey('mercadopago', $order->meta);
        $this->assertSame('pagarme', $payment->gateway);
        $this->assertSame(5000, $payment->amount_cents);
        $this->assertSame(3, $this->stockOf($product));

        Http::assertSentCount(1);
        Http::assertNotSent(fn (Request $request) => str_contains($request->url(), 'mercadopago'));
        $this->assertStringNotContainsString(self::SECRET, (string) json_encode([$response->json(), $payment->meta, $order->meta]));
    }

    public function test_the_card_token_is_charged_and_stays_out_of_the_log_and_the_payment_meta(): void
    {
        $product = $this->product($this->tenant, 2000);
        $token = 'tok_nao_gravar_9f3a';
        $logs = $this->captureLogs();
        $this->fakePagarme($this->pagarmeBody('paid', 'paid', 'or_cardcheckout1'));

        $response = $this->pay($product, [
            'mp_method' => PaymentMethod::PAGARME_CREDIT_CARD->value,
            'total_cents' => 1,
            'amount' => 0.01,
            'formData' => [
                'card_token' => $token,
                'installments' => 6,
                'amount' => 1,
            ],
        ])->assertOk();

        $order = Order::withoutTenantScope()->sole();
        $payment = Payment::withoutTenantScope()->sole();
        $recorded = (string) json_encode([$response->json(), $payment->meta, $order->meta, $logs->getArrayCopy()]);

        $this->assertSame(2000, $order->total_cents);
        $this->assertSame(2000, $payment->amount_cents);
        $this->assertSame(PaymentStatus::PAID, $order->payment_status);
        $this->assertSame('pagarme', $payment->gateway);
        $this->assertSame('Cartão de crédito (Pagar.me)', PaymentMethod::from($order->payment_method)->label());
        $this->assertSame([
            'payment_method' => 'credit_card',
            'amount' => 2000,
            'credit_card' => ['installments' => 1, 'card_token' => $token],
        ], $this->posted()['payments'][0]);
        $this->assertStringNotContainsString($token, $recorded);
        $this->assertStringNotContainsString(self::SECRET, $recorded);
        Http::assertNotSent(fn (Request $request) => str_contains($request->url(), 'mercadopago'));
    }

    public function test_number_expiry_or_cvv_answer_422_and_do_not_call_the_gateway(): void
    {
        $product = $this->product($this->tenant, 2500, stock: 4);
        Http::fake();

        foreach ($this->rawCardFields() as $key => $value) {
            $inForm = $this->pay($product, [
                'mp_method' => PaymentMethod::PAGARME_CREDIT_CARD->value,
                'formData' => ['card_token' => 'tok_junto', $key => $value],
            ]);
            $atRoot = $this->pay($product, [
                'mp_method' => PaymentMethod::PAGARME_CREDIT_CARD->value,
                $key => $value,
                'formData' => ['card_token' => 'tok_junto'],
            ]);

            $this->assertSame(422, $inForm->status(), $key);
            $this->assertSame(422, $atRoot->status(), $key.' na raiz');
            $this->assertSame('Dados de cartão não são aceitos.', $inForm->json('message'), $key);
            $this->assertSame('Dados de cartão não são aceitos.', $atRoot->json('message'), $key.' na raiz');
        }

        $nested = $this->pay($product, [
            'mp_method' => PaymentMethod::PAGARME_CREDIT_CARD->value,
            'formData' => ['card_token' => 'tok_junto', 'card' => ['number' => '4111111111111111', 'cvv' => '123']],
        ]);

        $this->assertSame(422, $nested->status());
        $this->assertSame('Dados de cartão não são aceitos.', $nested->json('message'));
        $this->assertSame(0, Order::withoutTenantScope()->count());
        $this->assertSame(0, Payment::withoutTenantScope()->count());
        $this->assertSame(4, $this->stockOf($product));
        Http::assertNothingSent();
    }

    public function test_a_decline_does_not_mark_the_order_paid_and_a_retry_charges_again(): void
    {
        $product = $this->product($this->tenant, 1000, stock: 5);
        $keys = [];

        Http::fake(function (Request $request) use (&$keys) {
            if (! str_contains($request->url(), 'https://api.pagar.me/core/v5/orders') || $request->method() !== 'POST') {
                return Http::response(['blocked' => $request->url()], 599);
            }

            $keys[] = $request->header('Idempotency-Key')[0] ?? null;

            return Http::response(
                count($keys) === 1
                    ? $this->pagarmeBody('failed', 'failed', 'or_declined1')
                    : $this->pagarmeBody('paid', 'paid', 'or_retryok1'),
                200,
            );
        });

        $this->pay($product, ['mp_method' => PaymentMethod::PAGARME_CREDIT_CARD->value, 'formData' => ['card_token' => 'tok_recusa']])
            ->assertStatus(422);

        $declined = Order::withoutTenantScope()->sole();
        $this->assertSame(OrderStatus::CANCELLED, $declined->status);
        $this->assertSame(PaymentStatus::UNPAID, $declined->payment_status);
        $this->assertSame('rejected', Payment::withoutTenantScope()->sole()->status);
        $this->assertSame(5, $this->stockOf($product));

        $retry = $this->pay($product, ['mp_method' => PaymentMethod::PAGARME_CREDIT_CARD->value, 'formData' => ['card_token' => 'tok_de_novo']])
            ->assertOk();

        $orders = Order::withoutTenantScope()->orderBy('number')->get();
        $this->assertCount(2, $orders);
        $this->assertSame(OrderStatus::CANCELLED, $orders[0]->status);
        $this->assertSame(PaymentStatus::UNPAID, $orders[0]->payment_status);
        $this->assertSame(PaymentStatus::PAID, $orders[1]->payment_status);
        $this->assertSame($orders[1]->id, $retry->json('order_id'));
        $this->assertCount(2, $keys);
        $this->assertNotSame($keys[0], $keys[1]);
        $this->assertSame(2, Payment::withoutTenantScope()->count());
        $this->assertSame(4, $this->stockOf($product));
        Http::assertSentCount(2);
    }

    public function test_repeating_an_accepted_charge_does_not_open_another_order_or_charge_again(): void
    {
        $product = $this->product($this->tenant, 2500, stock: 5);
        $this->fakePagarme($this->pagarmeBody('pending', 'pending', 'or_replay1', '00020126580014br.gov.bcb.pix'));

        $first = $this->pay($product, [], 2)->assertOk();
        $second = $this->pay($product, [
            'customer' => ['document' => '111.444.777-35'],
        ], 2)->assertOk();

        $this->assertSame($first->json('order_id'), $second->json('order_id'));
        $this->assertSame(
            $first->json('point_of_interaction.transaction_data.qr_code'),
            $second->json('point_of_interaction.transaction_data.qr_code'),
        );
        $this->assertSame(1, Order::withoutTenantScope()->count());
        $this->assertSame(1, Payment::withoutTenantScope()->count());
        $this->assertSame(self::DOCUMENT, Order::withoutTenantScope()->sole()->customer_document);
        $this->assertSame(3, $this->stockOf($product));
        Http::assertSentCount(1);
    }

    public function test_paying_mercado_pago_does_not_call_pagarme_and_the_brick_document_is_not_a_card_number(): void
    {
        $product = $this->product($this->tenant, 1500);

        Http::fake(function (Request $request) {
            if (str_contains($request->url(), 'api.mercadopago.com') && $request->method() === 'POST') {
                $stub = new Order(['total_cents' => (int) round(((float) ($request['total_amount'] ?? 0)) * 100)]);
                $stub->forceFill(['id' => $request['external_reference'] ?? null]);

                return Http::response(MercadoPagoOrders::body('ORDMPCHECKOUT1', 'approved', $stub), 201);
            }

            return Http::response(['blocked' => $request->url()], 599);
        });

        $this->pay($product, [
            'mp_method' => PaymentMethod::MP_CREDIT_CARD->value,
            'formData' => [
                'token' => 'tok_mp_visa',
                'payment_method_id' => 'visa',
                'payer' => ['identification' => ['type' => 'CPF', 'number' => '19119119100']],
            ],
        ])->assertOk();

        $order = Order::withoutTenantScope()->sole();
        $payment = Payment::withoutTenantScope()->sole();

        $this->assertSame(PaymentMethod::MP_CREDIT_CARD->value, $order->payment_method);
        $this->assertSame('mercadopago', $payment->gateway);
        $this->assertSame('mercadopago', $order->meta['payment']['provider']);
        $this->assertStringContainsString('Mercado Pago', PaymentMethod::from($order->payment_method)->label());
        Http::assertSentCount(1);
        Http::assertNotSent(fn (Request $request) => str_contains($request->url(), 'api.pagar.me'));
    }

    /** @return array<string, string> */
    private function rawCardFields(): array
    {
        return [
            'number' => '4111111111111111',
            'card_number' => '4111111111111111',
            'cvv' => '123',
            'card_cvv' => '123',
            'security_code' => '123',
            'exp_month' => '12',
            'exp_year' => '2030',
            'expiration_month' => '12',
            'expiration_year' => '2030',
            'expiration_date' => '12/30',
            'expiration' => '12/30',
            'expiry' => '12/30',
            'expiry_month' => '12',
            'expiry_year' => '2030',
            'validade' => '12/30',
            'validity' => '12/30',
            'CVV' => '123',
            'Expiration' => '12/30',
        ];
    }

    private function pay(Product $product, array $body = [], int $qty = 1): TestResponse
    {
        return $this
            ->withSession($this->checkoutSession($this->tenant, $product, $qty))
            ->postJson('/'.$this->tenant->slug.'/process_payment', array_replace_recursive($this->baseBody(), $body));
    }

    /** @return array<string, mixed> */
    private function baseBody(): array
    {
        return [
            'mp_method' => PaymentMethod::PAGARME_PIX->value,
            'customer' => [
                'name' => 'Maria',
                'email' => 'maria@example.com',
                'phone' => '11999990000',
                'document' => '390.533.447-05',
            ],
            'formData' => [],
        ];
    }

    /** @param  array<string, mixed>  $body */
    private function fakePagarme(array $body): void
    {
        Http::fake(function (Request $request) use ($body) {
            if (str_contains($request->url(), 'https://api.pagar.me/core/v5/orders') && $request->method() === 'POST') {
                return Http::response($body, 200);
            }

            return Http::response(['blocked' => $request->url()], 599);
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function pagarmeBody(string $orderStatus, string $chargeStatus, string $id, ?string $emv = null): array
    {
        $charge = [
            'id' => 'ch_'.$id,
            'status' => $chargeStatus,
            'payment_method' => $emv === null ? 'credit_card' : 'pix',
        ];

        if ($emv !== null) {
            $charge['last_transaction'] = ['qr_code' => $emv];
        }

        return [
            'id' => $id,
            'status' => $orderStatus,
            'charges' => [$charge],
        ];
    }

    /** @return array<string, mixed> */
    private function posted(): array
    {
        $body = [];

        Http::assertSent(function (Request $request) use (&$body) {
            if ($request->method() === 'POST' && str_contains($request->url(), 'api.pagar.me')) {
                $body = $request->data();
            }

            return true;
        });

        return $body;
    }

    private function stockOf(Product $product): int
    {
        return (int) DB::table('products')->where('id', $product->id)->value('stock_quantity');
    }
}
