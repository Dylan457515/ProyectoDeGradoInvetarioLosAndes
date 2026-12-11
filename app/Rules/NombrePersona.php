<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class NombrePersona implements ValidationRule
{
    public const PATRON = '[^\p{N}]*';
    public const MENSAJE = 'El nombre de una persona no puede contener números.';

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value) && preg_match('/\A'.self::PATRON.'\z/u', $value) !== 1) {
            $fail(self::MENSAJE);
        }
    }
}
