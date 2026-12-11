<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class TelefonoContacto implements ValidationRule
{
    public const PATRON = '[+]?(?=[0-9 \(\)\-]*[0-9])[0-9 \(\)\-]+';
    public const MENSAJE = 'Ingresa un número de teléfono sin letras. Puedes usar + al inicio, espacios, guiones y paréntesis.';

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value) && preg_match('/\A'.self::PATRON.'\z/u', $value) !== 1) {
            $fail(self::MENSAJE);
        }
    }
}
