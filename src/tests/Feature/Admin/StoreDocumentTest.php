<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Livewire\Admin\Tenant\StoreInfo;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Documento da loja: o servidor valida, grava o canônico e reabre com máscara.
 */
class StoreDocumentTest extends TestCase
{
    use RefreshDatabase;

    private const MESSAGE = 'Informe um CPF ou CNPJ válido.';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    /** @return array<string, array{string, string, string}> */
    public static function acceptedDocuments(): array
    {
        return [
            'cpf mascarado' => ['390.533.447-05', '39053344705', '390.533.447-05'],
            'cpf só dígitos' => ['39053344705', '39053344705', '390.533.447-05'],
            'cnpj mascarado' => ['27.776.980/0001-75', '27776980000175', '27.776.980/0001-75'],
            'cnpj só dígitos' => ['27776980000175', '27776980000175', '27.776.980/0001-75'],
        ];
    }

    /** @return array<string, array{string}> */
    public static function rejectedDocuments(): array
    {
        return [
            'cpf todos iguais' => ['111.111.111-11'],
            'cnpj zeros' => ['00.000.000/0000-00'],
            'texto livre' => ['texto livre'],
            'cpf verificador errado' => ['390.533.447-06'],
            'cnpj verificador errado' => ['27.776.980/0001-76'],
            '12 dígitos' => ['390533447051'],
        ];
    }

    #[DataProvider('acceptedDocuments')]
    public function test_store_info_stores_the_canonical_and_reopens_formatted(string $input, string $canonical, string $masked): void
    {
        $tenant = $this->storeTenant();

        Livewire::test(StoreInfo::class, ['tenant' => $tenant])
            ->set('document', $input)
            ->set('short_description', 'Nova curta')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('document', $masked);

        $tenant->refresh();
        $settings = $tenant->settings;

        $this->assertSame($canonical, $settings['store']['document']);
        $this->assertSame('Nova curta', $settings['store']['short_description']);
        $this->assertSame('Longa', $settings['store']['full_description']);
        $this->assertTrue($settings['store']['show_about']);
        $this->assertArrayNotHasKey('note', $settings['store']);
        $this->assertSame('antes@example.com', $settings['contact']['email']);
        $this->assertSame('fica', $settings['address']['city']);

        $this->adminContext($tenant);

        Livewire::test(StoreInfo::class, ['tenant' => $tenant])
            ->assertSet('document', $masked);
    }

    #[DataProvider('rejectedDocuments')]
    public function test_an_invalid_document_does_not_save_and_keeps_the_previous(string $bad): void
    {
        $tenant = $this->storeTenant('39053344705');

        Livewire::test(StoreInfo::class, ['tenant' => $tenant])
            ->assertSet('document', '390.533.447-05')
            ->set('document', $bad)
            ->set('short_description', 'Não grava')
            ->call('save')
            ->assertHasErrors(['document'])
            ->assertSee(self::MESSAGE)
            ->assertSee('data-document-mask', false)
            ->assertSet('document', $bad);

        $tenant->refresh();
        $settings = $tenant->settings;

        $this->assertSame('39053344705', $settings['store']['document']);
        $this->assertSame('Curta', $settings['store']['short_description']);
        $this->assertSame('Longa', $settings['store']['full_description']);
        $this->assertTrue($settings['store']['show_about']);
        $this->assertSame('lixo', $settings['store']['note']);
        $this->assertSame('antes@example.com', $settings['contact']['email']);
        $this->assertSame('fica', $settings['address']['city']);
    }

    public function test_an_empty_document_is_stored_null_and_siblings_survive(): void
    {
        foreach (['', '   '] as $empty) {
            $tenant = $this->storeTenant('27776980000175');

            Livewire::test(StoreInfo::class, ['tenant' => $tenant])
                ->assertSet('document', '27.776.980/0001-75')
                ->set('document', $empty)
                ->call('save')
                ->assertHasNoErrors()
                ->assertSet('document', '');

            $tenant->refresh();
            $settings = $tenant->settings;

            $this->assertNull($settings['store']['document'], $empty);
            $this->assertSame('Curta', $settings['store']['short_description']);
            $this->assertSame('Longa', $settings['store']['full_description']);
            $this->assertTrue($settings['store']['show_about']);
            $this->assertArrayNotHasKey('note', $settings['store']);
            $this->assertSame('antes@example.com', $settings['contact']['email']);
            $this->assertSame('fica', $settings['address']['city']);
        }
    }

