<?php

namespace App\Support;

/**
 * Único validador de CPF e CNPJ.
 *
 * Tira o que não é dígito. 11 dígitos passam no CPF; 14, no CNPJ.
 * Todos os dígitos iguais não vale, mesmo quando o verificador fecha
 * (`111.111.111-11`, `00.000.000/0000-00`). Verificador errado não vale.
 * Não consulta a Receita.
 *
 * {@see canonical()} devolve os dígitos ou null. {@see format()} devolve
 * `000.000.000-00` ou `00.000.000/0000-00`. Sem documento válido, `''`.
 */
final class CpfCnpj
{
    private function __construct() {}

    public static function isValid(?string $value): bool
    {
        return self::canonical($value) !== null;
    }

    public static function canonical(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $value) ?? '';
        $length = strlen($digits);

        if ($length !== 11 && $length !== 14) {
            return null;
        }

        if (count(array_unique(str_split($digits))) === 1) {
            return null;
        }

        $valid = $length === 11
            ? self::checkDigitsMatch($digits, 9, 10)
            : self::checkDigitsMatch($digits, 12, 5);

        return $valid ? $digits : null;
    }

    public static function format(?string $value): string
    {
        $digits = self::canonical($value);

        if ($digits === null) {
            return '';
        }

        if (strlen($digits) === 11) {
            return substr($digits, 0, 3).'.'.substr($digits, 3, 3).'.'.substr($digits, 6, 3).'-'.substr($digits, 9, 2);
        }

        return substr($digits, 0, 2).'.'.substr($digits, 2, 3).'.'.substr($digits, 5, 3).'/'.substr($digits, 8, 4).'-'.substr($digits, 12, 2);
    }

    /**
     * Dígito módulo 11. O peso desce até 2 e volta a 9; a volta é o CNPJ.
     */
    private static function checkDigitsMatch(string $digits, int $length, int $weight): bool
    {
        $first = self::checkDigit($digits, $length, $weight);

        if ($digits[$length] !== (string) $first) {
            return false;
        }

        $second = self::checkDigit($digits, $length + 1, $weight + 1);

        return $digits[$length + 1] === (string) $second;
    }

    private static function checkDigit(string $digits, int $length, int $weight): int
    {
        $sum = 0;

        for ($i = 0; $i < $length; $i++) {
            $sum += (int) $digits[$i] * $weight;
            $weight--;

            if ($weight < 2) {
                $weight = 9;
            }
        }

        $remainder = $sum % 11;

        return $remainder < 2 ? 0 : 11 - $remainder;
    }
}
