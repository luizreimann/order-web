<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\Components\Support\RendersComponents;
use Tests\TestCase;

/**
 * T6 — login do painel. Formulário sem Livewire: e-mail e senha usam
 * `<x-form-field named>`, o card é `<x-card>` e o botão é `<x-btn>`.
 * Credencial inválida e erro de validação marcam o campo (`is-invalid`).
 * A tela não tem a faixa do painel (`.admin-shell`).
 */
class AdminLoginMarkupTest extends TestCase
{
    use RefreshDatabase, RendersComponents;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $tenant = Tenant::factory()->create([
            'slug' => 'tenant-a',
            'name' => 'Loja A',
            'is_active' => true,
        ]);

        User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => Role::TenantAdmin,
            'email' => 'admin@example.com',
        ]);
    }

    /** @param  array<string, string>  $input */
    private function postLogin(array $input): string
    {
        return (string) $this->from('/tenant-a/admin/login')
            ->followingRedirects()
            ->post('/tenant-a/admin/login', $input)
            ->assertOk()
            ->getContent();
    }

    public function test_the_screen_uses_the_panel_field_card_and_button_without_the_shell(): void
    {
        $html = (string) $this->get('/tenant-a/admin/login')->assertOk()->getContent();

        $this->assertSame(0, $this->countNodes($html, '//*['.$this->hasClass('admin-shell').']'));
        $this->assertSame(0, $this->countNodes($html, '//*['.$this->hasClass('admin-sidebar').']'));
        $this->assertSame(0, $this->countNodes($html, '//*[@id="adminSidebarOffcanvas"]'));
        $this->assertSame(0, $this->countNodes($html, '//*[@data-store-status-toggle]'));

        $this->assertSame(1, $this->countNodes($html, '//div['.$this->hasClass('card').']//form'));

        $form = $this->first($html, '//form');
        $this->assertSame('post', strtolower($form->getAttribute('method')));
        $this->assertSame(
            route('tenant.admin.login.post', ['tenant' => 'tenant-a']),
            $form->getAttribute('action'),
        );

        $email = $this->first($html, "//input[@id='email']");
        $this->assertSame('email', $email->getAttribute('name'));
        $this->assertSame('email', $email->getAttribute('type'));
        $this->assertContains('form-control', $this->classes($email));
        $this->assertSame('E-mail', trim($this->first($html, "//label[@for='email']")->textContent));

        $password = $this->first($html, "//input[@id='password']");
        $this->assertSame('password', $password->getAttribute('name'));
        $this->assertSame('password', $password->getAttribute('type'));
        $this->assertContains('form-control', $this->classes($password));
        $this->assertSame('Senha', trim($this->first($html, "//label[@for='password']")->textContent));

        $button = $this->first($html, '//form//button[@type="submit"]');
        $this->assertContains('btn', $this->classes($button));
        $this->assertContains('btn-primary', $this->classes($button));
        $this->assertSame('Entrar', trim($button->textContent));

        $this->assertStringContainsString('Login Admin - Loja A', $html);
    }

    public function test_wrong_password_marks_the_email_field(): void
    {
        $html = $this->postLogin([
            'email' => 'admin@example.com',
            'password' => 'errada',
        ]);

        $email = $this->first($html, "//input[@id='email']");
        $this->assertContains('is-invalid', $this->classes($email));
        $this->assertSame('true', $email->getAttribute('aria-invalid'));
        $this->assertSame('admin@example.com', $email->getAttribute('value'));

        $feedback = $this->first($html, "//input[@id='email']/following-sibling::div[contains(@class,'invalid-feedback')]");
        $this->assertSame('Credenciais inválidas.', trim($feedback->textContent));

        $this->assertNotContains('is-invalid', $this->classes($this->first($html, "//input[@id='password']")));
        $this->assertSame(1, $this->countNodes($html, '//*['.$this->hasClass('is-invalid').']'));

        $this->assertSame(
            route('tenant.admin.login.post', ['tenant' => 'tenant-a']),
            $this->first($html, '//form')->getAttribute('action'),
        );
        $this->assertSame(0, $this->countNodes($html, '//*['.$this->hasClass('admin-shell').']'));
    }

    /** @return array<string, array{array<string, string>, string}> */
    public static function invalidInputs(): array
    {
        return [
            'e-mail vazio' => [['email' => '', 'password' => 'password'], 'email'],
            'e-mail inválido' => [['email' => 'nao-e-email', 'password' => 'password'], 'email'],
            'senha vazia' => [['email' => 'admin@example.com', 'password' => ''], 'password'],
        ];
    }

    /**
     * @param  array<string, string>  $input
     */
    #[DataProvider('invalidInputs')]
    public function test_validation_error_marks_the_field(array $input, string $id): void
    {
        $html = $this->postLogin($input);

        $control = $this->first($html, "//*[@id='{$id}']");
        $this->assertContains('is-invalid', $this->classes($control), "campo [{$id}] sem is-invalid");
        $this->assertSame('true', $control->getAttribute('aria-invalid'));

        $feedback = $this->first($html, "//*[@id='{$id}']/following-sibling::div[contains(@class,'invalid-feedback')]");
        $this->assertNotSame('', trim($feedback->textContent), "campo [{$id}] sem mensagem");
    }

    public function test_only_the_invalid_field_is_marked(): void
    {
        $html = $this->postLogin([
            'email' => 'nao-e-email',
            'password' => 'password',
        ]);

        $this->assertSame(1, $this->countNodes($html, '//*['.$this->hasClass('is-invalid').']'));
        $this->assertSame(1, $this->countNodes($html, '//div[contains(@class,"invalid-feedback")]'));
        $this->assertNotContains('is-invalid', $this->classes($this->first($html, "//input[@id='password']")));
    }
}
