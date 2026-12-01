<?php

namespace Tests\Unit\Support;

use App\Rules\ValidCpfCnpj;
use App\Support\CpfCnpj;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Validador único de CPF e CNPJ. A rule só delega; vazio fica com required ou nullable.
 */
class CpfCnpjTest extends TestCase
{
    /** @return array<string, array{string, string, string}> */
    public static function sameDocument(): array
    {
        return [
            'cpf mascarado' => ['390.533.447-05', '39053344705', '390.533.447-05'],
            'cpf só dígitos' => ['39053344705', '39053344705', '390.533.447-05'],
            'cpf com espaços' => ['390 533 447 05', '39053344705', '390.533.447-05'],
            'cpf com rótulo' => ['CPF 390.533.447-05', '39053344705', '390.533.447-05'],
            'cnpj mascarado' => ['27.776.980/0001-75', '27776980000175', '27.776.980/0001-75'],
            'cnpj só dígitos' => ['27776980000175', '27776980000175', '27.776.980/0001-75'],
            'cnpj com espaços' => ['27 776 980 0001 75', '27776980000175', '27.776.980/0001-75'],
        ];
    }

    /** @return array<string, array{string}> */
    public static function rejected(): array
    {
        return [
            'cpf todos iguais' => ['111.111.111-11'],
            'cpf zeros' => ['000.000.000-00'],
            'cpf zeros só dígitos' => ['00000000000'],
            'cnpj zeros' => ['00.000.000/0000-00'],
            'cnpj zeros só dígitos' => ['00000000000000'],
            'cnpj uns' => ['11.111.111/1111-11'],
            'texto' => ['abc'],
            'texto livre' => ['texto livre'],
            'vazio' => [''],
            'só pontuação' => ['...---'],
            'cpf verificador errado' => ['390.533.447-06'],
            'cnpj verificador errado' => ['27.776.980/0001-76'],
            'curto' => ['3905334470'],
            '12 dígitos' => ['390533447051'],
            '13 dígitos' => ['2777698000017'],
            '15 dígitos' => ['277769800001751'],
        ];
    }

    #[DataProvider('sameDocument')]
    public function test_spellings_share_one_canonical_and_reopen_with_the_mask(string $input, string $canonical, string $masked): void
    {
        $this->assertTrue(CpfCnpj::isValid($input), $input);
        $this->assertSame($canonical, CpfCnpj::canonical($input));
        $this->assertSame($canonical, CpfCnpj::canonical($canonical));
        $this->assertSame($masked, CpfCnpj::format($input));
        $this->assertSame($masked, CpfCnpj::format($canonical));
        $this->assertSame($canonical, CpfCnpj::canonical($masked));
        $this->assertTrue($this->rulePasses($input));
    }

    #[DataProvider('rejected')]
    public function test_invalid_document_is_not_canonical(string $input): void
    {
        $this->assertFalse(CpfCnpj::isValid($input), $input);
        $this->assertNull(CpfCnpj::canonical($input), $input);
        $this->assertSame('', CpfCnpj::format($input), $input);
    }

    public function test_null_is_not_a_document(): void
    {
        $this->assertFalse(CpfCnpj::isValid(null));
        $this->assertNull(CpfCnpj::canonical(null));
        $this->assertSame('', CpfCnpj::format(null));
    }

    public function test_rule_delegates_and_leaves_empty_to_the_caller(): void
    {
        $this->assertFalse($this->rulePasses('111.111.111-11'));
        $this->assertFalse($this->rulePasses('00.000.000/0000-00'));
        $this->assertFalse($this->rulePasses('abc'));
        $this->assertFalse($this->rulePasses('390.533.447-06'));
        $this->assertFalse($this->rulePasses(39053344705));
        $this->assertFalse(CpfCnpj::isValid(''));
        $this->assertFalse(CpfCnpj::isValid('   '));

        $this->assertTrue($this->rulePasses(''));
        $this->assertTrue($this->rulePasses('   '));
        $this->assertFalse(Validator::make(
            ['document' => ''],
            ['document' => ['required', new ValidCpfCnpj]],
        )->passes());
        $this->assertTrue(Validator::make(
            ['document' => null],
            ['document' => ['nullable', new ValidCpfCnpj]],
        )->passes());
        $this->assertFalse(Validator::make(
            ['document' => null],
            ['document' => [new ValidCpfCnpj]],
        )->passes());
    }

    private function rulePasses(mixed $value): bool
    {
        return Validator::make(
            ['document' => $value],
            ['document' => [new ValidCpfCnpj]],
        )->passes();
    }
}
