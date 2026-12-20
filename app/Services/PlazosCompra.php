<?php

namespace App\Services;

use App\Models\Compras;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PlazosCompra
{
    public function __construct(private Ajustes $ajustes) {}

    public function pendientes(?int $almacen, int|array|null $orden = null): Builder
    {
        return DB::table('orden_compra_lineas as linea')
            ->join('ordenes_compras as orden', 'orden.id', '=', 'linea.orden_id')
            ->when($almacen !== null, fn ($query) => $query->where('orden.almacen_id', $almacen))
            ->when($orden !== null, fn ($query) => $query->whereIn('orden.id', (array) $orden))
            ->whereIn('orden.estado', ['emitida', 'parcial'])
            ->whereColumn('linea.recibida', '<', 'linea.cantidad');
    }

    public function evaluarPendientes(CarbonImmutable $hoy, ?int $almacen, int|array|null $orden = null): Collection
    {
        $lineas = $this->pendientes($almacen, $orden)->join('productos', 'productos.id', '=', 'linea.producto_id')
            ->orderBy('productos.nombre')->get([
                'orden.id as orden_id', 'orden.almacen_id', 'orden.proveedor_id', 'orden.fecha', 'orden.fecha_entrega_prevista',
                'orden.serie', 'orden.correlativo',
                'linea.producto_id', 'linea.cantidad', 'linea.recibida', 'productos.nombre', 'productos.sku',
            ]);
        $plazos = $lineas->contains(fn ($fila) => $fila->fecha_entrega_prevista === null)
            ? $this->historico($hoy, $almacen) : collect();
        $respaldo = (int) $this->ajustes->valores()['reposicion'];

        return $lineas->map(function ($fila) use ($plazos, $respaldo, $hoy) {
            $fecha = $this->fechaDeLinea($fila, $plazos->get($fila->almacen_id.':'.$fila->producto_id, collect()), $respaldo);
            return [
                'orden_id' => (int) $fila->orden_id, 'almacen_id' => (int) $fila->almacen_id,
                'referencia' => $fila->serie.'-'.$fila->correlativo,
                'nombre' => $fila->nombre, 'sku' => $fila->sku,
                'pendientes' => (int) $fila->cantidad - (int) $fila->recibida,
                'fecha' => $fecha, 'estimada' => $fila->fecha_entrega_prevista === null, 'atrasada' => $fecha->lt($hoy),
            ];
        });
    }

    public function fechaDeLinea(object $pedido, Collection $plazos, int $respaldo): CarbonImmutable
    {
        if ($pedido->fecha_entrega_prevista !== null) {
            return CarbonImmutable::parse($pedido->fecha_entrega_prevista)->startOfDay();
        }

        $plazo = $plazos->firstWhere('proveedor_id', (int) $pedido->proveedor_id);
        $dias = ($plazo['muestras'] ?? 0) >= 3 ? $plazo['dias'] : $respaldo;

        return CarbonImmutable::parse($pedido->fecha)->startOfDay()->addDays($dias);
    }

    public function historico(CarbonImmutable $hoy, ?int $almacen): Collection
    {
        $compras = DB::table('compras as compra')->join('ordenes_compras as orden', 'orden.id', '=', 'compra.orden_compra_id')
            ->join('detalles_productos as detalle', function ($join) {
                $join->on('detalle.detalles_id', '=', 'compra.id')
                    ->where('detalle.detalles_type', (new Compras)->getMorphClass());
            })
            ->join('orden_compra_lineas as linea', function ($join) {
                $join->on('linea.orden_id', '=', 'orden.id')->on('linea.producto_id', '=', 'detalle.producto_id');
            })
            ->join('proveedores as proveedor', 'proveedor.id', '=', 'orden.proveedor_id')
            ->whereIn('orden.estado', ['recibida', 'parcial', 'cerrada_parcial'])
            ->when($almacen, fn ($query) => $query->where('orden.almacen_id', $almacen))
            ->whereColumn('linea.recibida', '>=', 'linea.cantidad')
            ->whereColumn('compra.fecha', '>=', 'orden.fecha')
            ->where('orden.fecha', '>=', $hoy->subYear()->toDateString())
            ->select('orden.id', 'orden.almacen_id', 'orden.proveedor_id', 'proveedor.nombre', 'orden.fecha', 'detalle.producto_id')
            ->selectRaw('MAX(compra.fecha) AS ultima_recepcion')
            ->groupBy('orden.id', 'orden.almacen_id', 'orden.proveedor_id', 'proveedor.nombre', 'orden.fecha', 'detalle.producto_id')
            ->get();

        return $compras->groupBy(fn ($fila) => $fila->almacen_id.':'.$fila->producto_id)
            ->map(fn (Collection $filas) => $filas->groupBy('proveedor_id')->map(function (Collection $ordenes) {
                $primera = $ordenes->first();
                $dias = $ordenes->map(fn ($orden) => CarbonImmutable::parse($orden->fecha)->startOfDay()
                    ->diffInDays(CarbonImmutable::parse($orden->ultima_recepcion)->startOfDay()))->median();

                return [
                    'proveedor_id' => (int) $primera->proveedor_id, 'nombre' => $primera->nombre,
                    'dias' => (int) ceil($dias), 'muestras' => $ordenes->count(),
                ];
            })->values());
    }
}
