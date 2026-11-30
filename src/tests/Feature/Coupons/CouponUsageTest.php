<?php

namespace Tests\Feature\Coupons;

use App\Enums\CouponStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\CouponException;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderCoupon;
use App\Models\Product;
use App\Models\Tenant;
use App\Services\CartService;
use App\Services\OrderService;
use Carbon\Carbon;
use Illuminate\Database\Connection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Limite do cupom e do telefone contam pedido não cancelado. A corrida do último
 * uso é outro processo PHP; duas chamadas no mesmo processo não provam o lock.
 */
class CouponUsageTest extends TestCase
{
    use RefreshDatabase;

    private OrderService $orders;

    private CartService $cart;

    private Tenant $tenant;

    private ?Connection $raceAdmin = null;

    private ?string $raceTenantId = null;

    private const MASK = '(11) 98888-7777';

    private const CANONICAL = '11988887777';

    private const OTHER_MASK = '(11) 97777-6666';

    protected function setUp(): void
    {
        parent::setUp();

        $this->orders = new OrderService;
        $this->cart = new CartService;
        $this->tenant = Tenant::factory()->create(['settings' => [
            'pickup' => ['enabled' => true, 'fee_cents' => 0],
        ]]);
    }

    protected function tearDown(): void
    {
        try {
            $this->cleanupRaceTenant();
        } finally {
            parent::tearDown();
        }
    }

    public function test_coupon_limit_counts_only_orders_that_are_not_cancelled(): void
    {
        $product = $this->product();
        $coupon = $this->percentCoupon('LIMITE', ['usage_limit' => 1]);

        foreach ([OrderStatus::PENDING, OrderStatus::CONFIRMED, OrderStatus::DONE] as $status) {
            $prior = $this->priorUse($coupon, $status);
            $this->assertCouponRefused($product, ['LIMITE'], 'esgotado');
            $this->assertSame(1, Order::query()->count());
            $prior->delete();
        }

        $this->priorUse($coupon, OrderStatus::CANCELLED);
        $order = $this->place($product, ['LIMITE']);

        $this->assertSame(500, $order->discount_cents);
        $this->assertSame(2, Order::query()->count());
    }

    public function test_phone_limit_counts_only_non_cancelled_orders_of_that_canonical_phone(): void
    {
        $product = $this->product();
        $coupon = $this->percentCoupon('CLIENTE', ['usage_limit_per_customer' => 1]);

        foreach ([OrderStatus::PENDING, OrderStatus::CONFIRMED, OrderStatus::DONE] as $status) {
            $prior = $this->priorUse($coupon, $status, self::CANONICAL);
            $this->assertCouponRefused($product, ['CLIENTE'], 'você já usou');
            $prior->delete();
        }

        $this->priorUse($coupon, OrderStatus::CANCELLED, self::CANONICAL);

        $first = $this->place($product, ['CLIENTE'], self::MASK);
        $this->assertSame(self::CANONICAL, OrderCoupon::query()->where('order_id', $first->id)->value('customer_phone'));

        $other = $this->place($product, ['CLIENTE'], self::OTHER_MASK);
        $this->assertSame(500, $other->discount_cents);

        $this->assertCouponRefused($product, ['CLIENTE'], 'você já usou', self::CANONICAL);

        // Cancelar devolve o uso daquele telefone uma vez. O outro telefone não entra na conta.
        $this->orders->updateOrder($first, OrderStatus::CANCELLED, PaymentStatus::UNPAID, $first->payment_method);
        $this->assertNotNull(OrderCoupon::query()->where('order_id', $first->id)->first());

        $again = $this->place($product, ['CLIENTE'], self::CANONICAL);
        $this->assertSame(500, $again->discount_cents);
        $this->assertCouponRefused($product, ['CLIENTE'], 'você já usou');
    }

