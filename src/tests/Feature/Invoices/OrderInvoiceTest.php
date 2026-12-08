<?php

namespace Tests\Feature\Invoices;

use App\Enums\Role;
use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Models\Order;
use App\Models\OrderCoupon;
use App\Models\OrderItem;
use App\Models\Tenant;
use App\Models\TenantCounter;
use App\Models\User;
use App\Services\CustomerAuthService;
use App\Services\OrderInvoice;
use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use ReflectionMethod;
use Smalot\PdfParser\Parser;
use Tests\TestCase;

/**
 * A fatura lê as colunas gravadas. O download autoriza e devolve esse PDF.
 * O CPF de quem paga não entra.
 */
class OrderInvoiceTest extends TestCase
{
    use RefreshDatabase;

    private const PHRASE = 'Em caso de dúvidas, entre em contato via WhatsApp';

    private OrderInvoice $invoice;

    protected function setUp(): void
    {
        parent::setUp();

        $this->invoice = app(OrderInvoice::class);
    }

    public function test_prints_the_stored_columns_and_the_delivery_fee_via_the_region(): void
    {
        $label = "14:00\u{2013}16:00";
        $tenant = $this->tenant($this->storeSettings('39053344705', '11988887777'));
        $order = $this->order($tenant, [
            'created_at' => '2026-04-15 15:00:00',
            'scheduled_on' => '2026-06-20',
            'scheduled_for' => '2026-06-20 17:00:00',
            'payment_method' => 'cash_on_delivery',
            'fulfillment_type' => 'delivery',
            'subtotal_cents' => 25900,
            'discount_cents' => 0,
            'delivery_fee_cents' => 2200,
            'total_cents' => 28100,
            'notes' => 'Sem açúcar',
            'customer_document' => '52998224725',
            'meta' => [
                'fulfillment' => ['region_name' => 'Bairro Alto'],
                'scheduling' => ['option' => ['label' => $label]],
                'payment' => ['pix_code' => 'PIX-CODIGO-SECRETO'],
            ],
        ]);
        $this->item($order, 'Bolo grande', 125000, 'Cobertura', 2);
        $this->item($order, 'Pão francês', 500, '');

        $bytes = $this->bytes($order);
        $text = $this->textOf($bytes);

        $this->assertStringContainsString('DejaVu', $bytes);
        $this->assertStringNotContainsString('logos/nao-embutir.png', $bytes);
        $this->assertStringContainsString('Fatura', $text);
        $this->assertStringContainsString('Padaria São José', $text);
        $this->assertStringContainsString('CPF 390.533.447-05', $text);
        $this->assertStringNotContainsString('529.982.247-25', $text);
        $this->assertStringNotContainsString('52998224725', $text);
        $this->assertStringContainsString('Rua da Loja, 50', $text);
        $this->assertStringContainsString('Loja 1', $text);
        $this->assertStringContainsString('Batel', $text);
        $this->assertStringContainsString('Curitiba - PR', $text);
        $this->assertStringNotContainsString('80420-000', $text);
        $this->assertStringNotContainsString('maps.example', $text);
        $this->assertStringContainsString('Ana do Pedido', $text);
        $this->assertStringContainsString('(11) 98888-7777', $text);
        $this->assertStringContainsString('Rua do Pedido, 10', $text);
        $this->assertStringContainsString('Apto 4', $text);
        $this->assertStringContainsString('São Paulo - SP', $text);
        $this->assertStringContainsString('01310-100', $text);
        $this->assertStringContainsString('Número do pedido 4821', $text);
        $this->assertStringContainsString('Data do Pedido 15/04/2026', $text);
        $this->assertStringNotContainsString('14/04/2026', $text);
        $this->assertStringContainsString('Método de pagamento Dinheiro (na entrega)', $text);
        $this->assertStringNotContainsString('cash_on_delivery', $text);
        $this->assertStringContainsString('Produto', $text);
        $this->assertStringContainsString('Quantidade', $text);
        $this->assertStringContainsString('Preço', $text);
        $this->assertStringContainsString('Bolo grande', $text);
        $this->assertStringContainsString('Cobertura', $text);
        $this->assertStringContainsString('Pão francês', $text);
        $this->assertStringContainsString('R$ 1.250,00', $text);
        $this->assertStringNotContainsString('R$ 2.500,00', $text);
        $this->assertStringContainsString('Observações', $text);
        $this->assertStringContainsString('Sem açúcar', $text);
        $this->assertStringContainsString('Subtotal R$ 259,00', $text);
        $this->assertStringNotContainsString('Desconto', $text);
        $this->assertStringContainsString('Entrega via Bairro Alto R$ 22,00', $text);
        $this->assertStringContainsString('Total R$ 281,00', $text);
        $this->assertStringContainsString('Tipo de entrega Entrega', $text);
        $this->assertStringContainsString('Data de entrega 20/06/2026 '.$label, $text);
        $this->assertStringContainsString(self::PHRASE.' (11) 98888-7777', $text);
        $this->assertStringNotContainsString('PIX-CODIGO-SECRETO', $text);
        $this->assertStringNotContainsString('ana.oculta@example.com', $text);
        $this->assertStringNotContainsString((string) $order->id, $text);
        $this->assertStringNotContainsString('Pendente', $text);
        $this->assertStringNotContainsString('unpaid', $text);
    }

