<?php

namespace Tests\Unit\Rules;

use App\Rules\ValidPercent;
use App\Support\Percent;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Texto de porcentagem vira pontos-base. A rule só delega; vazio fica com required ou nullable.
 */
class ValidPercentTest extends TestCase
{
    /** @return array<string, array{string, int}> */
    public static function accepted(): array
    {
        return [
            'inteiro' => ['10', 1000],
            'vírgula, uma casa' => ['10,5', 1050],
            'ponto, uma casa' => ['10.5', 1050],
            'vírgula, duas casas' => ['10,50', 1050],
            'ponto, duas casas' => ['10.50', 1050],
            'cem' => ['100', 10000],
            'cem com casas' => ['100,00', 10000],
            'abaixo de um' => ['0,5', 50],
            'um ponto-base' => ['0,01', 1],
        ];
    }

    /** @return array<string, array{mixed}> */
    public static function rejected(): array
    {
        return [
            'acima de 100' => ['101'],
            'acima com vírgula' => ['100,01'],
            'acima com ponto' => ['100.01'],
            'zero' => ['0'],
            'zero com vírgula' => ['0,00'],
            'zero com ponto' => ['0.0'],
            'negativo' => ['-1'],
            'negativo fracionário' => ['-0,5'],
            'sinal de mais' => ['+10'],
            'três casas com vírgula' => ['10,555'],
            'três casas com ponto' => ['10.555'],
            'texto' => ['abc'],
            'símbolo' => ['10%'],
            'vazio' => [''],
            'null' => [null],
            'só espaço' => ['   '],
            'espaço no meio' => ['10 5'],
            'inteiro nativo' => [10],
            'float nativo' => [10.5],
        ];
    }

    #[DataProvider('accepted')]
    public function test_text_becomes_basis_points(string $input, int $expected): void
    {
        $this->assertSame($expected, Percent::toBasisPoints($input), 'entrada: '.var_export($input, true));
        $this->assertTrue($this->rulePasses($input));
    }

    #[DataProvider('rejected')]
    public function test_invalid_text_is_null_and_does_not_become_zero(mixed $input): void
    {
        $this->assertNull(Percent::toBasisPoints($input), 'entrada: '.var_export($input, true));
    }

    public function test_rule_rejects_present_values_the_parser_does_not_understand(): void
    {
        foreach (self::rejected() as $case => [$input]) {
            if ($input === null || (is_string($input) && trim($input) === '')) {
                continue;
            }

            $this->assertFalse($this->rulePasses($input), $case);
        }
    }

    public function test_empty_is_left_to_required(): void
    {
        $this->assertNull(Percent::toBasisPoints(''));
        $this->assertNull(Percent::toBasisPoints('   '));
        $this->assertTrue($this->rulePasses(''));
        $this->assertTrue($this->rulePasses('   '));
        $this->assertFalse(Validator::make(
            ['percent' => ''],
            ['percent' => ['required', new ValidPercent]],
        )->passes());
        $this->assertFalse(Validator::make(
            ['percent' => '   '],
            ['percent' => ['required', new ValidPercent]],
        )->passes());
    }

    private function rulePasses(mixed $value): bool
    {
        return Validator::make(
            ['percent' => $value],
            ['percent' => [new ValidPercent]],
        )->passes();
    }
}
