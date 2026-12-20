<?php

namespace App\Livewire\Admin\Transferencias;

use App\Models\Almacenes;
use App\Models\DetallesProducto;
use App\Models\Inventarios;
use App\Models\Productos;
use App\Services\Kardex;
use App\Services\EspacioAlmacen;
use App\Services\Comprobantes;
use Livewire\Attributes\Locked;
use App\Models\Transferencias;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class CreateTransferencia extends Component
{
    private const SERIE = 'TRF';

    #[Locked]
    public string $solicitud;
    public $fecha;
    public $almacen_origen_id;
    public $almacen_destino_id;
    public $observacion = '';

    // Detalle
    public $producto_id;
    public $lote_id;
    public $cantidad = 1;
    #[Locked]
    public $stock_disponible = 0;

    // Lista de ítems
    #[Locked]
    public $items = [];
    #[Locked]
    public $total = 0;

    public function mount()
    {
        $this->almacen_origen_id = auth()->user()->limiteAlmacen() ?? session('sucursal_activa_id');
        $this->fecha = now()->format('Y-m-d');
        $this->solicitud = (string) Str::uuid();
        if (request()->query('preparar') === '1') {
            $datos = request()->validate([
                'origen' => 'required|integer|exists:almacenes,id,archivado_en,NULL',
                'destino' => 'required|integer|exists:almacenes,id,archivado_en,NULL|different:origen',
                'producto' => 'required|integer|exists:productos,id,archivado_en,NULL',
                'cantidad' => 'required|integer|min:1|max:2147483647',
            ]);
            $usuario = auth()->user();
            abort_unless($usuario->puedeOperarAlmacen((int) $datos['origen'])
                && $usuario->puedeOperarAlmacen((int) $datos['destino']), 403);
            $this->almacen_origen_id = $datos['origen'];
            $this->almacen_destino_id = $datos['destino'];
            $this->producto_id = $datos['producto'];
            $this->cantidad = $datos['cantidad'];
            $this->checkStock();
        }
    }

    public function updatedAlmacenOrigenId()
    {
        $this->lote_id = null;
        $this->checkStock();
    }

    public function updatedProductoId()
    {
        $this->lote_id = null;
        $this->checkStock();
    }

    public function checkStock()
    {
        Gate::authorize('mover-inventario');
        if ($this->producto_id && $this->almacen_origen_id) {
            abort_unless(auth()->user()->puedeOperarAlmacen((int) $this->almacen_origen_id), 403);
            $last = Inventarios::where('producto_id', $this->producto_id)
                ->where('almacen_id', $this->almacen_origen_id)
                ->orderBy('id', 'desc')
                ->first();
            $reservado = collect($this->items)->where('producto_id', $this->producto_id)->sum('cantidad');
            $disponible = app(EspacioAlmacen::class)->disponibleParaSalida(
                (int) $this->almacen_origen_id, (int) $this->producto_id, (int) ($last?->cantidad_balance ?? 0)
            );
            $this->stock_disponible = max(0, $disponible - $reservado);
        } else {
            $this->stock_disponible = 0;
        }
    }

    public function addItem()
    {
        $this->validate([
            'almacen_origen_id' => 'required|exists:almacenes,id,archivado_en,NULL',
            'almacen_destino_id' => 'required|exists:almacenes,id,archivado_en,NULL|different:almacen_origen_id',
            'lote_id' => 'nullable|integer|min:1',
            'producto_id' => 'required|exists:productos,id,archivado_en,NULL',
            'cantidad' => 'required|integer|min:1',
        ]);

        $this->checkStock();

        if ($this->cantidad > $this->stock_disponible) {
            $this->dispatch('swal', [
                'icon' => 'error',
                'title' => 'Stock Insuficiente',
                'text' => "El almacén de origen sólo tiene {$this->stock_disponible} unidades disponibles.",
            ]);
            return;
        }

        $producto = Productos::find($this->producto_id);
        $precioUnitario = (float)$producto->precio;

        $this->items[] = [
            'producto_id' => $this->producto_id,
            'lote_id' => $this->lote_id ? (int) $this->lote_id : null,
            'nombre' => $producto->nombre,
            'cantidad' => $this->cantidad,
            'precio' => $precioUnitario,
            'subtotal' => $this->cantidad * $precioUnitario,
        ];

        $this->total = array_sum(array_column($this->items, 'subtotal'));
        $this->reset(['producto_id', 'lote_id', 'cantidad', 'stock_disponible']);
    }

    public function removeItem($index)
    {
        unset($this->items[$index]);
        $this->items = array_values($this->items);
        $this->total = array_sum(array_column($this->items, 'subtotal'));
        $this->checkStock();
    }

    public function save()
    {
        Gate::authorize('mover-inventario');
        $this->validate([
            'fecha' => 'required|date',
            'almacen_origen_id' => 'required|exists:almacenes,id,archivado_en,NULL',
            'almacen_destino_id' => 'required|exists:almacenes,id,archivado_en,NULL|different:almacen_origen_id',
            'items' => 'required|array|min:1',
        ]);
        abort_unless(auth()->user()->puedeOperarAlmacen((int) $this->almacen_origen_id), 403);

        try {
            DB::beginTransaction();
            Comprobantes::bloquearNumeracion('transferencias');
            if (Transferencias::where('solicitud_uuid', $this->solicitud)->exists()) {
                DB::commit();

                return redirect()->route('admin.transferencias.index');
            }

            $kardex = app(Kardex::class);
            Almacenes::bloquearActivos([$this->almacen_origen_id, $this->almacen_destino_id], 'almacen_origen_id');
            Productos::bloquearActivos(array_column($this->items, 'producto_id'), 'items');

            $fechaCompleta = Carbon::parse($this->fecha)->setTimeFrom(now());

            $transferencia = Comprobantes::crear(fn () => Transferencias::create([
                'tipo' => 1,
                'serie' => self::SERIE,
                'correlativo' => Comprobantes::siguiente(Transferencias::query()),
                'solicitud_uuid' => $this->solicitud,
                'fecha' => $fechaCompleta,
                'total' => $this->total,
                'observacion' => $this->observacion,
                'almacen_origen_id' => $this->almacen_origen_id,
                'almacen_destino_id' => $this->almacen_destino_id,
            ]), 'Ya existe una transferencia con esta serie y correlativo.');

            foreach ($this->items as $item) {
                // Guardar detalle
                DetallesProducto::create([
                    'producto_id' => $item['producto_id'],
                    'detalles_type' => Transferencias::class,
                    'detalles_id' => $transferencia->id,
                    'cantidad' => $item['cantidad'],
                    'precio' => $item['precio'],
                    'subtotal' => $item['subtotal'],
                ]);

                // 1. Descontar de Almacén Origen
                $lastOrigen = $kardex->ultimo($item['producto_id'], $this->almacen_origen_id, true);

                $balanceOrig = $lastOrigen ? (float)$lastOrigen->cantidad_balance : 0;
                $totalBalOrig = $lastOrigen ? (float)$lastOrigen->total_balance : 0;
                $costoOrig = (float) ($lastOrigen?->costo_balance ?? 0);

                if ($balanceOrig < (float)$item['cantidad']) {
                    throw new \Exception("Stock insuficiente en origen para '{$item['nombre']}'.");
                }

                $totalSalidaOrig = $balanceOrig === (float) $item['cantidad']
                    ? $totalBalOrig : min($totalBalOrig, round($costoOrig * (float) $item['cantidad'], 2));
                $nuevaCantOrig = $balanceOrig - (float)$item['cantidad'];
                $nuevoTotalOrig = max(0, $totalBalOrig - $totalSalidaOrig);
                $nuevoCostoOrig = $nuevaCantOrig > 0 ? round($nuevoTotalOrig / $nuevaCantOrig, 4) : $costoOrig;

                $trasladados = $kardex->guardar([
                    'detalle' => "Transferencia Salida a Sede Destino - {$transferencia->serie}-{$transferencia->correlativo}",
                    'cantidad_salida' => $item['cantidad'],
                    'costo_salida' => $costoOrig,
                    'total_salida' => $totalSalidaOrig,
                    'cantidad_balance' => $nuevaCantOrig,
                    'costo_balance' => $nuevoCostoOrig,
                    'total_balance' => round($nuevoTotalOrig, 2),
                    'producto_id' => $item['producto_id'],
                    'almacen_id' => $this->almacen_origen_id,
                    'inventariable_id' => $transferencia->id,
                    'inventariable_type' => Transferencias::class,
                ], $item['lote_id'] ?? null);

                // 2. Incrementar en Almacén Destino (CPP)
                $lastDest = $kardex->ultimo($item['producto_id'], $this->almacen_destino_id, true);

                $balanceDest = $lastDest ? (float)$lastDest->cantidad_balance : 0;
                $totalBalDest = $lastDest ? (float)$lastDest->total_balance : 0;

                $nuevaCantDest = $balanceDest + (float)$item['cantidad'];
                $nuevoTotalDest = $totalBalDest + $totalSalidaOrig;
                $nuevoCostoDest = $nuevaCantDest > 0 ? round($nuevoTotalDest / $nuevaCantDest, 4) : $costoOrig;

                $kardex->guardar([
                    'detalle' => "Transferencia Entrada desde Sede Origen - {$transferencia->serie}-{$transferencia->correlativo}",
                    'cantidad_entrada' => $item['cantidad'],
                    'costo_entrada' => $costoOrig,
                    'total_entrada' => $totalSalidaOrig,
                    'cantidad_balance' => $nuevaCantDest,
                    'costo_balance' => $nuevoCostoDest,
                    'total_balance' => round($nuevoTotalDest, 2),
                    'producto_id' => $item['producto_id'],
                    'almacen_id' => $this->almacen_destino_id,
                    'inventariable_id' => $transferencia->id,
                    'inventariable_type' => Transferencias::class,
                ], trasladados: $trasladados);
            }

            DB::commit();

            session()->flash('swal', [
                'icon' => 'success',
                'title' => 'Transferencia Registrada',
                'text' => "La transferencia {$transferencia->serie}-{$transferencia->correlativo} se procesó correctamente entre ambas sedes.",
            ]);

            return redirect()->route('admin.transferencias.index');

        } catch (ValidationException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Exception $e) {
            DB::rollBack();
            $this->dispatch('swal', [
                'icon' => 'error',
                'title' => 'Error al transferir',
                'text' => $e->getMessage(),
            ]);
        }
    }

    public function render()
    {
        return view('livewire.admin.transferencias.create-transferencia', [
            'serieTransferencia' => self::SERIE,
            'almacenes' => Almacenes::activos()->get(),
            'origenes' => Almacenes::activos()->when(auth()->user()->limiteAlmacen(), fn ($query, $id) => $query->whereKey($id))->get(),
            'lotesManuales' => $this->almacen_origen_id && $this->producto_id && auth()->user()->puedeOperarAlmacen((int) $this->almacen_origen_id)
                ? app(EspacioAlmacen::class)->opcionesManuales((int) $this->almacen_origen_id, (int) $this->producto_id) : null,
            'productos' => Productos::activos()->get(),
        ]);
    }
}
