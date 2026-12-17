<?php

namespace App\Http\Controllers\Admin;

use App\Models\Almacenes;
use App\Models\Compras;
use App\Models\OrdenesCompra;
use App\Models\Productos;
use App\Models\Proveedores;
use App\Services\Kardex;
use App\Services\Comprobantes;
use App\Services\PlazosCompra;
use App\Services\RedaccionOperativa;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrdenCompraController
{
    public function index(Request $request, PlazosCompra $plazos)
    {
        $almacen = $request->user()->limiteAlmacen();
        $ordenes = OrdenesCompra::query()->with('Proveedores')
            ->when($almacen, fn ($query) => $query->where('almacen_id', $almacen))
            ->latest('id')->paginate(20);

        return view('admin.operaciones.ordenes', [
            'ordenes' => $ordenes,
            'ordenesAtrasadas' => $plazos->evaluarPendientes(CarbonImmutable::today(), $almacen, $ordenes->pluck('id')->all())
                ->where('atrasada', true)->pluck('orden_id')->flip(),
            'almacenes' => Almacenes::activos()->when($almacen, fn ($query) => $query->whereKey($almacen))->orderBy('nombre')->get(),
            'proveedores' => Proveedores::activos()->orderBy('nombre')->get(),
            'productos' => Productos::activos()->orderBy('nombre')->get(['id', 'nombre', 'sku']),
            'almacenSugerido' => $almacen ?? ($request->integer('almacen_id') ?: $request->session()->get('sucursal_activa_id')),
            'proveedorSugerido' => $request->integer('proveedor_id'),
        ]);
    }

    public function store(Request $request)
    {
        $datos = $request->validate([
            'almacen_id' => 'required|integer|exists:almacenes,id,archivado_en,NULL',
            'proveedor_id' => 'required|integer|exists:proveedores,id,archivado_en,NULL',
            'observacion' => 'nullable|string|max:255',
            'fecha_entrega_prevista' => 'nullable|date_format:Y-m-d|after_or_equal:today',
            'lineas' => 'required|array|min:1|max:100',
            'lineas.*.producto_id' => 'required|integer|distinct|exists:productos,id,archivado_en,NULL',
            'lineas.*.cantidad' => 'required|integer|min:1|max:1000000',
            'lineas.*.precio' => 'required|numeric|min:0|max:999999.99|decimal:0,2',
        ]);
        abort_unless($request->user()->puedeOperarAlmacen($datos['almacen_id']), 403);
        $total = $this->total($datos['lineas']);
        $orden = DB::transaction(function () use ($datos, $total) {
            Proveedores::bloquearActivos([$datos['proveedor_id']], 'proveedor_id');
            Almacenes::bloquearActivos([$datos['almacen_id']], 'almacen_id');
            Productos::bloquearActivos(array_column($datos['lineas'], 'producto_id'), 'lineas');
            $orden = OrdenesCompra::create([
                'tipo_comprobante' => 1, 'serie' => 'OC', 'correlativo' => 0, 'fecha' => now(),
                'proveedor_id' => $datos['proveedor_id'], 'almacen_id' => $datos['almacen_id'],
                'observacion' => $datos['observacion'] ?? null, 'total' => $total, 'estado' => 'emitida',
                'fecha_entrega_prevista' => $datos['fecha_entrega_prevista'] ?? null,
            ]);
            $orden->update(['correlativo' => $orden->id]);
            DB::table('orden_compra_lineas')->insert(array_map(fn ($linea) => [
                'orden_id' => $orden->id, 'producto_id' => $linea['producto_id'],
                'cantidad' => $linea['cantidad'], 'precio' => $linea['precio'],
            ], $datos['lineas']));
            return $orden;
        }, 3);

        return redirect()->route('admin.ordenes.show', $orden)->with('status', 'Orden de compra emitida.');
    }

    public function show(Request $request, OrdenesCompra $orden, PlazosCompra $plazos)
    {
        $this->autorizar($request, $orden);
        $pendientes = $plazos->evaluarPendientes(CarbonImmutable::today(), $orden->almacen_id, $orden->id);

        return $this->detalle($orden, $pendientes);
    }

    public function redactar(Request $request, OrdenesCompra $orden, PlazosCompra $plazos, RedaccionOperativa $redaccion)
    {
        $this->autorizar($request, $orden);
        $pendientes = $plazos->evaluarPendientes(CarbonImmutable::today(), $orden->almacen_id, $orden->id);
        $vencida = $pendientes->where('atrasada', true)->sortBy('fecha')->first();
        if ($vencida === null) {
            return to_route('admin.ordenes.show', $orden)->with('status', 'La orden ya no tiene cantidades atrasadas.');
        }

        $parrafo = $redaccion->seguimiento($orden->estado === 'parcial', $vencida['estimada']);
        $referencia = $orden->serie.'-'.$orden->correlativo;
        $proveedor = $orden->load('Proveedores')->Proveedores?->nombre;
        $saludo = $proveedor ? "Hola, equipo de {$proveedor}." : 'Hola.';
        $fecha = $vencida['fecha']->format('d/m/Y');
        $tipoFecha = $vencida['estimada'] ? 'La primera fecha estimada de entrega era' : 'La fecha prevista de entrega era';
        $detalle = $pendientes->map(fn ($linea) => "- {$linea['nombre']} ({$linea['sku']}) · {$linea['pendientes']} pendientes")->implode("\n");
        $texto = "Asunto: Seguimiento de la orden {$referencia}\n\n{$saludo}\n\n"
            ."Les escribimos por la orden {$referencia}. {$tipoFecha} el {$fecha}. El saldo pendiente es el siguiente:\n\n{$detalle}\n\n"
            .($parrafo ?? '¿Podrían confirmarnos la nueva fecha de entrega? Si pueden entregar una parte, indíquennos qué productos y cantidades estarían disponibles.')
            ."\n\nGracias.\nEquipo de Compras";

        return $this->detalle($orden, $pendientes, ['texto' => $texto, 'gemini' => $parrafo !== null]);
    }

    private function detalle(OrdenesCompra $orden, Collection $pendientes, ?array $borrador = null)
    {
        return view('admin.operaciones.orden', [
            'orden' => $orden->loadMissing('Proveedores'),
            'almacen' => Almacenes::find($orden->almacen_id),
            'lineas' => DB::table('orden_compra_lineas')
                ->join('productos', 'productos.id', '=', 'orden_compra_lineas.producto_id')
                ->where('orden_id', $orden->id)->get(['orden_compra_lineas.*', 'productos.nombre', 'productos.sku']),
            'compras' => Compras::where('orden_compra_id', $orden->id)->orderBy('id')->get(),
            'serieCompra' => Comprobantes::serieCompra(),
            'solicitudRecepcion' => (string) Str::uuid(),
            'lineasAtrasadas' => $pendientes->where('atrasada', true)->count(),
            'borrador' => $borrador,
        ]);
    }

    public function recibir(Request $request, OrdenesCompra $orden, Kardex $kardex)
    {
        $this->autorizar($request, $orden);
        $datos = $request->validate([
            'tipo_comprobante' => 'required|in:1,2',
            'solicitud' => 'required|uuid',
            'referencia_proveedor' => 'nullable|string|max:64',
            'fecha' => 'required|date_format:Y-m-d|before_or_equal:today',
            'lineas' => 'required|array|max:100',
            'lineas.*' => 'nullable|integer|min:0|max:1000000',
        ]);
        $compra = DB::transaction(function () use ($datos, $orden, $kardex) {
            Comprobantes::bloquearNumeracion('compras');
            Proveedores::lockForUpdate()->findOrFail($orden->proveedor_id);
            $orden = OrdenesCompra::lockForUpdate()->findOrFail($orden->id);
            $existente = Compras::where('solicitud_uuid', $datos['solicitud'])->where('orden_compra_id', $orden->id)->first();
            if ($existente) {
                return $existente;
            }

            if (!in_array($orden->estado, ['emitida', 'parcial'], true)) {
                throw ValidationException::withMessages(['lineas' => 'La orden no tiene recepciones disponibles.']);
            }
            $lineas = DB::table('orden_compra_lineas')->where('orden_id', $orden->id)->get()->keyBy('id');
            $recibidas = [];
            foreach (array_filter($datos['lineas']) as $id => $cantidad) {
                $linea = $lineas->get($id);
                if (!$linea || $cantidad > $linea->cantidad - $linea->recibida) {
                    throw ValidationException::withMessages(['lineas' => 'La cantidad recibida supera lo pendiente o la línea no pertenece a esta orden.']);
                }
                $recibidas[] = ['id' => $id, 'producto_id' => $linea->producto_id, 'cantidad' => $cantidad, 'precio' => $linea->precio];
            }
            if (!$recibidas) {
                throw ValidationException::withMessages(['lineas' => 'Indica al menos una cantidad recibida.']);
            }
            $kardex->bloquearProductos($recibidas);
            $compra = Comprobantes::crearCompra([
                'tipo_comprobante' => $datos['tipo_comprobante'], 'fecha' => $datos['fecha'],
                'solicitud_uuid' => $datos['solicitud'],
                'referencia_proveedor' => $datos['referencia_proveedor'] ?? null,
                'orden_compra_id' => $orden->id, 'proveedor_id' => $orden->proveedor_id,
                'almacen_id' => $orden->almacen_id, 'total' => $this->total($recibidas),
                'observacion' => "Recepción de orden OC-{$orden->correlativo}",
            ]);
            foreach ($recibidas as $linea) {
                $compra->detalles()->create([
                    'producto_id' => $linea['producto_id'], 'cantidad' => $linea['cantidad'],
                    'precio' => $linea['precio'], 'subtotal' => round($linea['cantidad'] * $linea['precio'], 2),
                ]);
                DB::table('orden_compra_lineas')->where('id', $linea['id'])->increment('recibida', $linea['cantidad']);
                $kardex->registrar($compra, $linea['producto_id'], $orden->almacen_id, $linea['cantidad'],
                    (float) $linea['precio'], "Recepción orden OC-{$orden->correlativo}");
            }
            $pendiente = DB::table('orden_compra_lineas')->where('orden_id', $orden->id)->whereColumn('recibida', '<', 'cantidad')->exists();
            $orden->update(['estado' => $pendiente ? 'parcial' : 'recibida']);
            return $compra;
        }, 3);

        return back()->with('status', "Recepción registrada como compra {$compra->serie}-{$compra->correlativo}.");
    }

    public function cancelar(Request $request, OrdenesCompra $orden)
    {
        $this->autorizar($request, $orden);
        DB::transaction(function () use ($orden) {
            $orden = OrdenesCompra::lockForUpdate()->findOrFail($orden->id);
            if (!in_array($orden->estado, ['emitida', 'parcial'], true)) {
                throw ValidationException::withMessages(['lineas' => 'Esta orden no se puede cerrar.']);
            }
            $orden->update(['estado' => $orden->estado === 'parcial' ? 'cerrada_parcial' : 'cancelada']);
        }, 3);
        return back()->with('status', 'Saldo pendiente de la orden cancelado.');
    }

    private function autorizar(Request $request, OrdenesCompra $orden): void
    {
        abort_if($request->user()->limiteAlmacen() !== null
            && !$request->user()->puedeOperarAlmacen((int) $orden->almacen_id), 403);
    }

    private function total(array $lineas): float
    {
        $total = round(array_sum(array_map(fn ($linea) => $linea['cantidad'] * $linea['precio'], $lineas)), 2);
        if ($total > 99999999.99) {
            throw ValidationException::withMessages(['lineas' => 'El total excede el máximo admitido para un comprobante.']);
        }
        return $total;
    }
}
