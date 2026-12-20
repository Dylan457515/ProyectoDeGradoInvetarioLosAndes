<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ventas;
use App\Services\EspacioAlmacen;
use App\Services\Marca;
use App\Services\FiltrosReporte;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\Request;

class VentaController extends Controller
{
    // Listado de ventas
    public function index(Request $request)
    {
        $filtros = $request->validate(FiltrosReporte::reglas($request));
        $almacen = $request->user()->limiteAlmacen() ?? session('sucursal_activa_id');
        $total = FiltrosReporte::documentos('ventas', $almacen, $filtros)->count();

        return view('admin.ventas.index', compact('filtros', 'almacen', 'total'));
    }

    // Formulario de nueva venta
    public function create()
    {
        return view('admin.ventas.create');
    }

    // Detalle de una venta
    public function show(Ventas $venta, EspacioAlmacen $espacio)
    {
        abort_if(auth()->user()->almacen_id && auth()->user()->almacen_id != $venta->almacen_id, 403);
        return view('admin.ventas.show', ['venta' => $venta, 'despachos' => $espacio->despachos($venta)]);
    }

    // Comprobante térmico para impresión con código QR
    public function ticket(Ventas $venta, Marca $marca)
    {
        abort_if(auth()->user()->almacen_id && auth()->user()->almacen_id != $venta->almacen_id, 403);
        $venta->load(['detalles.producto', 'cliente', 'Almacenes']);
        $identidad = $marca->datos();
        $svg = (new Writer(new ImageRenderer(new RendererStyle(110), new SvgImageBackEnd())))
            ->writeString("Venta: {$venta->serie}-{$venta->correlativo} | Total: {$venta->total} | Fecha: {$venta->fecha}");
        $qr = 'data:image/svg+xml;base64,'.base64_encode($svg);
        $logo = $marca->visible('reportes');
        return view('admin.ventas.ticket', compact('venta', 'identidad', 'logo', 'qr'));
    }
}