    public function test_payment_cancellation_frees_the_use_once(): void
    {
        // O pagamento cancela por OrderService::updateOrder, o mesmo método de PaymentService.
        $product = $this->product();
        $coupon = $this->percentCoupon('PAG', ['usage_limit' => 1]);
        $first = $this->place($product, ['PAG']);
        $row = OrderCoupon::query()->where('order_id', $first->id)->firstOrFail();

        $this->assertCouponRefused($product, ['PAG'], 'esgotado');

        $first = $this->orders->updateOrder($first, OrderStatus::CANCELLED, PaymentStatus::UNPAID, $first->payment_method);
        $first = $this->orders->updateOrder($first, OrderStatus::CANCELLED, PaymentStatus::UNPAID, $first->payment_method);

        $this->assertSame(OrderStatus::CANCELLED, $first->status);
        $this->assertSame($coupon->id, $row->fresh()->coupon_id);
        $this->assertSame('PAG', $row->fresh()->code);
        $this->assertSame(500, $row->fresh()->discount_cents);

        $second = $this->place($product, ['PAG']);
        $this->assertSame(500, $second->discount_cents);
        $this->assertCouponRefused($product, ['PAG'], 'esgotado');
        $this->assertSame(2, OrderCoupon::query()->count());
    }

    public function test_reopening_above_the_limit_keeps_the_order_cancelled(): void
    {
        $product = $this->product();
        $coupon = $this->percentCoupon('REABRE', ['usage_limit' => 2]);
        $first = $this->place($product, ['REABRE']);
        $second = $this->place($product, ['REABRE']);

        $first = $this->orders->updateOrder($first, OrderStatus::CANCELLED, PaymentStatus::UNPAID, $first->payment_method);
        $coupon->update(['usage_limit' => 1]);

        try {
            $this->orders->updateOrder($first, OrderStatus::PENDING, PaymentStatus::UNPAID, $first->payment_method);
            $this->fail('reabrir acima do limite do cupom não pode sair de cancelado');
        } catch (CouponException $e) {
            $this->assertSame('esgotado', $e->getMessage());
            $this->assertSame(['status' => 'esgotado'], $e->errors);
        }

        $this->assertSame(OrderStatus::CANCELLED, $first->fresh()->status);
        $this->assertSame(500, $first->fresh()->discount_cents);
        $this->assertSame(500, $second->fresh()->discount_cents);
        $this->assertSame(1, OrderCoupon::query()->where('order_id', $first->id)->count());

        $phoneCoupon = $this->percentCoupon('FONE', ['usage_limit_per_customer' => 1]);
        $phoneOrder = $this->place($product, ['FONE'], self::MASK);
        $this->orders->updateOrder($phoneOrder, OrderStatus::CANCELLED, PaymentStatus::UNPAID, $phoneOrder->payment_method);
        $this->place($product, ['FONE'], self::CANONICAL);

        try {
            $this->orders->updateOrder($phoneOrder->fresh(), OrderStatus::CONFIRMED, PaymentStatus::UNPAID, $phoneOrder->payment_method);
            $this->fail('reabrir acima do limite do telefone não pode sair de cancelado');
        } catch (CouponException $e) {
            $this->assertSame('você já usou', $e->getMessage());
            $this->assertSame(['status' => 'você já usou'], $e->errors);
        }

        $this->assertSame(OrderStatus::CANCELLED, $phoneOrder->fresh()->status);
        $this->assertSame(500, $phoneOrder->fresh()->discount_cents);
    }

