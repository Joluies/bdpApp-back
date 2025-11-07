<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class PhoneNumberRule implements ValidationRule
{
    /**
     * Run the validation rule.
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        // Validar que sea exactamente 9 dígitos numéricos
        if (!preg_match('/^\d{9}$/', $value)) {
            $fail('El :attribute debe ser exactamente 9 dígitos numéricos.');
        }

        // Validar que empiece con 9 (números móviles en Perú)
        if (!preg_match('/^9/', $value)) {
            $fail('El :attribute debe empezar con 9 (número móvil peruano).');
        }
    }
}