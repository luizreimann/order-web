<?php

namespace App\Rules;

use App\Support\CpfCnpj;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * CPF segundo {@see CpfCnpj::canonical()}. Só 11 dígitos. Vazio não chega aqui:
 * combine com `required` ou `nullable`.
 */
class ValidCpf implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $canonical = is_string($value) ? CpfCnpj::canonical($value) : null;

        if ($canonical === null || strlen($canonical) !== 11) {
            $fail('Informe um CPF válido.');
        }
    }
}