    public function test_reopening_keeps_the_recorded_discount_and_a_deleted_coupon_does_not_block(): void
    {
        $product = $this->product();
        $other = $this->product();
        $category = Category::factory()->create(['tenant_id' => $this->tenant->id]);
        $coupon = $this->percentCoupon('VELHO', [
            'usage_limit' => 1,
            'usage_limit_per_customer' => 1,
        ]);
        $order = $this->place($product, ['VELHO'], self::MASK);

        $this->orders->updateOrder($order, OrderStatus::CANCELLED, PaymentStatus::UNPAID, $order->payment_method);

        $coupon->update([
            'status' => CouponStatus::DRAFT,
            'expires_on' => Carbon::now('America/Sao_Paulo')->subDay()->toDateString(),
            'minimum_subtotal_cents' => 9_999_999,
            'exclude_sale_items' => true,
            'phones' => ['11900000000'],
            'percent_bps' => 5000,
        ]);
        $product->update(['compare_at_cents' => 9000]);
        $coupon->products()->attach($other->id);
        $coupon->categories()->attach($category->id);

        $reopened = $this->orders->updateOrder(
            $order->fresh(),
            OrderStatus::PENDING,
            PaymentStatus::UNPAID,
            $order->payment_method,
        );

        $this->assertSame(OrderStatus::PENDING, $reopened->status);
        $this->assertSame(500, $reopened->discount_cents);
        $row = OrderCoupon::query()->where('order_id', $order->id)->firstOrFail();
        $this->assertSame(500, $row->discount_cents);
        $this->assertSame('VELHO', $row->code);
        $this->assertSame($coupon->id, $row->coupon_id);

        $goneCoupon = $this->percentCoupon('SUMIU', ['usage_limit' => 1]);
        $gone = $this->place($product, ['SUMIU']);
        $this->orders->updateOrder($gone, OrderStatus::CANCELLED, PaymentStatus::UNPAID, $gone->payment_method);
        $goneCoupon->delete();

        $goneRow = OrderCoupon::query()->where('order_id', $gone->id)->firstOrFail();
        $this->assertNull($goneRow->coupon_id);
        $this->assertSame('SUMIU', $goneRow->code);
        $this->assertSame(500, $gone->fresh()->discount_cents);

        $replacement = $this->percentCoupon('SUMIU', ['usage_limit' => 1, 'percent_bps' => 5000]);
        $this->priorUse($replacement, OrderStatus::PENDING);

        $reopenedGone = $this->orders->updateOrder(
            $gone->fresh(),
            OrderStatus::PENDING,
            PaymentStatus::UNPAID,
            $gone->payment_method,
        );

        $this->assertSame(OrderStatus::PENDING, $reopenedGone->status);
        $this->assertSame(500, $reopenedGone->discount_cents);
        $this->assertSame(500, $goneRow->fresh()->discount_cents);
        $this->assertNull($goneRow->fresh()->coupon_id);
        $this->assertSame('SUMIU', $goneRow->fresh()->code);
    }

    public function test_a_coupon_exhausted_between_apply_and_close_does_not_save_and_leaves_the_session(): void
    {
        $product = $this->product();
        $this->cart->add($this->tenant, $product->id);
        $coupon = $this->percentCoupon('MEIO', ['usage_limit' => 1]);
        $this->assertNull($this->cart->applyCoupon($this->tenant, 'meio'));
        $this->assertSame(['MEIO'], $this->cart->coupons($this->tenant));

        $this->priorUse($coupon, OrderStatus::CONFIRMED);

        try {
            $this->place($product, $this->cart->coupons($this->tenant));
            $this->fail('cupom esgotado entre aplicar e fechar não pode gravar o pedido');
        } catch (CouponException $e) {
            $this->assertSame('esgotado', $e->getMessage());
            $this->assertSame(['coupon' => 'esgotado'], $e->errors);
            $this->assertSame(['MEIO'], $this->cart->coupons($this->tenant));
            $this->cart->removeCoupon($this->tenant, 'MEIO');
        }

        $this->assertSame([], $this->cart->coupons($this->tenant));
        $this->assertSame([], session()->get(CartService::couponsKey($this->tenant)));
        $this->assertSame(1, Order::query()->count());
        $this->assertSame(1, OrderCoupon::query()->count());
    }

    public function test_two_closes_on_the_last_use_let_exactly_one_order_through(): void
    {
        $this->bootRaceAdmin();
        $productId = $this->seedRaceCatalog();

        $results = $this->runRace($productId, 'ULTIMO', clients: 2);

        $this->assertSame(['ok' => 1, 'refused' => 1], $this->outcomes($results), json_encode($results));

        $refused = array_values(array_filter(
            $results,
            fn (array $result): bool => $result['result'] === 'refused',
        ));
        $ok = array_values(array_filter(
            $results,
            fn (array $result): bool => $result['result'] === 'ok',
        ));

        $this->assertSame('coupon', $refused[0]['field']);
        $this->assertSame('esgotado', $refused[0]['message']);
        $this->assertSame(1, $this->raceAdmin->table('orders')->where('tenant_id', $this->raceTenantId)->count());
        $this->assertSame(1, $this->raceAdmin->table('order_coupons')->where('tenant_id', $this->raceTenantId)->count());
        $this->assertSame('ULTIMO', $this->raceAdmin->table('order_coupons')->where('tenant_id', $this->raceTenantId)->value('code'));
        $this->assertSame(
            $ok[0]['order_id'],
            $this->raceAdmin->table('orders')->where('tenant_id', $this->raceTenantId)->value('id'),
        );
    }

