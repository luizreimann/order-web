<?php

namespace Tests\Feature\Payments;

use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Tenant;
use App\Support\EncryptionHelper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Aviso do Pagar.me na rota que já existe (`POST /webhooks/pagarme/{tenantId}`).
 *
 * A senha autentica antes de qualquer consulta. O estado aplicado é o do
 * `GET /orders/{id}`, não o texto do aviso. Aviso de uma loja não mexe no
 * pedido de outra, e gateway desconhecido responde 404.
 */
class PagarmeWebhookTest extends TestCase
{
    use RefreshDatabase;

    /** @return list<string> SQL executado durante o callback */
    private function sqlDuring(callable $callback): array
    {
        $queries = [];
        DB::listen(function ($query) use (&$queries) {
            $queries[] = $query->sql;
        });

        $callback();

        return $queries;
    }

    public function test_another_stores_password_is_rejected_without_consulting_the_api(): void
    {
        $store = $this->pagarmeTenant('loja-b', 'sk_test_secret_loja_b', 'senha-b');
        $this->pagarmeTenant('loja-a', 'sk_test_secret_loja_a', 'senha-a');
        [$order, $payment] = $this->orderWithPayment($store, 'or_T14other1');
        Http::fake([
            'api.pagar.me/*' => Http::response($this->remote('or_T14other1', 'paid', 'paid'), 200),
        ]);

        $sql = $this->sqlDuring(function () use ($store) {
            $this->postNotice($store, 'or_T14other1', $this->basic('senha-a'))->assertStatus(401);
        });

        Http::assertNothingSent();
        $touched = array_values(array_filter(
            $sql,
            fn ($statement) => preg_match('/"(orders|payments|payment_webhook_events)"/', $statement) === 1
        ));
        $this->assertSame([], $touched, 'o webhook sem senha válida consultou pedidos ou pagamentos');
        $this->assertSame(PaymentStatus::UNPAID, $order->refresh()->payment_status);
        $this->assertSame('pending', $payment->refresh()->status);
    }

    public function test_a_notice_of_one_store_does_not_change_another_stores_order(): void
    {
        $a = $this->pagarmeTenant('loja-a', 'sk_test_secret_loja_a', 'senha-a');
        $b = $this->pagarmeTenant('loja-b', 'sk_test_secret_loja_b', 'senha-b');
        [$order, $payment] = $this->orderWithPayment($b, 'or_T14cross1');
        Http::fake([
            'api.pagar.me/core/v5/orders/or_T14cross1' => Http::response($this->remote('or_T14cross1', 'paid', 'paid'), 200),
        ]);

        $this->postNotice($a, 'or_T14cross1', $this->basic('senha-a'))
            ->assertOk()
            ->assertJson(['ok' => false]);

        $this->assertSame(PaymentStatus::UNPAID, $order->refresh()->payment_status);
        $this->assertSame('pending', $payment->refresh()->status);
        $this->assertSame(0, DB::table('payment_webhook_events')->count());
        Http::assertSent(fn ($request) => $request->method() === 'GET'
            && $request->url() === 'https://api.pagar.me/core/v5/orders/or_T14cross1'
            && $request->hasHeader('Authorization', 'Basic '.base64_encode('sk_test_secret_loja_a:')));
    }

    public function test_an_unknown_gateway_is_404_on_both_routes(): void
    {
        $store = $this->pagarmeTenant('loja', 'sk_test_secret_loja', 'senha');
        [$order, $payment] = $this->orderWithPayment($store, 'or_T14none01');
        Http::fake();

        $body = [
            'type' => 'order.paid',
            'data' => ['id' => 'or_T14none01', 'status' => 'paid'],
        ];

        $this->postJson('/webhooks/inexistente', $body)->assertNotFound();
        $this->postJson('/webhooks/inexistente/'.$store->id, $body, $this->basic('senha'))->assertNotFound();

        Http::assertNothingSent();
        $this->assertSame(PaymentStatus::UNPAID, $order->refresh()->payment_status);
        $this->assertSame('pending', $payment->refresh()->status);
    }

