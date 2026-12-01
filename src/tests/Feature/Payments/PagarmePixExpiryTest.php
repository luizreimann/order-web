<?php

namespace Tests\Feature\Payments;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Gateways\PaymentGatewayManager;
use App\Http\Controllers\TenantPaymentController;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Tenant;
use App\Services\ChargeOutcome;
use App\Services\PaymentService;
use App\Support\EncryptionHelper;
use App\Support\PixExpiration;
use App\Support\PixWindow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

/**
 * Pix do Pagar.me usa a mesma janela ({@see PixWindow}) do Pix que a loja já cobra.
 * Vencido e ainda pendente, deixa de ser pagável só depois que o GET confirma o cancelamento.
 * Nada aqui chama a rede: `Http::fake` no host `https://api.pagar.me/core/v5`.
 */
class PagarmePixExpiryTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'sk_test_segredo_pagarme_x9';

    private const ORDER_ID = 'or_pixexpiry1';

    private const CHARGE_ID = 'ch_pixexpiry1';

    private const EMV = '00020126580014br.gov.bcb.pix0114pagarme-teste';

    private const HOST = 'https://api.pagar.me/core/v5';

    private Tenant $tenant;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        RateLimiter::clear('checkout-status');

        $this->tenant = Tenant::factory()->create([
            'slug' => 'pagarme-loja',
            'is_active' => true,
            'settings' => [
                'payment' => [
                    'pagarme' => [
                        'public_key' => 'pk_test_publica',
                        'secret_key' => EncryptionHelper::encryptIfNeeded(self::SECRET),
                    ],
                ],
            ],
        ]);
        $this->product = Product::factory()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Brigadeiro',
            'price_cents' => 1000,
            'track_inventory' => true,
            'stock_quantity' => 5,
        ]);
    }

    public function test_the_deadline_read_is_the_store_pix_window(): void
    {
        config(['services.mercadopago.pix_window' => 120]);
        $this->travelTo('2026-10-23 12:00:00');

        $payment = $this->chargePix();

        $this->assertSame('2026-10-23T12:02:00Z', $payment->meta[PixWindow::META_KEY]);
        $this->assertSame(PixWindow::format(PixWindow::expiresAtFromNow()), $payment->meta[PixWindow::META_KEY]);
        Http::assertSent(fn (Request $request) => $request->method() === 'POST'
            && $request->url() === self::HOST.'/orders'
            && data_get($request->data(), 'payments.0.pix.expires_in') === PixExpiration::seconds());

        // No instante em que a tolerância acaba, a janela ainda não venceu.
        $this->travel(PixWindow::seconds() + PixWindow::GRACE_SECONDS)->seconds();
        $this->fakeExpiry([['pending', 'pending'], ['canceled', 'canceled']], $this->cancelOk());

        $this->artisan('payments:reconcile', ['--pix-only' => true])
            ->expectsOutputToContain('consultados: 0')
            ->assertSuccessful();

        Http::assertNothingSent();
        $this->assertSame(OrderStatus::PENDING, $this->order()->status);
        $this->assertSame(3, $this->stock());

        // Um segundo depois, o prazo lido é o gravado por PixWindow: cancela.
        $this->travel(1)->seconds();
        $this->fakeExpiry([['pending', 'pending'], ['canceled', 'canceled']], $this->cancelOk());

        $this->artisan('payments:reconcile', ['--pix-only' => true])
            ->expectsOutputToContain('consultados: 1; atualizados: 1')
            ->assertSuccessful();

        $this->assertSame(OrderStatus::CANCELLED, $this->order()->status);
        $this->assertSame(5, $this->stock());
    }

    public function test_an_expired_pending_pix_stops_being_payable_only_after_the_get_confirms(): void
    {
        $payment = $this->chargePix();
        $this->assertSame(3, $this->stock());
        $this->pastTheWindow();

        $seen = null;
        $this->fakeExpiry(
            [['pending', 'pending'], ['canceled', 'canceled']],
            function () use (&$seen) {
                $seen = [$this->order()->status, $this->stock()];

                return $this->cancelOk();
            },
        );

        $this->artisan('payments:reconcile', ['--pix-only' => true])
            ->expectsOutputToContain('consultados: 1; atualizados: 1')
            ->assertSuccessful();

        $this->assertSame([OrderStatus::PENDING, 3], $seen);
        $this->assertSame([
            'GET '.self::HOST.'/orders/'.self::ORDER_ID,
            'DELETE '.self::HOST.'/charges/'.self::CHARGE_ID,
            'GET '.self::HOST.'/orders/'.self::ORDER_ID,
        ], $this->calls());
        Http::assertSent(fn (Request $request) => $request->method() === 'DELETE'
            && $request->url() === self::HOST.'/charges/'.self::CHARGE_ID
            && $request->hasHeader('Idempotency-Key', 'pix-expiry:'.$payment->id)
            && $request->hasHeader('Authorization', 'Basic '.base64_encode(self::SECRET.':')));

        $this->assertSame(OrderStatus::CANCELLED, $this->order()->status);
        $this->assertSame(PaymentStatus::UNPAID, $this->order()->payment_status);
        $this->assertSame('cancelled', $this->payment()->status);
        $this->assertSame(5, $this->stock());

        $this->withSession([
            TenantPaymentController::orderKey($this->tenant) => $this->order()->id,
        ])->getJson('/pagarme-loja/checkout/status')
            ->assertOk()
            ->assertExactJson(['status' => 'cancelled', 'reason' => 'expired']);
    }

    public function test_a_cancel_the_gateway_accepts_leaves_the_order_payable_until_the_get_shows_it(): void
    {
        $this->chargePix();
        $this->pastTheWindow();
        $this->fakeExpiry([['pending', 'pending'], ['pending', 'pending']], $this->cancelOk());

        $this->artisan('payments:reconcile', ['--pix-only' => true])
            ->expectsOutputToContain('consultados: 1; atualizados: 0')
            ->assertSuccessful();

        $this->assertSame(1, $this->deleteCalls());
        $this->assertSame(OrderStatus::PENDING, $this->order()->status);
        $this->assertSame(PaymentStatus::UNPAID, $this->order()->payment_status);
        $this->assertSame('pending', $this->payment()->status);
        $this->assertSame(3, $this->stock());
    }

    public function test_a_pix_the_gateway_already_shows_paid_is_not_cancelled(): void
    {
        $this->chargePix();
        $this->pastTheWindow();
        $this->fakeExpiry([['paid', 'paid']], $this->cancelOk());

        $this->artisan('payments:reconcile', ['--pix-only' => true])
            ->expectsOutputToContain('consultados: 1; atualizados: 1')
            ->assertSuccessful();

        $this->assertSame(0, $this->deleteCalls());
        $this->assertSame([
            'GET '.self::HOST.'/orders/'.self::ORDER_ID,
        ], $this->calls());
        $order = $this->order();
        $this->assertSame(PaymentStatus::PAID, $order->payment_status);
        $this->assertSame(OrderStatus::PENDING, $order->status);
        $this->assertSame('approved', $this->payment()->status);
        $this->assertSame(3, $this->stock());
    }

    public function test_a_network_failure_does_not_change_the_order(): void
    {
        $this->chargePix();
        $this->pastTheWindow();
        Http::swap(new HttpFactory);
        Http::preventStrayRequests();
        Http::fake(function () {
            throw new ConnectionException('cURL error 28');
        });

        $this->artisan('payments:reconcile', ['--pix-only' => true])->assertSuccessful();

        $this->assertSame(0, $this->deleteCalls());
        $this->assertSame(OrderStatus::PENDING, $this->order()->status);
        $this->assertSame(PaymentStatus::UNPAID, $this->order()->payment_status);
        $this->assertSame('pending', $this->payment()->status);
        $this->assertSame(3, $this->stock());
    }

    public function test_a_pagarme_card_does_not_expire_by_the_pix_window(): void
    {
        $payment = $this->chargeCard();

        $this->assertArrayNotHasKey(PixWindow::META_KEY, $payment->meta ?? []);
        $this->assertSame(PaymentMethod::PAGARME_CREDIT_CARD->value, $this->order()->payment_method);
        $this->assertSame(4, $this->stock());

        $this->pastTheWindow();
        Http::swap(new HttpFactory);
        Http::preventStrayRequests();
        Http::fake([
            self::HOST.'/*' => Http::response($this->orderBody('canceled', 'canceled', chargeMethod: 'credit_card'), 200),
        ]);

        $this->artisan('payments:reconcile', ['--pix-only' => true])
            ->expectsOutputToContain('consultados: 0')
            ->assertSuccessful();

        Http::assertNothingSent();
        $this->assertSame(OrderStatus::PENDING, $this->order()->status);
        $this->assertSame(PaymentStatus::UNPAID, $this->order()->payment_status);
        $this->assertSame(4, $this->stock());
    }

    private function chargePix(): Payment
    {
        $payment = $this->charge(PaymentMethod::PAGARME_PIX, 2, $this->orderBody('pending', 'pending', self::EMV), []);

        $this->assertSame('pagarme', $payment->gateway);
        $this->assertSame(self::ORDER_ID, $payment->gateway_payment_id);
        $this->assertSame('pending', $payment->status);
        $this->assertSame(self::CHARGE_ID, data_get($payment->meta, 'gateway_details.charge_id'));
        $this->assertSame(self::EMV, data_get($payment->meta, 'point_of_interaction.transaction_data.qr_code'));
        $this->assertSame(PaymentMethod::PAGARME_PIX->value, $this->order()->payment_method);

        return $payment;
    }

    private function chargeCard(): Payment
    {
        return $this->charge(
            PaymentMethod::PAGARME_CREDIT_CARD,
            1,
            $this->orderBody('pending', 'pending', chargeMethod: 'credit_card'),
            ['formData' => ['card_token' => 'tok_test_1']],
        );
    }

    /**
     * @param  array<string, mixed>  $body
     * @param  array<string, mixed>  $data
     */
    private function charge(PaymentMethod $method, int $qty, array $body, array $data): Payment
    {
        Http::fake([
            self::HOST.'/orders' => Http::response($body, 200),
        ]);

        $payments = app(PaymentService::class);
        $gateway = app(PaymentGatewayManager::class)->forProvider('pagarme');
        $attempt = $payments->begin(
            $this->tenant,
            $gateway,
            $method,
            [
                'name' => 'Maria da Silva',
                'email' => 'maria@example.com',
                'phone' => '11987654321',
                'document' => '39053344705',
            ],
            [['product_id' => $this->product->id, 'qty' => $qty]],
            'nonce-pagarme',
        );
        $outcome = $payments->charge($this->tenant, $gateway, $attempt, array_merge([
            'payment_method' => $method->value,
            'customer_email' => 'maria@example.com',
        ], $data));

        $this->assertSame(ChargeOutcome::SETTLED, $outcome->state);

        return $outcome->payment->fresh();
    }

    /** Anda o relógio até depois da janela + tolerância. */
    private function pastTheWindow(): void
    {
        $this->travel(PixWindow::seconds() + PixWindow::GRACE_SECONDS + 1)->seconds();
    }

    /**
     * @param  list<array{0: string, 1: string}>  $lookups  pares (order, charge) do GET
     */
    private function fakeExpiry(array $lookups, mixed $cancel): void
    {
        Http::swap(new HttpFactory);
        Http::preventStrayRequests();

        $sequence = Http::sequence();
        foreach ($lookups as [$orderStatus, $chargeStatus]) {
            $sequence->push($this->orderBody($orderStatus, $chargeStatus), 200);
        }
        $last = $lookups[array_key_last($lookups)];
        $sequence->whenEmpty(Http::response($this->orderBody($last[0], $last[1]), 200));

        Http::fake([
            self::HOST.'/charges/'.self::CHARGE_ID => $cancel,
            self::HOST.'/orders/'.self::ORDER_ID => $sequence,
        ]);
    }

    private function cancelOk(): mixed
    {
        return Http::response(['id' => self::CHARGE_ID, 'status' => 'canceled'], 200);
    }

    /**
     * @return array<string, mixed>
     */
    private function orderBody(string $orderStatus, string $chargeStatus, ?string $emv = null, string $chargeMethod = 'pix'): array
    {
        $charge = [
            'id' => self::CHARGE_ID,
            'status' => $chargeStatus,
            'payment_method' => $chargeMethod,
        ];

        if ($emv !== null) {
            $charge['last_transaction'] = ['qr_code' => $emv];
        }

        return [
            'id' => self::ORDER_ID,
            'status' => $orderStatus,
            'charges' => [$charge],
        ];
    }

    private function order(): Order
    {
        return Order::withoutTenantScope()->where('tenant_id', $this->tenant->id)->sole();
    }

    private function payment(): Payment
    {
        return Payment::withoutTenantScope()->where('tenant_id', $this->tenant->id)->sole();
    }

    private function stock(): int
    {
        return (int) DB::table('products')->where('id', $this->product->id)->value('stock_quantity');
    }

    private function deleteCalls(): int
    {
        return Http::recorded(fn (Request $request) => $request->method() === 'DELETE')->count();
    }

    /** @return list<string> */
    private function calls(): array
    {
        $calls = [];

        foreach (Http::recorded() as $pair) {
            /** @var Request $request */
            $request = $pair[0];
            $calls[] = $request->method().' '.$request->url();
        }

        return $calls;
    }
}
