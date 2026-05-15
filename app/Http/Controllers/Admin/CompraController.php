<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Compras;
use Illuminate\Http\Request;

class CompraController extends Controller
{
    // Listar compras
    public function index()
    {
        return view('admin.compras.index');
    }

    // Formulario de creación
    public function create()
    {
        return view('admin.compras.create');
    }

    // Detalle de compra
    public function show(Compras $compra)
    {
        return view('admin.compras.show', compact('compra'));
    }
}
