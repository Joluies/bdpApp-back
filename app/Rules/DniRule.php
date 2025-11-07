<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class DniRule implements ValidationRule
{
    /**
     * Run the validation rule.
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        // Validar que sea exactamente 8 dígitos numéricos
        if (!preg_match('/^\d{8}$/', $value)) {
            $fail('El :attribute debe ser exactamente 8 dígitos numéricos.');
        }

        // Validar que empiece con un dígito válido (1-9 para DNI peruano)
        if (!preg_match('/^[1-9]/', $value)) {
            $fail('El :attribute debe empezar con un dígito válido (1-9).');
        }
    }
}