    public function test_opening_the_screen_does_not_write_a_document(): void
    {
        $tenant = $this->storeTenant();
        $before = $tenant->settings;

        Livewire::test(StoreInfo::class, ['tenant' => $tenant])
            ->assertSet('document', '');

        $tenant->refresh();

        $this->assertEquals($before, $tenant->settings);
        $this->assertArrayNotHasKey('document', $tenant->settings['store']);
    }

    public function test_another_store_does_not_receive_the_document(): void
    {
        $one = $this->storeTenant();
        $other = Tenant::factory()->create([
            'is_active' => true,
            'settings' => [
                'store' => [
                    'short_description' => 'Outra',
                    'full_description' => '',
                    'show_about' => false,
                    'note' => 'dela',
                ],
                'contact' => ['email' => 'outra@example.com'],
            ],
        ]);
        $otherAdmin = User::factory()->create([
            'tenant_id' => $other->id,
            'role' => Role::TenantAdmin,
        ]);

        Livewire::test(StoreInfo::class, ['tenant' => $one])
            ->set('document', '27776980000175')
            ->call('save')
            ->assertHasNoErrors();

        $other->refresh();
        $one->refresh();

        $this->assertNull(data_get($other->settings, 'store.document'));
        $this->assertSame('dela', $other->settings['store']['note']);
        $this->assertSame('Outra', $other->settings['store']['short_description']);
        $this->assertFalse($other->settings['store']['show_about']);
        $this->assertSame('outra@example.com', $other->settings['contact']['email']);
        $this->assertSame('27776980000175', $one->settings['store']['document']);

        $this->actingAs($otherAdmin, 'tenant_admin');
        $this->adminContext($other);

        Livewire::test(StoreInfo::class, ['tenant' => $other])
            ->assertSet('document', '')
            ->set('document', '27.776.980/0001-75')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('document', '27.776.980/0001-75');

        $one->refresh();
        $other->refresh();

        $this->assertSame('27776980000175', $one->settings['store']['document']);
        $this->assertSame('27776980000175', $other->settings['store']['document']);
        $this->assertSame('antes@example.com', $one->settings['contact']['email']);
        $this->assertSame('Curta', $one->settings['store']['short_description']);
        $this->assertArrayNotHasKey('note', $other->settings['store']);
        $this->assertSame('outra@example.com', $other->settings['contact']['email']);
    }

    public function test_the_document_input_has_the_mask_and_the_bundle_stays_in_the_admin(): void
    {
        $tenant = $this->storeTenant('27776980000175');

        $html = Livewire::test(StoreInfo::class, ['tenant' => $tenant])
            ->assertSet('document', '27.776.980/0001-75')
            ->assertSee('CNPJ da empresa ou CPF do representante.')
            ->html();

        $matches = [];
        preg_match_all('/<input\b[^>]*\bdata-document-mask\b[^>]*>/', $html, $matches);
        $this->assertCount(1, $matches[0]);
        $this->assertMatchesRegularExpression(
            '/<input\b(?=[^>]*\bdata-document-mask\b)(?=[^>]*wire:model="document")[^>]*>/',
            $html,
        );
        $this->assertDoesNotMatchRegularExpression(
            '/<(?:input|textarea)\b(?=[^>]*wire:model="short_description")(?=[^>]*\bdata-document-mask\b)[^>]*>/',
            $html,
        );
        $this->assertDoesNotMatchRegularExpression(
            '/<(?:input|textarea)\b(?=[^>]*wire:model="full_description")(?=[^>]*\bdata-document-mask\b)[^>]*>/',
            $html,
        );

        $this->assertStringContainsString("import './document-mask';", (string) file_get_contents(resource_path('js/admin.js')));
        $this->assertStringNotContainsString('document-mask', (string) file_get_contents(resource_path('js/app.js')));
    }

    private function storeTenant(?string $document = null): Tenant
    {
        $store = [
            'short_description' => 'Curta',
            'full_description' => 'Longa',
            'show_about' => true,
            'note' => 'lixo',
        ];

        if ($document !== null) {
            $store['document'] = $document;
        }

        $tenant = Tenant::factory()->create([
            'is_active' => true,
            'settings' => [
                'store' => $store,
                'contact' => ['email' => 'antes@example.com'],
                'address' => ['city' => 'fica'],
            ],
        ]);

        $this->actingAs(User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => Role::TenantAdmin,
        ]), 'tenant_admin');
        $this->adminContext($tenant);

        return $tenant;
    }

    private function adminContext(Tenant $tenant): void
    {
        app(TenantContext::class)->set($tenant);
        view()->share('currentTenant', $tenant);

        $admin = auth('tenant_admin')->user();

        if ($admin !== null) {
            view()->share('tenantAdmin', $admin);
        }
    }
}