    public function test_discount_with_zero_fee_keeps_the_total_ten_reais_under_the_subtotal(): void
    {
        $tenant = $this->tenant();
        $order = $this->order($tenant, [
            'fulfillment_type' => 'delivery',
            'subtotal_cents' => 25900,
            'discount_cents' => 1000,
            'delivery_fee_cents' => 0,
            'total_cents' => 24900,
            'meta' => ['fulfillment' => ['region_name' => '']],
        ]);
        $this->coupon($order, 'DEPOIS', 400, 1);
        $this->coupon($order, 'ZERADO', 0, 2);
        $this->coupon($order, 'ANTES', 600, 0);
        $this->item($order, 'Bolo', 25900);

        $text = $this->textOf($this->bytes($order));

        $this->assertStringContainsString('Subtotal R$ 259,00', $text);
        $this->assertStringContainsString('Desconto (ANTES, DEPOIS) R$ 10,00', $text);
        $this->assertStringNotContainsString('ZERADO', $text);
        $this->assertStringContainsString('Entrega R$ 0,00', $text);
        $this->assertStringNotContainsString('via', $text);
        $this->assertStringContainsString('Total R$ 249,00', $text);
    }

    public function test_created_at_in_sao_paulo_falls_on_the_previous_day_and_scheduled_on_does_not(): void
    {
        $tenant = $this->tenant([
            'business_hours' => ['timezone' => 'America/Sao_Paulo'],
        ]);
        $order = $this->order($tenant, [
            'created_at' => '2026-04-15 02:30:00',
            'scheduled_on' => '2026-04-15',
            'scheduled_for' => '2026-04-15 02:30:00',
            'meta' => [
                'scheduling' => ['option' => ['label' => '10:00']],
            ],
        ]);

        $text = $this->textOf($this->bytes($order));

        $this->assertStringContainsString('Data do Pedido 14/04/2026', $text);
        $this->assertStringContainsString('Data de entrega 15/04/2026 10:00', $text);
        $this->assertStringNotContainsString('14/04/2026 10:00', $text);
    }

    public function test_scheduled_for_without_scheduled_on_uses_the_store_timezone(): void
    {
        $tenant = $this->tenant([
            'business_hours' => ['timezone' => 'America/Sao_Paulo'],
        ]);
        $order = $this->order($tenant, [
            'created_at' => '2026-05-01 15:00:00',
            'scheduled_on' => null,
            'scheduled_for' => '2026-04-15 02:30:00',
            'fulfillment_type' => 'pickup',
            'delivery_fee_cents' => 500,
            'meta' => [
                'scheduling' => ['option' => ['label' => ['08:00']]],
            ],
        ]);

        $withLabel = $this->order($tenant, [
            'number' => 4822,
            'created_at' => '2026-05-01 15:00:00',
            'scheduled_on' => null,
            'scheduled_for' => '2026-04-15 02:30:00',
            'meta' => [
                'scheduling' => ['option' => ['label' => '08:00']],
            ],
        ]);

        $ignored = $this->textOf($this->bytes($order));
        $text = $this->textOf($this->bytes($withLabel));

        $this->assertStringContainsString('Data de retirada 14/04/2026', $ignored);
        $this->assertStringNotContainsString('08:00', $ignored);
        $this->assertStringNotContainsString('15/04/2026', $ignored);
        $this->assertStringContainsString('Data de entrega 14/04/2026 08:00', $text);
        $this->assertStringNotContainsString('15/04/2026', $text);
    }

