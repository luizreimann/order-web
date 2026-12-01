<?php

namespace App\Gateways;

use App\Contracts\CancelsPayments;
use App\Contracts\PaymentCancellation;
use App\Contracts\PaymentGatewayInterface;
use App\Contracts\PaymentResult;
use App\Contracts\ReportsMissingPayments;
use App\Contracts\ValidatesPaymentIds;
use App\Contracts\WebhookEvent;
use App\Enums\PaymentMethod;
use App\Gateways\Concerns\ProcessesWebhooks;
use App\Gateways\Pagarme\OrderStatusMapper;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Tenant;
use App\Services\PaymentFailure;
use App\Support\EncryptionHelper;
use App\Support\Phone;
use App\Support\PixExpiration;
use App\Support\PixQr;
use App\Support\PixWindow;
use App\Support\WebhookSecurity;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Gateway Pagar.me sobre a Orders API v5 (`POST /orders`).
 *
 * Só fala com a API: não persiste pedido nem pagamento. O corpo é montado aqui.
 * O mesmo host vale para `sk_test_` e `sk_`. Basic usa a secret key como usuário
 * e senha vazia. Pix e cartão não enviam `notification_url`. Número, validade e
 * CVV não geram HTTP.
 *
 * O aviso autentica outro Basic: usuário `quitanda` e a senha cifrada da loja.
 * O id consultado é o da order (`or_` + alfanumérico). A charge (`ch_…`) fica em
 * `meta` e é o que o cancelamento apaga. O status sai de `getPayment`.
 */
class PagarmeGateway implements CancelsPayments, PaymentGatewayInterface, ReportsMissingPayments, ValidatesPaymentIds
{
    use ProcessesWebhooks;

    protected const API_BASE_URL = 'https://api.pagar.me/core/v5';

    /** Usuário do Basic do webhook. Não é segredo e não entra no JSON da loja. */
    private const WEBHOOK_USER = 'quitanda';

    /** `or_` + alfanumérico. `ch_…` é charge e não se consulta. */
    private const ORDER_ID_PATTERN = '/\Aor_[A-Za-z0-9]+\z/';

    /** Charge guardada em `meta`. O trecho depois de `ch_` não entra na URL se tiver outra forma. */
    private const CHARGE_ID_PATTERN = '/\Ach_[A-Za-z0-9_]+\z/';

    /** @var list<string> */
    private const WEBHOOK_EVENTS = [
        'order.paid',
        'order.payment_failed',
        'order.canceled',
        'charge.paid',
        'charge.pending',
        'charge.payment_failed',
        'charge.refunded',
    ];

    /** Chaves que trazem cartão aberto. Presentes no array, a cobrança não sai. */
    private const RAW_CARD_KEYS = [
        'number',
        'card_number',
        'cvv',
        'card_cvv',
        'security_code',
        'exp_month',
        'exp_year',
        'expiration_month',
        'expiration_year',
        'expiration_date',
        'expiration',
        'expiry',
        'expiry_month',
        'expiry_year',
        'validade',
        'validity',
    ];

    public function key(): string
    {
        return 'pagarme';
    }

    public function isConfigured(Tenant $tenant): bool
    {
        $publicKey = data_get($tenant->settings, 'payment.pagarme.public_key');

        return is_string($publicKey) && trim($publicKey) !== '' && $this->secretKey($tenant) !== null;
    }

    public function isLookupableId(string $paymentId): bool
    {
        return preg_match(self::ORDER_ID_PATTERN, $paymentId) === 1;
    }

    public function checkoutPayload(Tenant $tenant, PaymentMethod $method, int $totalCents, string $processPaymentUrl): array
    {
        $pix = $method === PaymentMethod::PAGARME_PIX;

        return [
            'provider' => 'pagarme',
            'publicKey' => data_get($tenant->settings, 'payment.pagarme.public_key'),
            'flow' => $pix ? 'direct' : 'card',
            'amount' => round($totalCents / 100, 2),
            'processPaymentUrl' => $processPaymentUrl,
            'pixExpirationSeconds' => $pix ? PixExpiration::seconds() : null,
            'pixWindowSeconds' => $pix ? PixWindow::seconds() : null,
        ];
    }

