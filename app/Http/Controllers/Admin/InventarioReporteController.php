<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Almacenes;
use App\Models\Productos;
use App\Services\Kardex;
use Illuminate\Http\Request;

class InventarioReporteController extends Controller
{
    public function index()
    {
        return view('admin.inventarios.index');
    }

    public function kardex(Request $request, Kardex $kardex)
    {
        $filtros = $request->validate([
            'producto' => 'nullable|integer|exists:productos,id',
            'almacen' => 'nullable|integer|exists:almacenes,id',
        ]);
        $almacen = $request->user()->almacen_id ?? ($filtros['almacen'] ?? session('sucursal_activa_id'));
        $movimientos = $kardex->movimientos($almacen, $filtros['producto'] ?? null)->paginate(25)->withQueryString();
        $productos = Productos::orderBy('nombre')->get(['id', 'nombre']);
        $almacenes = Almacenes::when($request->user()->almacen_id, fn ($query, $id) => $query->whereKey($id))
            ->orderBy('nombre')->get(['id', 'nombre']);

        return view('admin.inventarios.kardex', compact('movimientos', 'productos', 'almacenes', 'almacen'));
    }
}
