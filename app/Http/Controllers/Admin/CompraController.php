<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Compras;
use App\Services\FiltrosReporte;
use Illuminate\Http\Request;

class CompraController extends Controller
{
    // Listar compras
    public function index(Request $request)
    {
        $filtros = $request->validate(FiltrosReporte::reglas($request));
        $almacen = $request->user()->limiteAlmacen() ?? session('sucursal_activa_id');
        $total = FiltrosReporte::documentos('compras', $almacen, $filtros)->count();

        return view('admin.compras.index', compact('filtros', 'almacen', 'total'));
    }

    // Formulario de creación
    public function create()
    {
        return view('admin.compras.create');
    }

    // Detalle de compra
    public function show(Compras $compra)
    {
        abort_if(auth()->user()->almacen_id && auth()->user()->almacen_id != $compra->almacen_id, 403);
        return view('admin.compras.show', compact('compra'));
    }
}
