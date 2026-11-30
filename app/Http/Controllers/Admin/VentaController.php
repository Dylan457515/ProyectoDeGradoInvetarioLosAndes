<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ventas;
use Illuminate\Http\Request;

class VentaController extends Controller
{
    // Listado de ventas
    public function index()
    {
        return view('admin.ventas.index');
    }

    // Formulario de nueva venta
    public function create()
    {
        return view('admin.ventas.create');
    }

    // Detalle de una venta
    public function show(Ventas $venta)
    {
        return view('admin.ventas.show', compact('venta'));
    }

    // Comprobante térmico para impresión con código QR
    public function ticket(Ventas $venta)
    {
        return view('admin.ventas.ticket', compact('venta'));
    }
}
