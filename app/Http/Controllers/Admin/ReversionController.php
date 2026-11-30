<?php

namespace App\Http\Controllers\Admin;

use App\Models\Almacenes;
use App\Models\Compras;
use App\Models\Reversion;
use App\Models\Ventas;
use App\Services\Kardex;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ReversionController
{
    public function show(Request $request, string $tipo, int $id)
    {
        $documento = $this->documento($request, $tipo, $id);
        return view('admin.operaciones.reversion', [
            'tipo' => $tipo, 'documento' => $documento, 'detalle' => $documento->detalles()->with('producto')->get(),
            'reversiones' => $this->historial($documento)->latest('id')->get(),
            'revertidas' => $this->cantidades($documento),
        ]);
    }

    public function store(Request $request, string $tipo, int $id, Kardex $kardex)
    {
        $documento = $this->documento($request, $tipo, $id);
        $datos = $request->validate([
            'operacion' => 'required|in:devolucion,anulacion',
            'motivo' => 'required|string|max:500',
            'lineas' => 'nullable|array',
            'lineas.*' => 'nullable|integer|min:0',
        ]);
        $venta = $documento instanceof Ventas;
        DB::transaction(function () use ($request, $documento, $datos, $venta, $kardex) {
            if ($venta) {
                Almacenes::lockForUpdate()->findOrFail($documento->almacen_id);
            }
            $original = $documento->newQuery()->lockForUpdate()->findOrFail($documento->id);
            $detalle = $original->detalles()->get()->keyBy('id');
            $revertidas = $this->cantidades($original);
            $cantidades = array_filter($datos['lineas'] ?? []);
            if ($datos['operacion'] === 'anulacion') {
                if ($revertidas->isNotEmpty()) {
                    throw ValidationException::withMessages(['lineas' => 'Completa la reversión de este comprobante mediante otra devolución.']);
                }
                $cantidades = $detalle->pluck('cantidad', 'id')->all();
            }
            $lineas = [];
            foreach ($cantidades as $detalleId => $cantidad) {
                $linea = $detalle->get($detalleId);
                if (!$linea || $cantidad > $linea->cantidad - $revertidas->get($detalleId, 0)) {
                    throw ValidationException::withMessages(['lineas' => 'Verifica que las cantidades estén pendientes y correspondan al comprobante.']);
                }
                $lineas[] = [
                    'detalle_id' => $linea->id, 'producto_id' => $linea->producto_id,
                    'cantidad' => (int) $cantidad, 'importe' => round($cantidad * $linea->precio, 2),
                ];
            }
            if (!$lineas) {
                throw ValidationException::withMessages(['lineas' => 'Indica al menos una cantidad pendiente.']);
            }
            $kardex->bloquearProductos($lineas);
            $reversion = Reversion::create([
                'documento_type' => $original->getMorphClass(), 'documento_id' => $original->id,
                'almacen_id' => $original->almacen_id, 'user_id' => $request->user()->id,
                'tipo' => $datos['operacion'], 'motivo' => $datos['motivo'],
                'total' => round(array_sum(array_column($lineas, 'importe')), 2),
            ]);
            $costosVenta = $venta ? $original->inventarios()
                ->selectRaw('producto_id, SUM(total_salida) / NULLIF(SUM(cantidad_salida), 0) AS costo')
                ->groupBy('producto_id')->pluck('costo', 'producto_id') : collect();
            foreach ($lineas as $linea) {
                $producto = $linea['producto_id'];
                if ($venta && !isset($costosVenta[$producto])) {
                    throw ValidationException::withMessages(['lineas' => 'La venta no tiene un costo de salida registrado para uno de sus productos.']);
                }
                DB::table('reversion_lineas')->insert([
                    'reversion_id' => $reversion->id, 'detalle_id' => $linea['detalle_id'],
                    'cantidad' => $linea['cantidad'], 'importe' => $linea['importe'],
                ]);
                $kardex->registrar($reversion, $producto, $original->almacen_id,
                    $venta ? $linea['cantidad'] : -$linea['cantidad'],
                    $venta ? (float) $costosVenta[$producto] : null, "Reversión #{$reversion->id}");
            }
        }, 3);

        return back()->with('status', 'Reversión registrada y reflejada en Kárdex.');
    }

    private function documento(Request $request, string $tipo, int $id): Ventas|Compras
    {
        Gate::authorize($tipo === 'ventas' ? 'registrar-ventas' : 'registrar-compras');
        $documento = ($tipo === 'ventas' ? Ventas::class : Compras::class)::findOrFail($id);
        abort_unless($request->user()->puedeOperarAlmacen($documento->almacen_id), 403);
        return $documento;
    }

    private function historial(Ventas|Compras $documento)
    {
        return Reversion::where('documento_type', $documento->getMorphClass())->where('documento_id', $documento->id);
    }

    private function cantidades(Ventas|Compras $documento)
    {
        return DB::table('reversion_lineas')->whereIn('reversion_id', $this->historial($documento)->select('id'))
            ->selectRaw('detalle_id, SUM(cantidad) AS cantidad')->groupBy('detalle_id')->pluck('cantidad', 'detalle_id');
    }
}
