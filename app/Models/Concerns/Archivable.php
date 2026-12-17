<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

trait Archivable
{
    public function scopeActivos(Builder $query): Builder
    {
        return $query->whereNull($this->qualifyColumn('archivado_en'));
    }

    /** Bloquea los registros vigentes hasta terminar la operación. */
    public static function bloquearActivos(array $ids, string $campo): void
    {
        $ids = array_unique($ids);
        $registros = static::activos()->whereKey($ids)->orderBy('id')->lockForUpdate()->get(['id']);
        if ($registros->count() !== count($ids)) {
            throw ValidationException::withMessages([$campo => 'Uno de los registros seleccionados fue archivado. Actualiza el formulario.']);
        }
    }
}
