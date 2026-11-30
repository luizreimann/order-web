<?php

namespace App\Rules;

use App\Support\Percent;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Porcentagem digitada que {@see Percent::toBasisPoints()} aceita. Use com `required`/`nullable`
 * (valores vazios nem chegam aqui: regras que não são "implícitas" são puladas).
 */
class ValidPercent implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! (is_string($value) || is_int($value) || is_float($value)) || ! Percent::isValid($value)) {
            $fail('Porcentagem inválida. Use o formato 10 ou 10,5.');
        }
    }
}
