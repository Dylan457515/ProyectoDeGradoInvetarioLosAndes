<?php

namespace App\Services;

use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;

class Comprobantes
{
    public static function crear(Closure $crear, string $mensaje): mixed
    {
        try {
            return $crear();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['correlativo' => $mensaje]);
        }
    }
}
