<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Mobile phone with DDD: 11 digits, third digit 9 — e.g. (11) 91234-5678. */
class BrazilianMobile implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $digits = preg_replace('/\D/', '', (string) $value);

        if (! preg_match('/^[1-9]{2}9\d{8}$/', (string) $digits)) {
            $fail('Informe um celular válido com DDD.');
        }
    }
}
