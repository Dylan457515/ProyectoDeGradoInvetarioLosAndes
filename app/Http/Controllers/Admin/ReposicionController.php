<?php

namespace App\Http\Controllers\Admin;

use App\Models\Almacenes;
use App\Services\HistorialPronosticos;
use App\Services\Modulos;
use App\Services\ReposicionInventario;
use Illuminate\Http\Request;

class ReposicionController
{
    public function index(Request $request, ReposicionInventario $reposicion, HistorialPronosticos $historial, Modulos $modulos)
    {
        abort_unless($reposicion->disponible(false), 403);
        $usuario = $request->user();
        $filtros = $request->validate([
            'almacen_id' => 'nullable|integer|exists:almacenes,id',
            'solo_riesgos' => 'sometimes|boolean',
        ]);
        $almacen = isset($filtros['almacen_id'])
            ? (int) $filtros['almacen_id']
            : $reposicion->almacenPara($usuario, $request->session()->get('sucursal_activa_id'));
        abort_if($almacen !== null && !$usuario->puedeOperarAlmacen($almacen), 403);

        $puedeTrasladar = $modulos->visible('transferencias') && $usuario->can('mover-inventario')
            && $usuario->limiteAlmacen() === null;
        $puedeComprar = $modulos->visible('ordenes') && $usuario->can('registrar-compras');
        $soloRiesgos = $request->boolean('solo_riesgos');
        $filas = $reposicion->calcular($almacen, $puedeTrasladar)
            ->filter(fn ($fila) => $soloRiesgos ? $fila['riesgo'] : ($fila['riesgo'] || $fila['reposicion'] > 0))
            ->sortBy([['riesgo', 'desc'], ['dias_stock', 'asc'], ['producto', 'asc']])->values();
        $pagina = max(1, $request->integer('page', 1));
        $sugerencias = new \Illuminate\Pagination\LengthAwarePaginator($filas->forPage($pagina, 25), $filas->count(),
            25, $pagina, ['path' => $request->url(), 'query' => $request->query()]);

        return view('admin.operaciones.reposicion', [
            'sugerencias' => $sugerencias, 'calidad' => $historial->resumen($almacen),
            'almacen' => $almacen === null ? null : Almacenes::find($almacen), 'soloRiesgos' => $soloRiesgos,
            'puedeComprar' => $puedeComprar, 'puedeTrasladar' => $puedeTrasladar,
        ]);
    }
}
