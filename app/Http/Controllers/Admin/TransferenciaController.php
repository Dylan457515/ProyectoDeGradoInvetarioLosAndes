<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Transferencias;
use App\Services\EspacioAlmacen;
use Illuminate\Http\Request;

class TransferenciaController extends Controller
{
    public function index(Request $request)
    {
        $almacen = $request->user()->limiteAlmacen();
        $transferencias = Transferencias::with(['AlmacenOrigen', 'AlmacenDestino'])
            ->when($almacen, fn ($query) => $query->where(fn ($sucursales) => $sucursales
                ->where('almacen_origen_id', $almacen)->orWhere('almacen_destino_id', $almacen)))
            ->latest('id')->paginate(15);

        return view('admin.transferencias.index', compact('transferencias'));
    }

    public function create()
    {
        return view('admin.transferencias.create');
    }

    public function show(Request $request, Transferencias $transferencia, EspacioAlmacen $espacio)
    {
        abort_unless($request->user()->puedeOperarAlmacen($transferencia->almacen_origen_id)
            || $request->user()->puedeOperarAlmacen($transferencia->almacen_destino_id), 403);

        $transferencia->load(['AlmacenOrigen', 'AlmacenDestino', 'detalles.producto']);

        return view('admin.transferencias.show', ['transferencia' => $transferencia, 'despachos' => $espacio->despachos($transferencia)]);
    }
}