    public function test_customer_snapshot_stays_and_the_next_invoice_follows_the_store_document(): void
    {
        $tenant = $this->tenant($this->storeSettings('39053344705', null));
        $customer = Customer::factory()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Nome do Cadastro',
            'phone' => '21911112222',
            'email' => 'ana.oculta@example.com',
        ]);
        CustomerAddress::query()->create([
            'tenant_id' => $tenant->id,
            'customer_id' => $customer->id,
            'line1' => 'Rua do Cadastro, 999',
            'city' => 'Recife',
            'state' => 'PE',
            'postal_code' => '50000-000',
        ]);
        $order = $this->order($tenant, [
            'customer_id' => $customer->id,
            'customer_name' => 'Ana do Pedido',
            'customer_phone' => '11988887777',
            'customer_document' => '39053344705',
        ]);
        $this->item($order, 'Bolo', 25900);

        $before = $this->textOf($this->bytes($order));
        $this->assertStringContainsString('CPF 390.533.447-05', $before);
        $this->assertStringContainsString('Ana do Pedido', $before);
        $this->assertStringContainsString('(11) 98888-7777', $before);
        $this->assertStringContainsString('Rua do Pedido, 10', $before);
        $this->assertStringNotContainsString('Nome do Cadastro', $before);
        $this->assertStringNotContainsString('Rua do Cadastro, 999', $before);
        $this->assertStringNotContainsString('ana.oculta@example.com', $before);

        $customer->update([
            'name' => 'Nome Trocado',
            'phone' => '21911112222',
            'email' => 'novo@example.com',
        ]);
        CustomerAddress::query()->where('customer_id', $customer->id)->update([
            'line1' => 'Rua Nova do Cadastro, 1',
        ]);

        $after = $this->textOf($this->bytes($order));
        $this->assertStringContainsString('Ana do Pedido', $after);
        $this->assertStringContainsString('(11) 98888-7777', $after);
        $this->assertStringContainsString('Rua do Pedido, 10', $after);
        $this->assertStringNotContainsString('Nome Trocado', $after);
        $this->assertStringNotContainsString('(21) 91111-2222', $after);
        $this->assertStringNotContainsString('Rua Nova do Cadastro, 1', $after);
        $this->assertStringNotContainsString('novo@example.com', $after);

        $settings = $tenant->settings ?? [];
        $settings['store']['document'] = '27776980000175';
        $tenant->update(['settings' => $settings]);

        $next = $this->textOf($this->bytes($order));
        $this->assertStringContainsString('CNPJ 27.776.980/0001-75', $next);
        $this->assertStringNotContainsString('390.533.447-05', $next);
        $this->assertStringNotContainsString('39053344705', $next);
        $this->assertStringContainsString('Ana do Pedido', $next);

        $settings['store']['document'] = '11111111111';
        $tenant->update(['settings' => $settings]);

        $without = $this->textOf($this->bytes($order));
        $this->assertStringNotContainsString('CPF', $without);
        $this->assertStringNotContainsString('CNPJ', $without);
        $this->assertStringNotContainsString('27.776.980/0001-75', $without);
        $this->assertStringNotContainsString('390.533.447-05', $without);
        $this->assertStringNotContainsString('39053344705', $without);
    }

    public function test_a_long_item_list_repeats_the_product_header_on_the_next_page(): void
    {
        $tenant = $this->tenant();
        $order = $this->order($tenant, [
            'notes' => null,
            'payment_method' => 'mp_pix',
        ]);

        for ($i = 1; $i <= 70; $i++) {
            $this->item($order, sprintf('Brigadeiro %02d', $i), 100, 'cobertura de chocolate');
        }

        $document = (new Parser)->parseContent($this->bytes($order));
        $pages = $document->getPages();

        $this->assertGreaterThan(1, count($pages));
        $this->assertStringContainsString('Produto', $this->normalize($pages[1]->getText()));
        $this->assertStringContainsString('Quantidade', $this->normalize($pages[1]->getText()));
        $this->assertStringContainsString('Preço', $this->normalize($pages[1]->getText()));
        $this->assertStringContainsString('PIX (Mercado Pago)', $this->normalize($document->getText()));
    }

    public function test_omits_whatsapp_payment_method_pickup_address_and_zero_pickup_fee(): void
    {
        $tenant = $this->tenant([
            'whatsapp' => ['number' => '11977776666'],
        ]);
        $order = $this->order($tenant, [
            'payment_method' => null,
            'fulfillment_type' => 'pickup',
            'delivery_fee_cents' => 0,
            'total_cents' => 25900,
            'notes' => null,
            'address_line1' => 'Rua do Pedido, 10',
            'address_postal_code' => '01310-100',
        ]);
        $this->item($order, 'Bolo', 25900);

        $text = $this->textOf($this->bytes($order));

        $this->assertStringNotContainsString(self::PHRASE, $text);
        $this->assertStringNotContainsString('(11) 97777-6666', $text);
        $this->assertStringNotContainsString('Método de pagamento', $text);
        $this->assertStringNotContainsString('R$ 0,00', $text);
        $this->assertStringNotContainsString('Rua do Pedido, 10', $text);
        $this->assertStringNotContainsString('01310-100', $text);
        $this->assertStringNotContainsString('Observações', $text);
        $this->assertStringContainsString('Tipo de entrega Retirada', $text);
        $this->assertStringContainsString('Subtotal R$ 259,00', $text);
        $this->assertStringContainsString('Total R$ 259,00', $text);
    }

    public function test_unknown_payment_method_is_printed_as_stored(): void
    {
        $order = $this->order($this->tenant(), [
            'payment_method' => 'vale alimentação',
        ]);

        $text = $this->textOf($this->bytes($order));

        $this->assertStringContainsString('Método de pagamento vale alimentação', $text);
    }

    public function test_pickup_fee_is_printed_when_it_is_positive(): void
    {
        $order = $this->order($this->tenant(), [
            'fulfillment_type' => 'pickup',
            'delivery_fee_cents' => 500,
            'total_cents' => 26400,
            'address_line1' => 'Rua do Pedido, 10',
        ]);
        $this->item($order, 'Bolo', 25900);

        $text = $this->textOf($this->bytes($order));

        $this->assertStringContainsString('Retirada R$ 5,00', $text);
        $this->assertStringContainsString('Total R$ 264,00', $text);
        $this->assertStringNotContainsString('Rua do Pedido, 10', $text);
        $this->assertStringNotContainsString('Apto 4', $text);
    }

    public function test_logo_on_the_public_disk_is_in_the_pdf_and_a_missing_logo_is_not(): void
    {
        Storage::fake('public');

        $path = 'logos/loja.png';
        Storage::disk('public')->put($path, $this->png());

        $tenant = $this->tenant();
        $tenant->update(['logo_path' => $path]);
        $order = $this->order($tenant);

        $withLogo = $this->bytes($order);

        $this->assertGreaterThan(0, count($this->pdfImages($withLogo)));
        $this->assertStringNotContainsString($path, $withLogo);
        $this->assertStringContainsString('Padaria São José', $this->textOf($withLogo));

        Storage::disk('public')->delete($path);

        $withoutFile = $this->bytes($order);

        $this->assertSame([], $this->pdfImages($withoutFile));
        $this->assertStringContainsString('Padaria São José', $this->textOf($withoutFile));
        $this->assertStringNotContainsString($path, $withoutFile);

        Storage::disk('public')->put($path, $this->png());
        $tenant->update(['logo_path' => null]);

        $withoutPath = $this->bytes($order);

        $this->assertSame([], $this->pdfImages($withoutPath));
        $this->assertStringContainsString('Padaria São José', $this->textOf($withoutPath));
    }

    public function test_store_details_sit_in_the_right_cell_of_the_logo_header(): void
    {
        Storage::fake('public');

        $path = 'logos/loja.png';
        Storage::disk('public')->put($path, $this->png());

        $tenant = $this->tenant($this->storeSettings('39053344705', null));
        $tenant->update(['logo_path' => $path]);
        $order = $this->order($tenant);

        $withLogo = $this->html($order);
        $xpath = $this->dom($withLogo);
        $header = $this->element($xpath, '//tr[td//img and td//*[contains(@class, "store-name")]]');
        $cells = $this->cells($header);

        $this->assertCount(2, $cells);

        $image = $cells[0]->getElementsByTagName('img')->item(0);
        $name = $this->element($xpath, './/*[contains(@class, "store-name")]', $cells[1]);

        $this->assertInstanceOf(DOMElement::class, $image);
        $this->assertSame($cells[0], $image->parentNode);
        $this->assertSame(0, $cells[1]->getElementsByTagName('img')->length);
        $this->assertSame(0, $this->nodes($xpath, './/*[contains(@class, "store-name")]', $cells[0]));
        $this->assertFalse($this->isFollowingSibling($image, $name));
        $this->assertTrue($this->follows($image, $name));
        $this->assertSame('right', $cells[1]->getAttribute('class'));
        $this->assertMatchesRegularExpression('/table\.store td\.right\s*\{[^}]*text-align:\s*right/s', $withLogo);
        $this->assertSame('Padaria São José', trim($name->textContent));
        $this->assertStringContainsString('CPF 390.533.447-05', $cells[1]->textContent);
        $this->assertStringContainsString('Rua da Loja, 50', $cells[1]->textContent);
        $this->assertStringContainsString('Loja 1', $cells[1]->textContent);
        $this->assertStringContainsString('Batel', $cells[1]->textContent);
        $this->assertStringContainsString('Curitiba - PR', $cells[1]->textContent);
        $this->assertSame(0, $this->nodes($xpath, './/h1', $header));

        Storage::disk('public')->delete($path);

        $withoutLogo = $this->html($order);
        $plain = $this->dom($withoutLogo);
        $plainName = $this->element($plain, '//*[contains(@class, "store-name")]');
        $plainCell = $this->ancestor($plainName, 'td');

        $this->assertSame('Padaria São José', trim($plainName->textContent));
        $this->assertStringContainsString('CPF 390.533.447-05', $withoutLogo);
        $this->assertStringContainsString('Rua da Loja, 50', $withoutLogo);
        $this->assertStringContainsString('Curitiba - PR', $withoutLogo);
        $this->assertSame(0, $this->nodes($plain, '//img'));
        $this->assertSame(0, $this->nodes($plain, '//td[.//img]'));
        $this->assertInstanceOf(DOMElement::class, $plainCell);
        $this->assertNull($this->previousElement($plainCell));
        $this->assertSame('', $plainCell->getAttribute('class'));
        $this->assertTrue($this->follows($plainName, $this->element($plain, '//h1[normalize-space()="Fatura"]')));
    }

    public function test_delivery_with_zero_fee_prints_the_fee_line_without_a_region(): void
    {
        $order = $this->order($this->tenant(), [
            'fulfillment_type' => 'delivery',
            'delivery_fee_cents' => 0,
            'discount_cents' => 0,
            'total_cents' => 25900,
            'scheduled_on' => null,
            'meta' => ['fulfillment' => ['region_name' => ['Bairro Escondido']]],
        ]);
        $this->item($order, 'Bolo', 25900);

        $text = $this->textOf($this->bytes($order));

        $this->assertStringContainsString('Entrega R$ 0,00', $text);
        $this->assertStringNotContainsString('via', $text);
        $this->assertStringNotContainsString('Bairro Escondido', $text);
        $this->assertStringContainsString('Total R$ 259,00', $text);
    }

    public function test_customer_and_store_download_the_same_text_without_advancing_the_counter(): void
    {
        Http::fake();

        $tenant = $this->store('padaria');
        $token = app(CustomerAuthService::class)->generateSessionToken();
        $customer = Customer::factory()->create([
            'tenant_id' => $tenant->id,
            'phone' => '11988887777',
            'session_token' => $token,
            'is_active' => true,
        ]);
        $order = $this->order($tenant, [
            'customer_id' => $customer->id,
            'number' => 4821,
            'status' => 'cancelled',
        ]);
        $this->item($order, 'Bolo grande', 125000);
        TenantCounter::query()->insert([
            'tenant_id' => $tenant->id,
            'key' => 'orders',
            'value' => 7,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $ordersBefore = Order::withoutTenantScope()->count();

        $first = $this->customerInvoice($tenant, (string) $order->id, $token);
        $second = $this->customerInvoice($tenant, (string) $order->id, $token, 'total_cents=1');
        $admin = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => Role::TenantAdmin,
        ]);
        $store = $this->adminInvoice($tenant, (string) $order->id, $admin);
        $storeAgain = $this->adminInvoice($tenant, (string) $order->id, $admin);

        $customerText = $this->textOf($this->assertInvoice($first, 4821));
        $this->assertSame($customerText, $this->textOf($this->assertInvoice($second, 4821)));
        $this->assertSame($customerText, $this->textOf($this->assertInvoice($store, 4821)));
        $this->assertSame($customerText, $this->textOf($this->assertInvoice($storeAgain, 4821)));
        $this->assertStringContainsString('Número do pedido 4821', $customerText);
        $this->assertStringContainsString('Bolo grande', $customerText);
        $this->assertSame(7, (int) TenantCounter::queryFor($tenant->id, 'orders')->value('value'));
        $this->assertSame(4821, (int) $order->fresh()->number);
        $this->assertSame($ordersBefore, Order::withoutTenantScope()->count());
        Http::assertNothingSent();
    }

    public function test_customer_who_cannot_open_the_order_does_not_receive_the_pdf(): void
    {
        $tenant = $this->store('padaria');
        $other = $this->store('outra');
        $token = app(CustomerAuthService::class)->generateSessionToken();
        $customer = Customer::factory()->create([
            'tenant_id' => $tenant->id,
            'phone' => '11988887777',
            'session_token' => $token,
            'is_active' => true,
        ]);
        $order = $this->order($tenant, [
            'customer_id' => $customer->id,
            'number' => 4821,
        ]);
        $someone = Customer::factory()->create([
            'tenant_id' => $tenant->id,
            'phone' => '11977776666',
            'session_token' => app(CustomerAuthService::class)->generateSessionToken(),
            'is_active' => true,
        ]);
        $anonymous = $this->order($tenant, [
            'customer_id' => null,
            'number' => 50,
            'customer_name' => 'Sem Cliente',
        ]);
        $foreign = $this->order($other, [
            'customer_id' => $customer->id,
            'number' => 77,
            'customer_name' => 'Outra Loja',
        ]);

        $guest = $this->get($this->customerUrl($tenant, (string) $order->id));
        $guest->assertRedirect('/padaria')->assertSessionHas('error');
        $this->assertNotPdf($guest);

        $otherCookie = $this->withCredentials()
            ->withCookie(app(CustomerAuthService::class)->getCookieName($other), $token)
            ->get($this->customerUrl($tenant, (string) $order->id));
        $otherCookie->assertRedirect('/padaria');
        $this->assertNotPdf($otherCookie);

        $theirs = $this->customerInvoice($tenant, (string) $order->id, (string) $someone->session_token);
        $theirs->assertNotFound();
        $this->assertNotPdf($theirs);

        $withoutCustomer = $this->customerInvoice($tenant, (string) $anonymous->id, $token);
        $withoutCustomer->assertNotFound();
        $this->assertNotPdf($withoutCustomer);

        $cross = $this->customerInvoice($tenant, (string) $foreign->id, $token);
        $cross->assertNotFound();
        $this->assertNotPdf($cross);

        $missing = $this->customerInvoice($tenant, '00000000-0000-4000-8000-000000000001', $token);
        $missing->assertNotFound();
        $this->assertNotPdf($missing);

        $byNumber = $this->customerInvoice($tenant, (string) $order->number, $token);
        $byNumber->assertNotFound();
        $this->assertNotPdf($byNumber);

        $garbage = $this->customerInvoice($tenant, 'nao-e-uuid', $token);
        $garbage->assertNotFound();
        $this->assertNotPdf($garbage);
    }

    public function test_store_downloads_an_order_without_a_customer_and_strangers_do_not(): void
    {
        $tenant = $this->store('padaria');
        $other = $this->store('outra');
        $anonymous = $this->order($tenant, [
            'customer_id' => null,
            'number' => 50,
            'customer_name' => 'Sem Cliente',
        ]);
        $foreign = $this->order($other, [
            'number' => 77,
            'customer_name' => 'Outra Loja',
        ]);
        $admin = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => Role::TenantAdmin,
        ]);
        $otherAdmin = User::factory()->create([
            'tenant_id' => $other->id,
            'role' => Role::TenantAdmin,
        ]);
        TenantCounter::query()->insert([
            'tenant_id' => $tenant->id,
            'key' => 'orders',
            'value' => 7,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $guest = $this->get($this->adminUrl($tenant, (string) $anonymous->id));
        $guest->assertRedirect('/padaria/admin/login');
        $this->assertNotPdf($guest);

        $stranger = $this->adminInvoice($tenant, (string) $anonymous->id, $otherAdmin);
        $stranger->assertRedirect('/padaria/admin/login');
        $this->assertNotPdf($stranger);

        $pdf = $this->adminInvoice($tenant, (string) $anonymous->id, $admin);
        $text = $this->textOf($this->assertInvoice($pdf, 50));
        $this->assertStringContainsString('Sem Cliente', $text);
        $again = $this->adminInvoice($tenant, (string) $anonymous->id, $admin);
        $this->assertSame($text, $this->textOf($this->assertInvoice($again, 50)));

        $cross = $this->adminInvoice($tenant, (string) $foreign->id, $admin);
        $cross->assertNotFound();
        $this->assertNotPdf($cross);

        $missing = $this->adminInvoice($tenant, '00000000-0000-4000-8000-000000000001', $admin);
        $missing->assertNotFound();
        $this->assertNotPdf($missing);

        Gate::before(fn () => false);

        $denied = $this->adminInvoice($tenant, (string) $anonymous->id, $admin);
        $denied->assertForbidden();
        $this->assertNotPdf($denied);
        $this->assertSame(7, (int) TenantCounter::queryFor($tenant->id, 'orders')->value('value'));
        $this->assertSame(50, (int) $anonymous->fresh()->number);
    }

    public function test_the_store_order_page_and_the_list_link_the_invoice(): void
    {
        $this->withoutVite();

        $tenant = $this->store('padaria');
        $order = $this->order($tenant, ['number' => 4821]);
        $admin = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => Role::TenantAdmin,
        ]);
        $this->actingAs($admin, 'tenant_admin');

        $show = $this->get($this->adminUrl($tenant, (string) $order->id, ''))->assertOk()->getContent();
        $href = route('tenant.admin.orders.invoice', [
            'tenant' => 'padaria',
            'orderId' => $order->id,
        ]);

        $this->assertSame(1, substr_count($show, 'Baixar fatura'));
        $this->assertStringContainsString($href, $show);
        $this->assertStringContainsString('fa-file-arrow-down', $show);
        $this->assertStringNotContainsString('Voltar', $show);
        $this->assertStringContainsString('Atualizar', $show);
        $this->assertStringContainsString('Enviar mensagem via WhatsApp', $show);
        $this->assertStringNotContainsString('/pedidos/'.$order->number.'/fatura', $show);

        $list = $this->get('/padaria/admin/pedidos')->assertOk()->getContent();
        $this->assertStringContainsString('Baixar fatura', $list);
        $this->assertStringContainsString($href, $list);
        $this->assertStringNotContainsString('/pedidos/'.$order->number.'/fatura', $list);
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    private function tenant(array $settings = []): Tenant
    {
        return Tenant::factory()->create([
            'name' => 'Padaria São José',
            'logo_path' => 'logos/nao-embutir.png',
            'settings' => $settings,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function storeSettings(?string $document, ?string $whatsapp): array
    {
        return [
            'business_hours' => ['timezone' => 'America/Sao_Paulo'],
            'store' => ['document' => $document],
            'contact' => ['whatsapp' => $whatsapp],
            'address' => [
                'street' => 'Rua da Loja',
                'number' => '50',
                'complement' => 'Loja 1',
                'neighborhood' => 'Batel',
                'city' => 'Curitiba',
                'state' => 'PR',
                'zip_code' => '80420-000',
                'google_maps_url' => 'https://maps.example/loja-secreta',
                'show_on_storefront' => false,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function order(Tenant $tenant, array $attributes = []): Order
    {
        return Order::factory()->create(array_merge([
            'tenant_id' => $tenant->id,
            'number' => 4821,
            'customer_name' => 'Ana do Pedido',
            'customer_phone' => '11988887777',
            'payment_method' => 'cash_on_delivery',
            'fulfillment_type' => 'delivery',
            'subtotal_cents' => 25900,
            'discount_cents' => 0,
            'delivery_fee_cents' => 2200,
            'total_cents' => 28100,
            'address_line1' => 'Rua do Pedido, 10',
            'address_line2' => 'Apto 4',
            'address_city' => 'São Paulo',
            'address_state' => 'SP',
            'address_postal_code' => '01310-100',
            'notes' => null,
            'meta' => [],
        ], $attributes));
    }

    private function item(Order $order, string $name, int $totalCents, ?string $notes = null, int $quantity = 1): void
    {
        OrderItem::query()->create([
            'tenant_id' => $order->tenant_id,
            'order_id' => $order->id,
            'name' => $name,
            'quantity' => $quantity,
            'unit_price_cents' => $totalCents,
            'total_cents' => $totalCents,
            'notes' => $notes,
        ]);
    }

    private function coupon(Order $order, string $code, int $discountCents, int $position): void
    {
        OrderCoupon::query()->create([
            'tenant_id' => $order->tenant_id,
            'order_id' => $order->id,
            'coupon_id' => null,
            'code' => $code,
            'discount_cents' => $discountCents,
            'free_shipping' => $discountCents === 0,
            'position' => $position,
        ]);
    }

    private function png(): string
    {
        $bytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADElEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC', true);

        $this->assertIsString($bytes);

        return $bytes;
    }

    /**
     * @return array<int, mixed>
     */
    private function pdfImages(string $bytes): array
    {
        return array_values((new Parser)->parseContent($bytes)->getObjectsByType('XObject', 'Image'));
    }

    private function html(Order $order): string
    {
        $method = new ReflectionMethod(OrderInvoice::class, 'viewData');
        $data = $method->invoke($this->invoice, $order);
        $this->assertIsArray($data);

        return view('invoices.order', $data)->render();
    }

    private function dom(string $html): DOMXPath
    {
        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="UTF-8">'.$html);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return new DOMXPath($document);
    }

    private function element(DOMXPath $xpath, string $query, ?DOMNode $context = null): DOMElement
    {
        $nodes = $context === null ? $xpath->query($query) : $xpath->query($query, $context);
        $node = $nodes === false ? null : $nodes->item(0);
        $this->assertInstanceOf(DOMElement::class, $node, $query);

        return $node;
    }

    private function nodes(DOMXPath $xpath, string $query, ?DOMNode $context = null): int
    {
        $nodes = $context === null ? $xpath->query($query) : $xpath->query($query, $context);

        return $nodes === false ? 0 : $nodes->length;
    }

    /**
     * @return list<DOMElement>
     */
    private function cells(DOMElement $row): array
    {
        $cells = [];

        foreach ($row->childNodes as $child) {
            if ($child instanceof DOMElement && strtolower($child->tagName) === 'td') {
                $cells[] = $child;
            }
        }

        return $cells;
    }

    private function ancestor(DOMNode $node, string $tag): ?DOMElement
    {
        for ($parent = $node->parentNode; $parent !== null; $parent = $parent->parentNode) {
            if ($parent instanceof DOMElement && strtolower($parent->tagName) === $tag) {
                return $parent;
            }
        }

        return null;
    }

    private function previousElement(DOMNode $node): ?DOMElement
    {
        for ($sibling = $node->previousSibling; $sibling !== null; $sibling = $sibling->previousSibling) {
            if ($sibling instanceof DOMElement) {
                return $sibling;
            }
        }

        return null;
    }

    private function isFollowingSibling(DOMNode $node, DOMNode $candidate): bool
    {
        for ($sibling = $node->nextSibling; $sibling !== null; $sibling = $sibling->nextSibling) {
            if ($sibling->isSameNode($candidate)) {
                return true;
            }
        }

        return false;
    }

    private function follows(DOMNode $earlier, DOMNode $later): bool
    {
        return ($earlier->compareDocumentPosition($later) & DOMNode::DOCUMENT_POSITION_FOLLOWING) !== 0;
    }

    private function bytes(Order $order): string
    {
        Http::fake();

        $bytes = $this->invoice->render($order);

        Http::assertNothingSent();
        $this->assertStringStartsWith('%PDF', $bytes);

        return $bytes;
    }

    private function textOf(string $bytes): string
    {
        return $this->normalize((new Parser)->parseContent($bytes)->getText());
    }

    private function normalize(string $text): string
    {
        $collapsed = preg_replace('/\s+/u', ' ', $text);

        return trim($collapsed ?? $text);
    }

    private function store(string $slug): Tenant
    {
        $tenant = $this->tenant();
        $tenant->update(['slug' => $slug, 'is_active' => true]);

        return $tenant->fresh() ?? $tenant;
    }

    private function customerUrl(Tenant $tenant, string $orderId): string
    {
        return '/'.$tenant->slug.'/conta/pedidos/'.$orderId.'/fatura';
    }

    private function adminUrl(Tenant $tenant, string $orderId, string $suffix = '/fatura'): string
    {
        return '/'.$tenant->slug.'/admin/pedidos/'.$orderId.$suffix;
    }

    private function customerInvoice(Tenant $tenant, string $orderId, string $token, string $query = ''): TestResponse
    {
        $url = $this->customerUrl($tenant, $orderId);

        if ($query !== '') {
            $url .= '?'.$query;
        }

        return $this->withCredentials()
            ->withCookie(app(CustomerAuthService::class)->getCookieName($tenant), $token)
            ->get($url);
    }

    private function adminInvoice(Tenant $tenant, string $orderId, User $admin): TestResponse
    {
        return $this->actingAs($admin, 'tenant_admin')
            ->get($this->adminUrl($tenant, $orderId));
    }

    private function assertInvoice(TestResponse $response, int $number): string
    {
        $response->assertOk();

        $bytes = (string) $response->getContent();
        $this->assertStringStartsWith('%PDF', $bytes);
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertSame(
            'attachment; filename="Fatura-'.$number.'.pdf"',
            $response->headers->get('Content-Disposition'),
        );

        $directives = array_map('trim', explode(',', (string) $response->headers->get('Cache-Control')));
        sort($directives);
        $this->assertSame(['no-store', 'private'], $directives);

        return $bytes;
    }

    private function assertNotPdf(TestResponse $response): void
    {
        $this->assertFalse(str_starts_with((string) $response->getContent(), '%PDF'));
        $this->assertStringNotContainsString('application/pdf', (string) $response->headers->get('Content-Type'));
        $this->assertStringNotContainsString('attachment', (string) $response->headers->get('Content-Disposition'));
    }
}
