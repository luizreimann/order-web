<?php

namespace Tests\Feature\Orders;

use App\Enums\Role;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\User;
use App\Services\CustomerAuthService;
use App\Services\OrderService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * O checkout que chama createFromCart grava o CPF canônico de 11 dígitos.
 * CNPJ, dígitos iguais, texto e vazio não criam pedido. O documento da loja
 * não entra na coluna. Pedido antigo fica null. Outra loja não lê esse CPF.
 * A ficha da loja e a ficha da conta mostram a máscara e não editam o campo.
 */
class OrderCustomerDocumentTest extends TestCase
{
    use RefreshDatabase;

    private OrderService $service;

    private Tenant $tenant;

    private Product $product;

    private const CUSTOMER = ['name' => 'Ana', 'email' => 'ana@example.com', 'phone' => '11999990000'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new OrderService;
        $this->tenant = Tenant::factory()->create();
        $this->product = Product::factory()->create(['tenant_id' => $this->tenant->id, 'price_cents' => 2000]);
    }

    /**
     * @param  array<string, mixed>  $customer
     */
    private function place(array $customer = []): Order
    {
        return $this->service->createFromCart(
            $this->tenant,
            array_merge(self::CUSTOMER, $customer),
            [['product_id' => $this->product->id, 'qty' => 1]],
            'cash_on_delivery',
        );
    }

    /**
     * @return array{0: int, 1: int, 2: int, 3: int}
     */
    private function snapshotOfWrites(): array
    {
        return [
            Order::withoutTenantScope()->count(),
            DB::table('customers')->count(),
            DB::table('tenant_counters')->count(),
            (int) DB::table('tenant_counters')->where('tenant_id', $this->tenant->id)->sum('value'),
        ];
    }

    public function test_create_from_cart_stores_the_canonical_cpf(): void
    {
        $masked = $this->place(['document' => '390.533.447-05']);
        $digits = $this->place(['document' => '39053344705']);

        $this->assertSame('39053344705', $masked->fresh()->customer_document);
        $this->assertSame('39053344705', $digits->fresh()->customer_document);
    }

    public function test_cnpj_repeated_digits_and_empty_do_not_create_an_order(): void
    {
        $cases = [
            ['document' => '27.776.980/0001-75'],
            ['document' => '27776980000175'],
            ['document' => '111.111.111-11'],
            ['document' => ''],
            ['document' => 'texto livre'],
            [],
        ];

        foreach ($cases as $customer) {
            $before = $this->snapshotOfWrites();

            try {
                $this->place($customer);
                $this->fail('CPF inválido não pode virar pedido');
            } catch (ValidationException $e) {
                $this->assertSame(['Informe um CPF válido.'], $e->errors()['customer_document']);
            }

            $this->assertSame($before, $this->snapshotOfWrites(), 'nada gravado, número do pedido intacto');
        }
    }

    public function test_the_store_document_does_not_fill_the_column(): void
    {
        $settings = $this->tenant->settings ?? [];
        $settings['store']['document'] = '27776980000175';
        $this->tenant->update(['settings' => $settings]);
        $this->tenant->refresh();

        $order = $this->place(['document' => '390.533.447-05']);

        $this->assertSame('39053344705', $order->fresh()->customer_document);

        $before = $this->snapshotOfWrites();

        try {
            $this->place(['document' => '']);
            $this->fail('vazio não usa o documento da loja');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('customer_document', $e->errors());
        }

        $this->assertSame($before, $this->snapshotOfWrites());
    }

    public function test_an_order_that_already_existed_stays_null(): void
    {
        $order = Order::factory()->create(['tenant_id' => $this->tenant->id]);

        $this->assertNull($order->fresh()->customer_document);
    }

    public function test_another_store_does_not_read_this_cpf(): void
    {
        $order = $this->place(['document' => '390.533.447-05']);
        $other = Tenant::factory()->create();

        app(TenantContext::class)->set($other);

        $this->assertNull(Order::query()->find($order->id));
        $this->assertSame(0, Order::query()->where('customer_document', '39053344705')->count());

        app(TenantContext::class)->set($this->tenant);

        $this->assertSame('39053344705', Order::query()->findOrFail($order->id)->customer_document);
    }

    public function test_the_store_sheet_and_the_account_sheet_show_the_formatted_cpf_and_do_not_edit_it(): void
    {
        $this->withoutVite();
        $this->tenant->update(['slug' => 'loja-cpf']);

        $order = $this->place(['document' => '390.533.447-05']);

        foreach ([$this->storeSheet($order), $this->accountSheet($order)] as $html) {
            $this->assertSame(1, substr_count($html, 'id="customerDocument"'));
            $this->assertStringContainsString('390.533.447-05', $html);
            $this->assertSheetDoesNotEditTheDocument($html);
        }

        $this->assertSame('39053344705', $order->fresh()->customer_document);
    }

    public function test_the_sheets_omit_the_line_when_the_order_has_no_cpf(): void
    {
        $this->withoutVite();
        $this->tenant->update(['slug' => 'loja-cpf']);

        $token = app(CustomerAuthService::class)->generateSessionToken();
        $customer = Customer::factory()->create([
            'tenant_id' => $this->tenant->id,
            'session_token' => $token,
            'is_active' => true,
        ]);
        $order = Order::factory()->create([
            'tenant_id' => $this->tenant->id,
            'customer_id' => $customer->id,
        ]);

        $this->assertNull($order->customer_document);

        foreach ([$this->storeSheet($order), $this->accountSheet($order, $token)] as $html) {
            $this->assertStringNotContainsString('id="customerDocument"', $html);
            $this->assertStringNotContainsString('390.533.447-05', $html);
            $this->assertSheetDoesNotEditTheDocument($html);
        }
    }

    private function storeSheet(Order $order): string
    {
        $this->actingAs(User::factory()->create([
            'tenant_id' => $this->tenant->id,
            'role' => Role::TenantAdmin,
        ]), 'tenant_admin');

        return $this->get('/loja-cpf/admin/pedidos/'.$order->id)->assertOk()->getContent();
    }

    private function accountSheet(Order $order, ?string $token = null): string
    {
        if ($token === null) {
            $token = app(CustomerAuthService::class)->generateSessionToken();
            Customer::withoutTenantScope()->findOrFail($order->customer_id)->update([
                'session_token' => $token,
                'is_active' => true,
            ]);
        }

        return $this->withCredentials()
            ->withCookie(app(CustomerAuthService::class)->getCookieName($this->tenant), $token)
            ->get('/loja-cpf/conta/pedidos/'.$order->id)
            ->assertOk()
            ->getContent();
    }

    private function assertSheetDoesNotEditTheDocument(string $html): void
    {
        $this->assertDoesNotMatchRegularExpression(
            '/wire:model(?:\.[A-Za-z]+)?="[^"]*customer_document/',
            $html,
        );
        $this->assertDoesNotMatchRegularExpression(
            '/<(input|textarea|select)\b[^>]*\b(?:name|id)="customer_document"/',
            $html,
        );
    }
}
