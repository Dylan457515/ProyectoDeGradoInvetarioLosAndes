<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Almacenes;
use App\Models\Compras;
use App\Models\Ventas;
use App\Services\ArchivoReporte;
use App\Services\Kardex;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ReporteController extends Controller
{
    public function indice(Request $request, string $reporte, ArchivoReporte $archivo, Kardex $kardex)
    {
        if (in_array($reporte, ['compras', 'ventas'], true)) {
            Gate::authorize('consultar-'.$reporte);
        }

        $filtro = $request->validate([
            'formato' => 'required|in:pdf,xlsx,imprimir',
            'almacen' => 'nullable|integer|exists:almacenes,id',
            'producto' => 'nullable|integer|exists:productos,id',
            'buscar' => 'nullable|string|max:100',
            'desde' => 'nullable|date_format:Y-m-d',
            'hasta' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('desde'), 'after_or_equal:desde')],
        ]);
        $almacen = $request->user()->almacen_id ?? ($filtro['almacen'] ?? session('sucursal_activa_id'));
        $contexto = $almacen ? Almacenes::find($almacen)?->nombre : 'Todos los almacenes';
        $limite = $filtro['formato'] === 'xlsx' ? 15000 : 2500;
        $total = null;

        if ($reporte === 'existencias') {
            $titulo = 'Existencias por almacén';
            $columnas = [['SKU','texto',18], ['Producto','texto',40], ['Almacén','texto',27],
                ['Stock mínimo','entero',15], ['Existencias','entero',15], ['Estado','texto',15], ['Valor (Bs.)','dinero',19]];
            $busqueda = $filtro['buscar'] ?? null;
            $filas = $kardex->existencias($almacen)
                ->when($busqueda, fn ($q) => $q->where(fn ($q) =>
                    $q->where('productos.nombre', 'like', "%{$busqueda}%")->orWhere('productos.sku', 'like', "%{$busqueda}%")))
                ->orderBy('productos.nombre')->orderBy('almacenes.nombre')->limit($limite + 1)->get()
                ->map(fn ($fila) => [$fila->sku, $fila->producto, $fila->almacen, (int) $fila->stock_minimo,
                    (int) $fila->cantidad, $fila->cantidad == 0 ? 'Agotado' : ($fila->cantidad <= $fila->stock_minimo ? 'Bajo' : 'Disponible'),
                    (float) $fila->valor])->all();
            $total = 'Inventario valorizado: Bs. '.number_format(array_sum(array_column($filas, 6)), 2);
            if ($busqueda) {
                $contexto .= ' | Búsqueda: '.$busqueda;
            }
        } elseif ($reporte === 'kardex') {
            $titulo = 'Kárdex perpetuo';
            $columnas = [['Fecha','fecha',22], ['Producto','texto',31], ['Almacén','texto',24], ['Movimiento','texto',30],
                ['Entrada','entero',13], ['Salida','entero',10], ['Saldo','entero',10], ['Costo promedio','costo',18], ['Valor saldo (Bs.)','dinero',19]];
            $query = $kardex->movimientos($almacen, $filtro['producto'] ?? null);
            $filas = $this->periodo($query, $filtro, 'created_at')->limit($limite + 1)->get()
                ->map(fn ($fila) => [$fila->created_at, $fila->Productos->nombre, $fila->Almacenes->nombre, $fila->detalle,
                    (int) $fila->cantidad_entrada, (int) $fila->cantidad_salida, (int) $fila->cantidad_balance,
                    (float) $fila->costo_balance, (float) $fila->total_balance])->all();
            if (!empty($filtro['producto'])) {
                $contexto .= ' | Producto: '.\App\Models\Productos::find($filtro['producto'])?->nombre;
            }
        } else {
            $esVenta = $reporte === 'ventas';
            $tercero = $esVenta ? 'cliente' : 'Proveedores';
            $titulo = $esVenta ? 'Reporte de ventas' : 'Reporte de compras';
            $columnas = [['Fecha','fecha',23], ['Comprobante','texto',23], [$esVenta ? 'Cliente' : 'Proveedor','texto',34],
                ['Almacén','texto',26], ['Total (Bs.)','dinero',20]];
            $query = ($esVenta ? Ventas::query() : Compras::query())->with([$tercero, 'Almacenes'])
                ->when($almacen, fn ($q) => $q->where('almacen_id', $almacen));
            $filas = $this->periodo($query, $filtro, 'fecha')->orderByDesc('fecha')->orderByDesc('id')
                ->limit($limite + 1)->get()
                ->map(fn ($fila) => [CarbonImmutable::parse($fila->fecha), "{$fila->serie}-{$fila->correlativo}",
                    $fila->{$tercero}?->nombre, $fila->Almacenes->nombre, (float) $fila->total])->all();
            $total = 'Total: Bs. '.number_format(array_sum(array_column($filas, 4)), 2);
        }
        if (count($filas) > $limite) {
            throw ValidationException::withMessages(['formato' => 'El reporte supera el límite de este formato. Reduce el período o selecciona un almacén, producto o búsqueda.']);
        }
        if (!empty($filtro['desde']) || !empty($filtro['hasta'])) {
            $contexto .= ' | Período: '.($filtro['desde'] ?? 'inicio').' a '.($filtro['hasta'] ?? 'hoy');
        }
        return $archivo->entregar($filtro['formato'], $titulo, $contexto ?? '', $columnas, $filas, $total);
    }

    public function venta(Request $request, Ventas $venta, ArchivoReporte $archivo)
    {
        return $this->comprobante($request, $venta, $archivo);
    }

    public function compra(Request $request, Compras $compra, ArchivoReporte $archivo)
    {
        return $this->comprobante($request, $compra, $archivo);
    }

    private function comprobante(Request $request, Ventas|Compras $documento, ArchivoReporte $archivo)
    {
        abort_if($request->user()->almacen_id && $request->user()->almacen_id != $documento->almacen_id, 403);
        $formato = $request->validate(['formato' => 'required|in:pdf,xlsx,imprimir'])['formato'];
        $esVenta = $documento instanceof Ventas;
        $tercero = $esVenta ? 'cliente' : 'Proveedores';
        $documento->load(['detalles.producto', $tercero, 'Almacenes']);
        $titulo = ($esVenta ? 'Comprobante de venta' : 'Comprobante de compra')." {$documento->serie}-{$documento->correlativo}";
        $contexto = CarbonImmutable::parse($documento->fecha)->format('d/m/Y H:i').' | '.
            ($documento->{$tercero}?->nombre ?? '').' | '.$documento->Almacenes->nombre;
        $columnas = [['SKU','texto',19], ['Producto','texto',42], ['Cantidad','entero',14],
            ['Precio unitario (Bs.)','dinero',23], ['Subtotal (Bs.)','dinero',20]];
        $filas = $documento->detalles->map(fn ($fila) => [$fila->producto?->sku, $fila->producto?->nombre,
            (int) $fila->cantidad, (float) $fila->precio, (float) $fila->subtotal])->all();
        return $archivo->entregar($formato, $titulo, $contexto, $columnas, $filas, 'Total: Bs. '.number_format($documento->total, 2));
    }

    private function periodo($query, array $filtros, string $campo)
    {
        return $query->when($filtros['desde'] ?? null, fn ($q, $fecha) => $q->where($campo, '>=', CarbonImmutable::parse($fecha)->startOfDay()))
            ->when($filtros['hasta'] ?? null, fn ($q, $fecha) => $q->where($campo, '<', CarbonImmutable::parse($fecha)->startOfDay()->addDay()));
    }
}