    private function product(): Product
    {
        return Product::factory()->create([
            'tenant_id' => $this->tenant->id,
            'price_cents' => 5000,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function percentCoupon(string $code, array $overrides = []): Coupon
    {
        return Coupon::factory()->create(array_merge([
            'tenant_id' => $this->tenant->id,
            'code' => $code,
            'status' => CouponStatus::PUBLISHED,
        ], $overrides));
    }

    private function priorUse(Coupon $coupon, OrderStatus $status, ?string $phone = null): Order
    {
        $order = Order::factory()->create([
            'tenant_id' => $this->tenant->id,
            'status' => $status,
            'customer_phone' => $phone,
        ]);

        OrderCoupon::query()->create([
            'tenant_id' => $this->tenant->id,
            'order_id' => $order->id,
            'coupon_id' => $coupon->id,
            'code' => $coupon->code,
            'discount_cents' => 100,
            'free_shipping' => false,
            'customer_phone' => $phone,
            'position' => 0,
        ]);

        return $order;
    }

    /**
     * @param  list<string>  $codes
     */
    private function place(Product $product, array $codes, string $phone = self::MASK): Order
    {
        return $this->orders->createFromCart(
            $this->tenant,
            ['name' => 'Ana', 'email' => 'ana@example.com', 'phone' => $phone],
            [['product_id' => $product->id, 'qty' => 1]],
            'cash_on_delivery',
            [],
            ['type' => 'pickup'],
            [],
            $codes,
        );
    }

    /**
     * @param  list<string>  $codes
     */
    private function assertCouponRefused(Product $product, array $codes, string $message, string $phone = self::MASK): void
    {
        try {
            $this->place($product, $codes, $phone);
            $this->fail($message);
        } catch (CouponException $e) {
            $this->assertSame($message, $e->getMessage());
            $this->assertSame(['coupon' => $message], $e->errors);
        }
    }

    private function bootRaceAdmin(): void
    {
        $this->assertSame('pgsql', DB::connection()->getDriverName());

        Config::set('database.connections.coupon_admin', Config::get('database.connections.pgsql'));
        DB::purge('coupon_admin');
        $this->raceAdmin = DB::connection('coupon_admin');
        $this->raceTenantId = (string) Str::uuid();
    }

    private function seedRaceCatalog(): string
    {
        $now = now();
        $productId = (string) Str::uuid();

        $this->raceAdmin->insert(
            'insert into tenants (id, name, slug, is_active, settings, created_at, updated_at) values (?, ?, ?, ?, ?::jsonb, ?, ?)',
            [
                $this->raceTenantId,
                'Concorrência de cupom',
                'cupom-'.substr((string) $this->raceTenantId, 0, 8),
                true,
                json_encode([
                    'pickup' => ['enabled' => true, 'fee_cents' => 0],
                    'business_hours' => ['timezone' => 'America/Sao_Paulo'],
                ], JSON_THROW_ON_ERROR),
                $now,
                $now,
            ],
        );

        $this->raceAdmin->table('products')->insert([
            'id' => $productId,
            'tenant_id' => $this->raceTenantId,
            'name' => 'Bolo',
            'slug' => 'bolo-'.substr($productId, 0, 8),
            'price_cents' => 5000,
            'is_active' => true,
            'track_inventory' => false,
            'stock_quantity' => null,
            'min_days_notice' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->raceAdmin->table('coupons')->insert([
            'id' => (string) Str::uuid(),
            'tenant_id' => $this->raceTenantId,
            'code' => 'ULTIMO',
            'status' => 'published',
            'discount_type' => 'percent',
            'percent_bps' => 1000,
            'usage_limit' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $productId;
    }

    /**
     * @return array{proc: resource, pipes: array<int, resource>, out: string, err: string}
     */
    private function spawn(string $productId, string $couponCode, int $advisoryKey): array
    {
        $cmd = [
            PHP_BINARY,
            __DIR__.'/Support/place_coupon_order_child.php',
            (string) $this->raceTenantId,
            $productId,
            $couponCode,
            (string) $advisoryKey,
        ];

        $env = array_merge(getenv(), ['APP_ENV' => 'testing']);

        $proc = proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, $env);
        $this->assertIsResource($proc, 'não foi possível iniciar o processo-filho');
        stream_set_blocking($pipes[1], false);
        stream_set_blocking($pipes[2], false);

        return ['proc' => $proc, 'pipes' => $pipes, 'out' => '', 'err' => ''];
    }

    /**
     * @param  list<array<string, mixed>>  $children
     * @return list<array<string, mixed>>
     */
    private function collect(array $children, int $timeoutSeconds = 60): array
    {
        $deadline = microtime(true) + $timeoutSeconds;

        while (true) {
            $running = false;
            foreach ($children as &$c) {
                $c['out'] .= (string) stream_get_contents($c['pipes'][1]);
                $c['err'] .= (string) stream_get_contents($c['pipes'][2]);
                if (proc_get_status($c['proc'])['running']) {
                    $running = true;
                }
            }
            unset($c);

            if (! $running) {
                break;
            }
            if (microtime(true) > $deadline) {
                foreach ($children as $c) {
                    proc_terminate($c['proc']);
                }
                $this->fail('timeout aguardando processos-filho (deadlock?)');
            }
            usleep(20_000);
        }

        $results = [];
        foreach ($children as $c) {
            $c['out'] .= (string) stream_get_contents($c['pipes'][1]);
            $c['err'] .= (string) stream_get_contents($c['pipes'][2]);
            fclose($c['pipes'][1]);
            fclose($c['pipes'][2]);
            proc_close($c['proc']);

            $line = trim(strrchr("\n".trim($c['out']), "\n") ?: '');
            $decoded = json_decode($line, true);
            $this->assertIsArray($decoded, "saída inesperada do filho: [{$c['out']}] stderr: [{$c['err']}]");
            $results[] = $decoded;
        }

        return $results;
    }

    /**
     * @param  list<array<string, mixed>>  $results
     * @return array<string, int>
     */
    private function outcomes(array $results): array
    {
        $counts = array_count_values(array_column($results, 'result'));
        ksort($counts);

        return $counts;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function runRace(string $productId, string $couponCode, int $clients): array
    {
        // Um argumento só. O lock do cupom é lockForUpdate() na linha, dentro da transação.
        $key = random_int(1_000_000, 2_000_000_000);

        $this->raceAdmin->select('select pg_advisory_lock(?)', [$key]);

        $children = [];
        for ($i = 0; $i < $clients; $i++) {
            $children[] = $this->spawn($productId, $couponCode, $key);
        }

        $deadline = microtime(true) + 60;
        do {
            $waiting = (int) $this->raceAdmin->selectOne(
                "select count(*) as n from pg_locks where locktype = 'advisory' and not granted and objid = ?",
                [$key & 0xFFFFFFFF]
            )->n;
            usleep(20_000);
        } while ($waiting < $clients && microtime(true) < $deadline);

        $this->assertSame($clients, $waiting, 'nem todos os processos chegaram à barreira');

        $this->raceAdmin->select('select pg_advisory_unlock(?)', [$key]);

        return $this->collect($children);
    }

    private function cleanupRaceTenant(): void
    {
        if (! $this->raceAdmin instanceof Connection || $this->raceTenantId === null) {
            return;
        }

        $admin = $this->raceAdmin;
        $tenantId = $this->raceTenantId;

        try {
            if ($admin->transactionLevel() > 0) {
                $admin->rollBack();
            }
            $admin->table('order_coupons')->where('tenant_id', $tenantId)->delete();
            $admin->table('order_items')->where('tenant_id', $tenantId)->delete();
            $admin->table('orders')->where('tenant_id', $tenantId)->delete();
            $admin->table('customers')->where('tenant_id', $tenantId)->delete();
            $admin->table('tenant_counters')->where('tenant_id', $tenantId)->delete();
            $admin->table('products')->where('tenant_id', $tenantId)->delete();
            $admin->table('coupons')->where('tenant_id', $tenantId)->delete();
            $admin->table('tenants')->where('id', $tenantId)->delete();
            $admin->disconnect();
        } finally {
            $this->raceAdmin = null;
            $this->raceTenantId = null;
        }
    }
}