    public function createPayment(Tenant $tenant, Order $order, array $data): PaymentResult
    {
        if ($this->containsRawCard($data)) {
            return PaymentResult::failure('Dados de cartão não são aceitos.', null, ['error' => 'raw_card']);
        }

        $secret = $this->secretKey($tenant);
        if ($secret === null) {
            return PaymentResult::failure('Credenciais do Pagar.me não configuradas.', null, ['reason' => PaymentFailure::REASON_CONFIGURATION]);
        }

        $method = PaymentMethod::tryFrom((string) ($data['payment_method'] ?? ''));
        if ($method !== PaymentMethod::PAGARME_PIX && $method !== PaymentMethod::PAGARME_CREDIT_CARD) {
            return PaymentResult::failure('Método de pagamento inválido para o Pagar.me.', null, ['error' => 'invalid_payment_method']);
        }

        $body = $this->buildOrderBody($order, $method, $data);
        if ($body === null) {
            return $this->bodyRefusal($order, $method, $data);
        }

        $idempotencyKey = $data['idempotency_key'] ?? null;
        $headers = [];
        if (is_string($idempotencyKey) && $idempotencyKey !== '') {
            $headers['Idempotency-Key'] = $idempotencyKey;
        }

        $response = $this->request($secret, 'POST', '/orders', $body, $headers);

        if (! $response instanceof Response) {
            return PaymentResult::failure('Falha na comunicação com o Pagar.me.', null, ['reason' => PaymentFailure::REASON_UNREACHABLE]);
        }

        $json = $response->json();
        $payload = is_array($json) ? $this->orderPayload($json) : null;

        if ($payload !== null) {
            return $this->resultFromOrder($payload, is_string($idempotencyKey) ? $idempotencyKey : null);
        }

        if (! $response->successful()) {
            return PaymentResult::failure('Falha ao processar pagamento.', $response->status());
        }

        return PaymentResult::failure('Resposta inesperada do Pagar.me.', $response->status(), ['reason' => PaymentFailure::REASON_UNREACHABLE]);
    }

    /**
     * `GET /orders/{id}` respondeu 404: a order não existe para estas credenciais.
     * Rede, timeout, 5xx, 401/403 e qualquer outro status não são ausência.
     */
    public function paymentIsMissing(Tenant $tenant, string $paymentId): bool
    {
        $secret = $this->secretKey($tenant);

        if ($secret === null || ! $this->isLookupableId($paymentId)) {
            return false;
        }

        $response = $this->request($secret, 'GET', '/orders/'.$paymentId);

        return $response instanceof Response && $response->status() === 404;
    }

    public function getPayment(Tenant $tenant, string $paymentId): ?PaymentResult
    {
        $secret = $this->secretKey($tenant);

        if ($secret === null || ! $this->isLookupableId($paymentId)) {
            return null;
        }

        $response = $this->request($secret, 'GET', '/orders/'.$paymentId);

        if (! $response instanceof Response || ! $response->successful()) {
            return null;
        }

        $json = $response->json();
        $order = is_array($json) ? $this->orderPayload($json) : null;

        if ($order === null) {
            return null;
        }

        return $this->resultFromOrder($order, null);
    }

    /**
     * `DELETE /charges/{id}` da charge guardada em `meta`, sem corpo. A
     * `Idempotency-Key` é a que o chamador manda (`pix-expiry:{paymentId}`).
     *
     *  - 2xx: cancelada agora;
     *  - fora do 2xx, com status `canceled`: já estava;
     *  - 400 ou 412: a API recusou o estado;
     *  - rede, 5xx, 401/403 e o resto: indisponível.
     *
     * Nunca lança e nunca devolve sucesso quando a API não cancelou.
     */
    public function cancelPayment(Tenant $tenant, string $paymentId, string $idempotencyKey): PaymentCancellation
    {
        $secret = $this->secretKey($tenant);
        $chargeId = $this->storedChargeId($tenant, $paymentId);

        if ($secret === null || $chargeId === null) {
            return PaymentCancellation::unavailable();
        }

        $headers = [];

        if ($idempotencyKey !== '') {
            $headers['Idempotency-Key'] = $idempotencyKey;
        }

        $response = $this->request($secret, 'DELETE', '/charges/'.$chargeId, [], $headers);

        if (! $response instanceof Response) {
            return PaymentCancellation::unavailable();
        }

        return $this->cancellationFrom($response);
    }

    public function validateWebhook(Tenant $tenant, array $payload, array $headers): bool
    {
        $password = $this->webhookPassword($tenant);

        if ($password === null) {
            if (WebhookSecurity::secretlessBypassAllowed()) {
                return true;
            }

            Log::warning('Pagarme webhook: password not configured', [
                'gateway' => $this->key(),
                'tenant_id' => $tenant->id,
            ]);

            return false;
        }

        $credentials = $this->basicCredentials($this->headerValue($headers, 'authorization'));

        if ($credentials === null) {
            Log::warning('Pagarme webhook: Authorization Basic missing', [
                'gateway' => $this->key(),
                'tenant_id' => $tenant->id,
            ]);

            return false;
        }

        [$user, $given] = $credentials;
        $userOk = hash_equals(self::WEBHOOK_USER, $user);
        $passwordOk = hash_equals($password, $given);

        if ($userOk && $passwordOk) {
            return true;
        }

        Log::warning('Pagarme webhook: Basic auth rejected', [
            'gateway' => $this->key(),
            'tenant_id' => $tenant->id,
        ]);

        return false;
    }

