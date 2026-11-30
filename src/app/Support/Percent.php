<?php

namespace App\Support;

/**
 * Única conversão de texto de porcentagem para pontos-base inteiros.
 *
 * 100% = 10000, 10,5% = 1050, 10% = 1000. Não entendeu, devolve null; não vira 0.
 * Aceita "10", "10,5", "10.5" e "10,50". Rejeita acima de 100, zero, negativo,
 * mais de duas casas, texto e vazio. Não é {@see Money}: zero de reais é centavo 0.
 */
final class Percent
{
    /** 100% = 10000. */
    public const MAX_BASIS_POINTS = 10_000;

    public static function toBasisPoints(mixed $value): ?int
    {
        if (! is_string($value) || ! preg_match('/\A(\d+)(?:[.,](\d{1,2}))?\z/', $value, $matches)) {
            return null;
        }

        $whole = $matches[1];

        // Três dígitos significativos já passam de 100. O teto de 10 corta
        // uma string enorme de zeros à esquerda antes do cast.
        if (strlen($whole) > 10 || strlen(ltrim($whole, '0')) > 3) {
            return null;
        }

        $fraction = $matches[2] ?? '';
        $basisPoints = ((int) $whole) * 100 + (int) str_pad($fraction, 2, '0', STR_PAD_RIGHT);

        if ($basisPoints < 1 || $basisPoints > self::MAX_BASIS_POINTS) {
            return null;
        }

        return $basisPoints;
    }

    public static function isValid(mixed $value): bool
    {
        return self::toBasisPoints($value) !== null;
    }
}
