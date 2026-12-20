<?php

namespace App\Services;

use App\Models\Inventarios;
use App\Models\Productos;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Kardex
{
    public function guardar(array $datos, ?int $lote = null, array $trasladados = []): array
    {
        $movimiento = Inventarios::create($datos);

        return app(EspacioAlmacen::class)->registrar($movimiento, $lote, $trasladados);
    }

    public function bloquearProductos(array $items): void
    {
        $ids = array_unique(array_column($items, 'producto_id'));
        Productos::whereKey($ids)->orderBy('id')->lockForUpdate()->get(['id']);
    }

    public function ultimo(int $producto, int $almacen, bool $bloquear = false): ?Inventarios
    {
        return Inventarios::where('producto_id', $producto)
            ->where('almacen_id', $almacen)
            ->latest('id')
            ->when($bloquear, fn ($query) => $query->lockForUpdate())
            ->first();
    }

    public function registrar(Model $documento, int $producto, int $almacen, int $variacion, ?float $costoEntrada, string $detalle): void
    {
        $anterior = $this->ultimo($producto, $almacen, true);
        $cantidad = (int) ($anterior?->cantidad_balance ?? 0) + $variacion;
        if ($cantidad < 0) {
            throw ValidationException::withMessages(['lineas' => "Existencia insuficiente para el producto #{$producto}."]);
        }

        $valorAnterior = (float) ($anterior?->total_balance ?? 0);
        $costoPromedio = (float) ($anterior?->costo_balance ?? 0);
        $entrada = max(0, $variacion);
        $salida = max(0, -$variacion);
        $costo = $costoEntrada ?? $costoPromedio;
        $valorEntrada = round($entrada * $costo, 2);
        $valorSalida = $cantidad === 0 ? $valorAnterior : min($valorAnterior, round($salida * $costoPromedio, 2));
        $valor = round($valorAnterior + $valorEntrada - $valorSalida, 2);
        if ($valor > 99999999.99 || $valorEntrada > 99999999.99 || $cantidad > 2147483647) {
            throw ValidationException::withMessages(['lineas' => "El nuevo saldo del producto #{$producto} supera el máximo admitido."]);
        }

        $this->guardar([
            'producto_id' => $producto, 'almacen_id' => $almacen,
            'inventariable_id' => $documento->getKey(), 'inventariable_type' => $documento->getMorphClass(),
            'detalle' => $detalle,
            'cantidad_entrada' => $entrada, 'costo_entrada' => $entrada ? $costo : 0, 'total_entrada' => $valorEntrada,
            'cantidad_salida' => $salida, 'costo_salida' => $salida ? round($valorSalida / $salida, 4) : 0, 'total_salida' => $valorSalida,
            'cantidad_balance' => $cantidad, 'costo_balance' => $cantidad ? round($valor / $cantidad, 4) : 0, 'total_balance' => $valor,
        ]);
    }

    public function existencias(?int $almacen = null, bool $incluirArchivados = false): Builder
    {
        $ultimos = DB::table('inventarios')
            ->selectRaw('MAX(id) AS ultimo_id, producto_id, almacen_id')
            ->when($almacen, fn ($query) => $query->where('almacen_id', $almacen))
            ->groupBy('producto_id', 'almacen_id');

        return DB::query()->fromSub($ultimos, 'saldos')
            ->join('productos', 'productos.id', '=', 'saldos.producto_id')
            ->join('almacenes', 'almacenes.id', '=', 'saldos.almacen_id')
            ->join('inventarios', 'inventarios.id', '=', 'saldos.ultimo_id')
            ->unless($incluirArchivados, fn ($query) => $query
                ->whereNull('productos.archivado_en')->whereNull('almacenes.archivado_en'))
            ->select('productos.id as producto_id', 'productos.nombre as producto', 'productos.stock_minimo', 'productos.sku',
                'almacenes.id as almacen_id', 'almacenes.nombre as almacen')
            ->selectRaw('COALESCE(inventarios.cantidad_balance, 0) AS cantidad, COALESCE(inventarios.total_balance, 0) AS valor');
    }

    public function movimientos(?int $almacen, ?int $producto)
    {
        return Inventarios::query()
            ->with(['Productos', 'Almacenes'])
            ->when($almacen, fn ($query) => $query->where('almacen_id', $almacen))
            ->when($producto, fn ($query) => $query->where('producto_id', $producto))
            ->latest('created_at')->latest('id');
    }
}
