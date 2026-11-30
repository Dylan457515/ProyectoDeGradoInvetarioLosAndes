<?php

namespace App\Livewire\Admin\Transferencias;

use App\Models\Almacenes;
use App\Models\DetallesProducto;
use App\Models\Inventarios;
use App\Models\Productos;
use App\Models\RegistroAuditoria;
use App\Models\Transferencias;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class CreateTransferencia extends Component
{
    public $serie = 'TRF';
    public $correlativo;
    public $fecha;
    public $almacen_origen_id;
    public $almacen_destino_id;
    public $observacion = '';

    // Detalle
    public $producto_id;
    public $cantidad = 1;
    public $stock_disponible = 0;

    // Lista de ítems
    public $items = [];
    public $total = 0;

    public function mount()
    {
        $this->fecha = now()->format('Y-m-d');
        $ultimoCorrelativo = Transferencias::max('correlativo') ?? 0;
        $this->correlativo = $ultimoCorrelativo + 1;
    }

    public function updatedAlmacenOrigenId()
    {
        $this->checkStock();
    }

    public function updatedProductoId($value)
    {
        $this->checkStock();
    }

    public function checkStock()
    {
        if ($this->producto_id && $this->almacen_origen_id) {
            $last = Inventarios::where('producto_id', $this->producto_id)
                ->where('almacen_id', $this->almacen_origen_id)
                ->orderBy('id', 'desc')
                ->first();
            $this->stock_disponible = $last ? (float)$last->cantidad_balance : 0;
        } else {
            $this->stock_disponible = 0;
        }
    }

    public function addItem()
    {
        $this->validate([
            'almacen_origen_id' => 'required|exists:almacenes,id',
            'almacen_destino_id' => 'required|exists:almacenes,id|different:almacen_origen_id',
            'producto_id' => 'required|exists:productos,id',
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
            'nombre' => $producto->nombre,
            'cantidad' => $this->cantidad,
            'precio' => $precioUnitario,
            'subtotal' => $this->cantidad * $precioUnitario,
        ];

        $this->total = array_sum(array_column($this->items, 'subtotal'));
        $this->reset(['producto_id', 'cantidad', 'stock_disponible']);
    }

    public function removeItem($index)
    {
        unset($this->items[$index]);
        $this->items = array_values($this->items);
        $this->total = array_sum(array_column($this->items, 'subtotal'));
    }

    public function save()
    {
        $this->validate([
            'serie' => 'required|string',
            'correlativo' => 'required|integer',
            'fecha' => 'required|date',
            'almacen_origen_id' => 'required|exists:almacenes,id',
            'almacen_destino_id' => 'required|exists:almacenes,id|different:almacen_origen_id',
            'items' => 'required|array|min:1',
        ]);

        try {
            DB::beginTransaction();

            $fechaCompleta = Carbon::parse($this->fecha)->setTimeFrom(now());

            $transferencia = Transferencias::create([
                'tipo' => 1,
                'serie' => $this->serie,
                'correlativo' => $this->correlativo,
                'fecha' => $fechaCompleta,
                'total' => $this->total,
                'observacion' => $this->observacion,
                'almacen_origen_id' => $this->almacen_origen_id,
                'almacen_destino_id' => $this->almacen_destino_id,
            ]);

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
                $lastOrigen = Inventarios::where('producto_id', $item['producto_id'])
                    ->where('almacen_id', $this->almacen_origen_id)
                    ->orderBy('id', 'desc')
                    ->first();

                $balanceOrig = $lastOrigen ? (float)$lastOrigen->cantidad_balance : 0;
                $totalBalOrig = $lastOrigen ? (float)$lastOrigen->total_balance : 0;
                $costoOrig = $lastOrigen && $lastOrigen->costo_balance > 0 ? (float)$lastOrigen->costo_balance : (float)$item['precio'];

                if ($balanceOrig < (float)$item['cantidad']) {
                    throw new \Exception("Stock insuficiente en origen para '{$item['nombre']}'.");
                }

                $totalSalidaOrig = round($costoOrig * (float)$item['cantidad'], 2);
                $nuevaCantOrig = $balanceOrig - (float)$item['cantidad'];
                $nuevoTotalOrig = max(0, $totalBalOrig - $totalSalidaOrig);
                $nuevoCostoOrig = $nuevaCantOrig > 0 ? round($nuevoTotalOrig / $nuevaCantOrig, 4) : $costoOrig;

                Inventarios::create([
                    'detalle' => "Transferencia Salida a Sede Destino - {$this->serie}-{$this->correlativo}",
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
                ]);

                // 2. Incrementar en Almacén Destino (CPP)
                $lastDest = Inventarios::where('producto_id', $item['producto_id'])
                    ->where('almacen_id', $this->almacen_destino_id)
                    ->orderBy('id', 'desc')
                    ->first();

                $balanceDest = $lastDest ? (float)$lastDest->cantidad_balance : 0;
                $totalBalDest = $lastDest ? (float)$lastDest->total_balance : 0;

                $nuevaCantDest = $balanceDest + (float)$item['cantidad'];
                $nuevoTotalDest = $totalBalDest + $totalSalidaOrig;
                $nuevoCostoDest = $nuevaCantDest > 0 ? round($nuevoTotalDest / $nuevaCantDest, 4) : $costoOrig;

                Inventarios::create([
                    'detalle' => "Transferencia Entrada desde Sede Origen - {$this->serie}-{$this->correlativo}",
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
                ]);
            }

            // Registro de Auditoría
            RegistroAuditoria::registrar(
                'creacion',
                'transferencias',
                $transferencia->id,
                null,
                [
                    'serie' => $this->serie,
                    'correlativo' => $this->correlativo,
                    'origen_id' => $this->almacen_origen_id,
                    'destino_id' => $this->almacen_destino_id,
                    'total' => $this->total,
                    'items_count' => count($this->items),
                ],
                $this->almacen_origen_id
            );

            DB::commit();

            session()->flash('swal', [
                'icon' => 'success',
                'title' => 'Transferencia Registrada',
                'text' => "La transferencia {$this->serie}-{$this->correlativo} se procesó correctamente entre ambas sedes.",
            ]);

            return redirect()->route('admin.transferencias.index');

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
            'almacenes' => Almacenes::all(),
            'productos' => Productos::all(),
        ]);
    }
}
