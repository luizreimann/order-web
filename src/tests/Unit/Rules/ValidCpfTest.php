<?php

namespace Tests\Unit\Rules;

use App\Rules\ValidCpf;
use App\Rules\ValidCpfCnpj;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * CPF de quem paga. A rule só delega a CpfCnpj::canonical e exige 11 dígitos.
 * Vazio fica com required ou nullable. ValidCpfCnpj continua aceitando CPF e CNPJ.
 */
class ValidCpfTest extends TestCase
{
    /** @return array<string, array{string}> */
    public static function accepted(): array
    {
        return [
            'cpf mascarado' => ['390.533.447-05'],
            'cpf só dígitos' => ['39053344705'],
        ];
    }

    /** @return array<string, array{string}> */
    public static function rejected(): array
    {
        return [
            'cpf todos iguais' => ['111.111.111-11'],
            'cnpj mascarado' => ['27.776.980/0001-75'],
            'cnpj só dígitos' => ['27776980000175'],
            'texto' => ['abc'],
            'texto livre' => ['texto livre'],
            'cpf verificador errado' => ['390.533.447-06'],
        ];
    }

    #[DataProvider('accepted')]
    public function test_valid_cpf_passes(string $input): void
    {
        $this->assertTrue($this->rulePasses($input), $input);
    }

    #[DataProvider('rejected')]
    public function test_non_cpf_fails(string $input): void
    {
        $this->assertFalse($this->rulePasses($input), $input);
    }

    public function test_valid_cpf_cnpj_still_accepts_cpf_and_cnpj(): void
    {
        $this->assertTrue($this->documentRulePasses('390.533.447-05'));
        $this->assertTrue($this->documentRulePasses('39053344705'));
        $this->assertTrue($this->documentRulePasses('27.776.980/0001-75'));
        $this->assertTrue($this->documentRulePasses('27776980000175'));
    }

    public function test_empty_is_left_to_required(): void
    {
        $this->assertTrue($this->rulePasses(''));
        $this->assertTrue($this->rulePasses('   '));
        $this->assertFalse(Validator::make(
            ['cpf' => ''],
            ['cpf' => ['required', new ValidCpf]],
        )->passes());
        $this->assertTrue(Validator::make(
            ['cpf' => null],
            ['cpf' => ['nullable', new ValidCpf]],
        )->passes());
        $this->assertFalse(Validator::make(
            ['cpf' => null],
            ['cpf' => [new ValidCpf]],
        )->passes());
    }

    private function rulePasses(mixed $value): bool
    {
        return Validator::make(
            ['cpf' => $value],
            ['cpf' => [new ValidCpf]],
        )->passes();
    }

    private function documentRulePasses(mixed $value): bool
    {
        return Validator::make(
            ['document' => $value],
            ['document' => [new ValidCpfCnpj]],
        )->passes();
    }
}
