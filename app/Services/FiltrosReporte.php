<?php

namespace App\Services;

use App\Models\Compras;
use App\Models\Ventas;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FiltrosReporte
{
    public static function reglas(Request $request): array
    {
        return [
            'desde' => 'nullable|date_format:Y-m-d',
            'hasta' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('desde'), 'after_or_equal:desde')],
            'buscar' => 'nullable|string|max:100',
        ];
    }

    public static function documentos(string $reporte, ?int $almacen, array $filtros): Builder
    {
        $esVenta = $reporte === 'ventas';
        $tercero = $esVenta ? 'cliente' : 'Proveedores';
        $query = $esVenta ? Ventas::query() : Compras::query();
        $query->when($almacen, fn ($q) => $q->where($q->qualifyColumn('almacen_id'), $almacen));

        if (filled($filtros['buscar'] ?? null)) {
            $busqueda = '%'.$filtros['buscar'].'%';
            $query->where(function (Builder $q) use ($busqueda, $tercero, $esVenta) {
                $q->where($q->qualifyColumn('serie'), 'like', $busqueda)
                    ->orWhere($q->qualifyColumn('correlativo'), 'like', $busqueda)
                    ->orWhereHas($tercero, fn ($relacion) => $relacion->where('nombre', 'like', $busqueda));
                if (!$esVenta) {
                    $q->orWhereHas('Almacenes', fn ($relacion) => $relacion->where('nombre', 'like', $busqueda));
                }
            });
        }

        return self::periodo($query, $filtros, $query->qualifyColumn('fecha'));
    }

    public static function periodo(Builder $query, array $filtros, string $campo): Builder
    {
        return $query->when($filtros['desde'] ?? null, fn ($q, $fecha) => $q->where($campo, '>=', CarbonImmutable::parse($fecha)->startOfDay()))
            ->when($filtros['hasta'] ?? null, fn ($q, $fecha) => $q->where($campo, '<', CarbonImmutable::parse($fecha)->startOfDay()->addDay()));
    }
}
