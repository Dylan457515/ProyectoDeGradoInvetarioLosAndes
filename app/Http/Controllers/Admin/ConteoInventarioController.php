<?php

namespace App\Http\Controllers\Admin;

use App\Models\Almacenes;
use App\Models\ConteoInventario;
use App\Models\Productos;
use App\Services\Kardex;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ConteoInventarioController
{
    public function index(Request $request)
    {
        $almacen = $request->user()->limiteAlmacen();
        $conteos = ConteoInventario::query()
            ->join('almacenes', 'almacenes.id', '=', 'conteos_inventario.almacen_id')
            ->when($almacen, fn ($query) => $query->where('almacen_id', $almacen))
            ->latest('conteos_inventario.id')->paginate(20, ['conteos_inventario.*', 'almacenes.nombre as almacen']);

        return view('admin.operaciones.conteos', [
            'conteos' => $conteos,
            'almacenes' => Almacenes::activos()->when($almacen, fn ($query) => $query->whereKey($almacen))->orderBy('nombre')->get(),
            'productos' => Productos::activos()->orderBy('nombre')->get(['id', 'nombre', 'sku']),
        ]);
    }

    public function store(Request $request, Kardex $kardex)
    {
        $datos = $request->validate([
            'almacen_id' => 'required|integer|exists:almacenes,id,archivado_en,NULL',
            'motivo' => 'required|string|max:500',
            'lineas' => 'required|array|min:1|max:100',
            'lineas.*.producto_id' => 'required|integer|distinct|exists:productos,id,archivado_en,NULL',
            'lineas.*.cantidad' => 'required|integer|min:0|max:1000000',
            'lineas.*.costo' => 'nullable|numeric|min:0|max:999999.9999|decimal:0,4',
        ]);
        $almacen = (int) $datos['almacen_id'];
        abort_unless($request->user()->puedeOperarAlmacen($almacen), 403);

        $conteo = DB::transaction(function () use ($request, $datos, $almacen, $kardex) {
            Almacenes::bloquearActivos([$almacen], 'almacen_id');
            Productos::bloquearActivos(array_column($datos['lineas'], 'producto_id'), 'lineas');
            $conteo = ConteoInventario::create([
                'almacen_id' => $almacen, 'user_id' => $request->user()->id, 'motivo' => $datos['motivo'], 'estado' => 'pendiente',
            ]);
            foreach ($datos['lineas'] as $linea) {
                $saldo = $kardex->ultimo($linea['producto_id'], $almacen, true);
                $existencia = (int) ($saldo?->cantidad_balance ?? 0);
                if ($linea['cantidad'] > $existencia && $existencia <= 0 && !isset($linea['costo'])) {
                    throw ValidationException::withMessages(['lineas' => 'Indica el costo unitario de los productos nuevos o sin saldo.']);
                }
                DB::table('conteo_inventario_lineas')->insert([
                    'conteo_id' => $conteo->id, 'producto_id' => $linea['producto_id'],
                    'saldo_id' => $saldo?->id, 'existencia' => $existencia, 'cantidad' => $linea['cantidad'],
                    'costo' => $existencia > 0 ? null : ($linea['costo'] ?? null),
                ]);
            }
            return $conteo;
        }, 3);

        if ($request->is('api/*')) {
            return response()->json(['data' => $conteo->only(['id', 'almacen_id', 'estado', 'motivo', 'created_at'])], 201);
        }

        return redirect()->route('admin.conteos.show', $conteo)->with('status', 'Conteo registrado. Está pendiente de revisión.');
    }

    public function show(Request $request, ConteoInventario $conteo)
    {
        abort_unless($request->user()->puedeOperarAlmacen($conteo->almacen_id), 403);
        $lineas = DB::table('conteo_inventario_lineas')
            ->join('productos', 'productos.id', '=', 'conteo_inventario_lineas.producto_id')
            ->where('conteo_id', $conteo->id)->get(['conteo_inventario_lineas.*', 'productos.nombre', 'productos.sku']);

        return view('admin.operaciones.conteo', [
            'conteo' => $conteo, 'lineas' => $lineas, 'almacen' => Almacenes::findOrFail($conteo->almacen_id),
        ]);
    }

    public function resolver(Request $request, ConteoInventario $conteo, Kardex $kardex)
    {
        abort_unless($request->user()->puedeOperarAlmacen($conteo->almacen_id), 403);
        $decision = $request->validate(['decision' => 'required|in:aprobado,descartado'])['decision'];
        DB::transaction(function () use ($request, $conteo, $kardex, $decision) {
            $conteo = ConteoInventario::lockForUpdate()->findOrFail($conteo->id);
            if ($conteo->estado !== 'pendiente') {
                throw ValidationException::withMessages(['decision' => 'Este conteo ya fue resuelto.']);
            }
            if ($decision === 'aprobado') {
                $lineas = DB::table('conteo_inventario_lineas')->where('conteo_id', $conteo->id)->get();
                $kardex->bloquearProductos($lineas->map(fn ($linea) => (array) $linea)->all());
                foreach ($lineas as $linea) {
                    $saldo = $kardex->ultimo($linea->producto_id, $conteo->almacen_id, true);
                    if ((int) $saldo?->id !== (int) $linea->saldo_id) {
                        throw ValidationException::withMessages(['decision' => 'El stock cambió después del registro. Realiza un nuevo conteo.']);
                    }
                    $diferencia = $linea->cantidad - $linea->existencia;
                    if ($diferencia !== 0) {
                        $kardex->registrar($conteo, $linea->producto_id, $conteo->almacen_id, $diferencia,
                            $linea->costo === null ? null : (float) $linea->costo, "Ajuste por conteo #{$conteo->id}");
                    }
                }
            }
            $conteo->update(['estado' => $decision, 'resuelto_por' => $request->user()->id]);
        }, 3);

        return back()->with('status', $decision === 'aprobado' ? 'Conteo aprobado y conciliado con Kárdex.' : 'Conteo descartado.');
    }
}