    public function test_the_applied_state_is_the_get_not_the_notice_text(): void
    {
        $store = $this->pagarmeTenant('loja', 'sk_test_secret_loja', 'senha');
        [$pendingOrder, $pendingPayment] = $this->orderWithPayment($store, 'or_T14pend01');
        [$paidOrder, $paidPayment] = $this->orderWithPayment($store, 'or_T14paid01');
        Http::fake([
            'api.pagar.me/core/v5/orders/or_T14pend01' => Http::response($this->remote('or_T14pend01', 'pending', 'pending'), 200),
            'api.pagar.me/core/v5/orders/or_T14paid01' => Http::response($this->remote('or_T14paid01', 'paid', 'paid'), 200),
        ]);

        $this->postNotice($store, 'or_T14pend01', $this->basic('senha'))->assertOk();

        $this->assertSame(PaymentStatus::UNPAID, $pendingOrder->refresh()->payment_status);
        $this->assertSame('pending', $pendingPayment->refresh()->status);

        $this->postNotice($store, 'or_T14paid01', $this->basic('senha'), [
            'type' => 'order.canceled',
            'data' => ['id' => 'or_T14paid01', 'status' => 'canceled'],
        ])->assertOk()->assertJson(['ok' => true, 'transitioned' => true]);

        $this->assertSame(PaymentStatus::PAID, $paidOrder->refresh()->payment_status);
        $this->assertSame('approved', $paidPayment->refresh()->status);
    }

    public function test_redelivery_does_not_apply_the_transition_again(): void
    {
        $store = $this->pagarmeTenant('loja', 'sk_test_secret_loja', 'senha');
        [$order, $payment] = $this->orderWithPayment($store, 'or_T14again1');
        Http::fake([
            'api.pagar.me/core/v5/orders/or_T14again1' => Http::response($this->remote('or_T14again1', 'paid', 'paid'), 200),
        ]);

        $transitions = [];
        $first = $this->postNotice($store, 'or_T14again1', $this->basic('senha'))
            ->assertOk()
            ->assertJson(['ok' => true]);
        $transitions[] = $first->json('transitioned');
        $stamp = $payment->refresh()->meta['last_webhook_at'] ?? null;
        $this->assertNotNull($stamp);

        $this->travel(5)->minutes();

        foreach (range(1, 2) as $_) {
            $again = $this->postNotice($store, 'or_T14again1', $this->basic('senha'))
                ->assertOk()
                ->assertJson(['ok' => true, 'transitioned' => false]);
            $transitions[] = $again->json('transitioned');
        }

        $this->assertSame([true, false, false], $transitions);
        $this->assertSame(1, DB::table('payment_webhook_events')->where('gateway_payment_id', 'or_T14again1')->count());
        $this->assertSame(PaymentStatus::PAID, $order->refresh()->payment_status);
        $this->assertSame('approved', $payment->refresh()->status);
        $this->assertSame($stamp, $payment->refresh()->meta['last_webhook_at']);
    }

    private function pagarmeTenant(string $slug, string $secret, string $password): Tenant
    {
        return Tenant::factory()->create([
            'slug' => $slug,
            'is_active' => true,
            'settings' => [
                'payment' => [
                    'pagarme' => [
                        'public_key' => 'pk_test_publica',
                        'secret_key' => EncryptionHelper::encryptIfNeeded($secret),
                        'webhook_password' => EncryptionHelper::encryptIfNeeded($password),
                    ],
                ],
            ],
        ]);
    }

    /**
     * @return array{0: Order, 1: Payment}
     */
    private function orderWithPayment(Tenant $tenant, string $paymentId): array
    {
        $order = Order::factory()->create([
            'tenant_id' => $tenant->id,
            'payment_status' => PaymentStatus::UNPAID,
            'payment_method' => 'pagarme_pix',
        ]);

        $payment = Payment::factory()->create([
            'tenant_id' => $tenant->id,
            'order_id' => $order->id,
            'gateway' => 'pagarme',
            'gateway_payment_id' => $paymentId,
            'amount_cents' => $order->total_cents,
            'status' => 'pending',
        ]);

        return [$order, $payment];
    }

    /** @return array<string, string> */
    private function basic(string $password): array
    {
        return ['Authorization' => 'Basic '.base64_encode('quitanda:'.$password)];
    }

    /**
     * @param  array<string, mixed>  $body
     */
    private function postNotice(Tenant $tenant, string $orderId, array $headers, array $body = []): TestResponse
    {
        return $this->postJson(
            '/webhooks/pagarme/'.$tenant->id,
            array_replace_recursive([
                'type' => 'order.paid',
                'data' => [
                    'id' => $orderId,
                    'status' => 'paid',
                ],
            ], $body),
            $headers,
        );
    }

    /** @return array<string, mixed> */
    private function remote(string $orderId, string $orderStatus, string $chargeStatus): array
    {
        return [
            'id' => $orderId,
            'status' => $orderStatus,
            'charges' => [[
                'id' => 'ch_'.substr($orderId, 3),
                'status' => $chargeStatus,
                'payment_method' => 'pix',
            ]],
        ];
    }
}
