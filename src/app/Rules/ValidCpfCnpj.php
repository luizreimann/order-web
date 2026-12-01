<?php

namespace App\Rules;

use App\Support\CpfCnpj;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * CPF ou CNPJ segundo {@see CpfCnpj::isValid()}. Vazio não chega aqui:
 * combine com `required` ou `nullable`.
 */
class ValidCpfCnpj implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! CpfCnpj::isValid($value)) {
            $fail('Informe um CPF ou CNPJ válido.');
        }
    }
}
