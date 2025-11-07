<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class RucRule implements ValidationRule
{
    /**
     * Run the validation rule.
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        // Validar que sea exactamente 11 dígitos numéricos
        if (!preg_match('/^\d{11}$/', $value)) {
            $fail('El :attribute debe ser exactamente 11 dígitos numéricos.');
        }

        // Validar que empiece con 10 (persona natural) o 20 (persona jurídica)
        if (!preg_match('/^(10|20)/', $value)) {
            $fail('El :attribute debe empezar con 10 (persona natural) o 20 (persona jurídica).');
        }
    }
}