    public function parseWebhook(array $payload, array $headers): WebhookEvent
    {
        $type = $payload['type'] ?? null;

        if (! is_string($type) || ! in_array($type, self::WEBHOOK_EVENTS, true)) {
            return WebhookEvent::ignored('Evento do Pagar.me fora da lista.');
        }

        $orderId = str_starts_with($type, 'charge.')
            ? data_get($payload, 'data.order.id')
            : data_get($payload, 'data.id');

        if (! is_string($orderId) || ! $this->isLookupableId($orderId)) {
            return WebhookEvent::ignored('Notificação do Pagar.me sem id de order.');
        }

        return WebhookEvent::payment($orderId);
    }

    public function testConnection(Tenant $tenant): bool
    {
        $secret = $this->secretKey($tenant);
        if ($secret === null) {
            return false;
        }

        try {
            $response = $this->request($secret, 'GET', '/orders', ['page' => 1, 'size' => 1]);
        } catch (\Throwable) {
            return false;
        }

        return $response instanceof Response && $response->successful();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>|null null = CPF, itens ou token insuficientes
     */
    private function buildOrderBody(Order $order, PaymentMethod $method, array $data): ?array
    {
        $document = $this->document($order);
        $items = $this->items($order);

        if ($document === null || $items === null) {
            return null;
        }

        $payment = [
            'payment_method' => $method === PaymentMethod::PAGARME_PIX ? 'pix' : 'credit_card',
            'amount' => (int) $order->total_cents,
        ];

        if ($method === PaymentMethod::PAGARME_PIX) {
            $payment['pix'] = ['expires_in' => PixExpiration::seconds()];
        } else {
            $token = $this->cardToken($data);
            if ($token === null) {
                return null;
            }

            $payment['credit_card'] = [
                'installments' => 1,
                'card_token' => $token,
            ];
        }

        $customer = array_filter([
            'name' => trim((string) $order->customer_name),
            'email' => trim((string) ($data['customer_email'] ?? '')),
            'type' => 'individual',
            'document' => $document,
            'phones' => $this->phones($order->customer_phone),
        ], fn ($value) => $value !== null && $value !== '');

        return [
            'code' => (string) $order->id,
            'items' => $items,
            'customer' => $customer,
            'payments' => [$payment],
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function bodyRefusal(Order $order, PaymentMethod $method, array $data): PaymentResult
    {
        if ($this->document($order) === null) {
            return PaymentResult::failure('CPF do pedido ausente.', null, ['error' => 'missing_document']);
        }

        if ($this->items($order) === null) {
            return PaymentResult::failure('Pedido sem itens cobráveis.', null, ['error' => 'missing_items']);
        }

        if ($method === PaymentMethod::PAGARME_CREDIT_CARD && $this->cardToken($data) === null) {
            return PaymentResult::failure('Dados do cartão ausentes.', null, ['error' => 'missing_card_token']);
        }

        return PaymentResult::failure('Não foi possível montar a cobrança.', null, ['error' => 'invalid_order']);
    }

    private function document(Order $order): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $order->customer_document) ?? '';

        return strlen($digits) === 11 ? $digits : null;
    }

    /**
     * Linhas do pedido, amount em centavos. A soma é `total_cents`: a API cobra a
     * soma dos itens, e taxa ou desconto ajustam o último item para o total do pedido.
     *
     * @return list<array{amount: int, description: string, quantity: int, code: string}>|null
     */
    private function items(Order $order): ?array
    {
        $items = [];

        foreach ($order->items()->orderBy('created_at')->orderBy('id')->get() as $line) {
            /** @var OrderItem $line */
            $quantity = (int) $line->quantity;
            $amount = (int) $line->unit_price_cents;
            $description = trim((string) $line->name);

            if ($quantity < 1 || $description === '') {
                continue;
            }

            $items[] = [
                'amount' => $amount,
                'description' => $description,
                'quantity' => $quantity,
                'code' => (string) $line->id,
            ];
        }

        return $this->itemsAtTotal($items, (int) $order->total_cents);
    }

    /**
     * @param  list<array{amount: int, description: string, quantity: int, code: string}>  $items
     * @return list<array{amount: int, description: string, quantity: int, code: string}>|null
     */
    private function itemsAtTotal(array $items, int $target): ?array
    {
        if ($target < 1 || $items === []) {
            return null;
        }

        $delta = $target - $this->itemsTotal($items);
        $index = count($items) - 1;

        while ($delta !== 0 && $index >= 0) {
            $item = $items[$index];
            $quantity = $item['quantity'];
            $extended = $item['amount'] * $quantity + $delta;

            if ($extended >= $quantity && $extended % $quantity === 0) {
                $items[$index]['amount'] = intdiv($extended, $quantity);
                $delta = 0;
                break;
            }

            if ($quantity > 1 && $item['amount'] + $delta >= 1) {
                $items[$index]['quantity'] = $quantity - 1;
                array_splice($items, $index + 1, 0, [[
                    'amount' => $item['amount'] + $delta,
                    'description' => $item['description'],
                    'quantity' => 1,
                    'code' => $item['code'],
                ]]);
                $delta = 0;
                break;
            }

            if ($quantity === 1 && $extended >= 1) {
                $items[$index]['amount'] = $extended;
                $delta = 0;
                break;
            }

            $delta = $extended;
            array_splice($items, $index, 1);
            $index--;
        }

        if ($delta !== 0 || $items === []) {
            return null;
        }

        return $items;
    }

    /**
     * @param  list<array{amount: int, quantity: int}>  $items
     */
    private function itemsTotal(array $items): int
    {
        $total = 0;

        foreach ($items as $item) {
            $total += $item['amount'] * $item['quantity'];
        }

        return $total;
    }

    /**
     * @return array<string, array{country_code: string, area_code: string, number: string}>|null
     */
    private function phones(?string $phone): ?array
    {
        if (! Phone::isValid($phone)) {
            return null;
        }

        $national = Phone::normalize($phone);
        $key = strlen($national) === 11 ? 'mobile_phone' : 'home_phone';

        return [
            $key => [
                'country_code' => '55',
                'area_code' => substr($national, 0, 2),
                'number' => substr($national, 2),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function cardToken(array $data): ?string
    {
        foreach ([$data['card_token'] ?? null, data_get($data, 'formData.card_token')] as $token) {
            if (is_string($token) && trim($token) !== '') {
                return trim($token);
            }
        }

        return null;
    }

    /**
     * @param  array<mixed>  $data
     */
    private function containsRawCard(array $data): bool
    {
        foreach ($data as $key => $value) {
            if (is_string($key) && in_array(strtolower($key), self::RAW_CARD_KEYS, true)) {
                return true;
            }

            if (is_array($value) && $this->containsRawCard($value)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $json
     * @return array<string, mixed>|null
     */
    private function orderPayload(array $json): ?array
    {
        $id = $json['id'] ?? null;
        $status = $json['status'] ?? null;

        if (! is_string($id) || $id === '' || ! is_string($status) || $status === '') {
            return null;
        }

        return $json;
    }

    /**
     * @param  array<string, mixed>  $order
     */
    private function resultFromOrder(array $order, ?string $idempotencyKey): PaymentResult
    {
        $mapped = OrderStatusMapper::map($order);
        $chargeId = data_get($order, 'charges.0.id');
        $chargeId = is_string($chargeId) && $chargeId !== '' ? $chargeId : null;
        $pix = $this->pixData($order);

        if ($mapped['note'] !== null) {
            Log::warning('payment.gateway.status_not_in_table', [
                'gateway' => $this->key(),
                'note' => $mapped['note'],
                'order_status' => $mapped['raw']['order_status'],
                'charge_status' => $mapped['raw']['charge_status'],
            ]);
        }

        return PaymentResult::success(
            paymentId: (string) $order['id'],
            status: $mapped['status']->value,
            statusDetail: $mapped['detail'],
            meta: array_filter([
                'idempotency_key' => $idempotencyKey,
                'payment_id' => (string) $order['id'],
                'transaction_id' => $chargeId,
                'payment_method_id' => $this->chargeMethod($order),
                'point_of_interaction' => $pix !== null ? ['transaction_data' => $pix] : null,
                'gateway_details' => array_filter([
                    'order_status' => $mapped['raw']['order_status'],
                    'charge_status' => $mapped['raw']['charge_status'],
                    'order_id' => (string) $order['id'],
                    'charge_id' => $chargeId,
                    'note' => $mapped['note'],
                ], fn ($value) => $value !== null),
            ], fn ($value) => $value !== null),
        );
    }

    /**
     * @param  array<string, mixed>  $order
     * @return array{qr_code: string, qr_code_base64?: string}|null
     */
    private function pixData(array $order): ?array
    {
        $emv = data_get($order, 'charges.0.last_transaction.qr_code');

        if (! is_string($emv) || trim($emv) === '') {
            return null;
        }

        $emv = trim($emv);
        $png = PixQr::base64($emv);
        $data = ['qr_code' => $emv];

        if (is_string($png) && $png !== '') {
            $data['qr_code_base64'] = $png;
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $order
     */
    private function chargeMethod(array $order): ?string
    {
        $method = data_get($order, 'charges.0.payment_method');

        return is_string($method) && $method !== '' ? $method : null;
    }

    private function secretKey(Tenant $tenant): ?string
    {
        $secret = EncryptionHelper::decryptIfNeeded(data_get($tenant->settings, 'payment.pagarme.secret_key'));

        return is_string($secret) && $secret !== '' ? $secret : null;
    }

    private function webhookPassword(Tenant $tenant): ?string
    {
        $password = EncryptionHelper::decryptIfNeeded(data_get($tenant->settings, 'payment.pagarme.webhook_password'));

        return is_string($password) && $password !== '' ? $password : null;
    }

    /**
     * Charge da order deste tenant. `gateway_details.charge_id` ganha de `transaction_id`.
     */
    private function storedChargeId(Tenant $tenant, string $paymentId): ?string
    {
        if (! $this->isLookupableId($paymentId)) {
            return null;
        }

        $payment = Payment::query()
            ->forTenant($tenant->id)
            ->where('gateway', $this->key())
            ->where('gateway_payment_id', $paymentId)
            ->first();

        if (! $payment instanceof Payment) {
            return null;
        }

        foreach ([
            data_get($payment->meta, 'gateway_details.charge_id'),
            data_get($payment->meta, 'transaction_id'),
        ] as $chargeId) {
            if (is_string($chargeId) && preg_match(self::CHARGE_ID_PATTERN, $chargeId) === 1) {
                return $chargeId;
            }
        }

        return null;
    }

    private function cancellationFrom(Response $response): PaymentCancellation
    {
        $json = $response->json();
        $json = is_array($json) ? $json : [];
        $status = $this->stringAt($json, 'status') ?? $this->stringAt($json, 'data.status');

        if ($response->successful()) {
            return PaymentCancellation::canceled();
        }

        if (is_string($status) && strtolower($status) === 'canceled') {
            return PaymentCancellation::alreadyCanceled();
        }

        if (in_array($response->status(), [400, 412], true)) {
            return PaymentCancellation::notCancelable($status, $this->stringAt($json, 'message'));
        }

        return PaymentCancellation::unavailable($response->status(), $this->stringAt($json, 'message'));
    }

    /**
     * @param  array<mixed>  $json
     */
    private function stringAt(array $json, string $path): ?string
    {
        $value = data_get($json, $path);

        return is_string($value) && $value !== '' ? $value : null;
    }

    /**
     * @param  array<string, mixed>  $headers
     */
    private function headerValue(array $headers, string $name): string
    {
        $lower = strtolower($name);
        $value = $headers[$lower] ?? $headers[$name] ?? $headers[ucwords($lower, '-')] ?? '';

        return is_string($value) ? trim($value) : '';
    }

    /**
     * @return array{0: string, 1: string}|null
     */
    private function basicCredentials(string $header): ?array
    {
        if (preg_match('/\ABasic\s+(\S+)\z/i', $header, $matches) !== 1) {
            return null;
        }

        $decoded = base64_decode($matches[1], true);

        if ($decoded === false || ! str_contains($decoded, ':')) {
            return null;
        }

        [$user, $password] = explode(':', $decoded, 2);

        return [$user, $password];
    }

    /**
     * @param  array<string, mixed>  $payload  corpo no POST; query no GET
     * @param  array<string, string>  $headers
     */
    private function request(string $secret, string $method, string $endpoint, array $payload = [], array $headers = [])
    {
        $pending = Http::withBasicAuth($secret, '')
            ->withHeaders(array_merge(['Accept' => 'application/json'], $headers))
            ->timeout(30)
            ->connectTimeout(10);

        $url = self::API_BASE_URL.$endpoint;

        try {
            return match (strtoupper($method)) {
                'GET' => $pending->get($url, $payload),
                'POST' => $pending->post($url, $payload),
                'DELETE' => $pending->delete($url),
                default => null,
            };
        } catch (\Throwable) {
            // A mensagem do client pode carregar a secret key. Sem resposta e sem log.
            return null;
        }
    }
}
