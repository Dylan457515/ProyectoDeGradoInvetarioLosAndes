<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class ResumenSemanalInventario
{
    public function __construct(private Modulos $modulos, private PlazosCompra $plazos) {}

    public function calcular(?int $almacen, CarbonImmutable $ahora): array
    {
        $hasta = $ahora->startOfWeek();
        $desde = $hasta->subWeek();
        $quiebres = null;
        if ($this->modulos->habilitado('inventario')) {
            // En el Kárdex una salida que deja el saldo en cero representa una llegada a quiebre.
            $posiciones = DB::table('inventarios')
                ->when($almacen !== null, fn ($query) => $query->where('almacen_id', $almacen))
                ->where('created_at', '>=', $desde)->where('created_at', '<', $hasta)
                ->where('cantidad_salida', '>', 0)->where('cantidad_balance', 0)
                ->select('producto_id', 'almacen_id')->distinct();
            $quiebres = DB::query()->fromSub($posiciones, 'posiciones_en_quiebre')->count();
        }

        $conteos = $this->modulos->habilitado('conteos') ? DB::table('conteos_inventario')
            ->when($almacen !== null, fn ($query) => $query->where('almacen_id', $almacen))
            ->where('estado', 'pendiente')->count() : null;
        $atrasadas = $this->modulos->habilitado('ordenes')
            ? $this->plazos->evaluarPendientes($ahora->startOfDay(), $almacen)->where('atrasada', true)
            : null;

        return [
            'desde' => $desde, 'hasta' => $hasta->subDay(), 'corte' => $ahora,
            'quiebres' => $quiebres, 'conteos' => $conteos,
            'atrasos' => $atrasadas?->pluck('orden_id')->unique()->count(),
            'unidades_atrasadas' => $atrasadas?->sum('pendientes'),
        ];
    }
}
