<?php

namespace App\Livewire\Admin\Compras;

use App\Models\Almacenes;
use App\Models\Compras;
use App\Models\DetallesProducto;
use App\Models\Inventarios;
use App\Models\Productos;
use App\Models\Proveedores;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use WireUi\Traits\WireUiActions;

class CreateCompra extends Component
{
    use WireUiActions;

    // Propiedades de cabecera
    public $tipo_comprobante = 1; // 1: Factura, 2: Boleta, etc.
    public $serie;
    public $correlativo;
    public $fecha;
    public $proveedor_id;
    public $almacen_id;
    public $observacion;

    // Propiedades de detalle
    public $producto_id;
    public $cantidad = 1;
    public $precio;

    // Lista de items
    public $items = [];
    public $total = 0;

    // Inicializar fecha
    public function mount()
    {
        $this->fecha = now()->format('Y-m-d');
    }

    // Cargar precio al elegir producto
    public function updatedProductoId($value)
    {
        if ($value) {
            $producto = Productos::find($value);
            $this->precio = $producto->precio;
        }
    }

    // Agregar producto a la lista
    public function addItem()
    {
        $this->validate([
            'producto_id' => 'required|exists:productos,id',
            'cantidad' => 'required|integer|min:1',
            'precio' => 'required|numeric|min:0',
        ]);

        $producto = Productos::find($this->producto_id);

        $this->items[] = [
            'producto_id' => $this->producto_id,
            'nombre' => $producto->nombre,
            'cantidad' => $this->cantidad,
            'precio' => $this->precio,
            'subtotal' => $this->cantidad * $this->precio,
        ];

        $this->calculateTotal();
        $this->reset(['producto_id', 'cantidad', 'precio']);
    }

    // Quitar producto de la lista
    public function removeItem($index)
    {
        unset($this->items[$index]);
        $this->items = array_values($this->items);
        $this->calculateTotal();
    }

    // Calcular total
    public function calculateTotal()
    {
        $this->total = array_sum(array_column($this->items, 'subtotal'));
    }

    // Guardar compra
    public function save()
    {
        $this->validate([
            'tipo_comprobante' => 'required',
            'serie' => 'required|string',
            'correlativo' => 'required|integer',
            'fecha' => 'required|date',
            'proveedor_id' => 'required|exists:proveedores,id',
            'almacen_id' => 'required|exists:almacenes,id',
            'items' => 'required|array|min:1',
        ]);

        try {
            DB::beginTransaction();

            $fechaCompleta = Carbon::parse($this->fecha)->setTimeFrom(now());

            $compra = Compras::create([
                'tipo_comprobante' => $this->tipo_comprobante,
                'serie' => $this->serie,
                'correlativo' => $this->correlativo,
                'fecha' => $fechaCompleta,
                'proveedor_id' => $this->proveedor_id,
                'almacen_id' => $this->almacen_id,
                'total' => $this->total,
                'observacion' => $this->observacion,
                'orden_compra_id' => 1, // Valor temporal hasta modulo OC
            ]);

            foreach ($this->items as $item) {
                // Guardar detalles
                DetallesProducto::create([
                    'producto_id' => $item['producto_id'],
                    'detalles_type' => Compras::class,
                    'detalles_id' => $compra->id,
                    'cantidad' => $item['cantidad'],
                    'precio' => $item['precio'],
                    'subtotal' => $item['subtotal'],
                ]);

                // Actualizar stock en Kardex
                $lastInventory = Inventarios::where('producto_id', $item['producto_id'])
                    ->where('almacen_id', $this->almacen_id)
                    ->orderBy('id', 'desc')
                    ->first();

                $balanceAnterior = $lastInventory ? (float)$lastInventory->cantidad_balance : 0;
                $totalBalanceAnterior = $lastInventory ? (float)$lastInventory->total_balance : 0;

                $nuevaCantidadBalance = $balanceAnterior + (float)$item['cantidad'];
                $nuevoTotalBalance = $totalBalanceAnterior + (float)$item['subtotal'];
                $costoPromedioPonderado = $nuevaCantidadBalance > 0 
                    ? round($nuevoTotalBalance / $nuevaCantidadBalance, 4) 
                    : (float)$item['precio'];

                Inventarios::create([
                    'detalle' => "Compra - {$this->serie}-{$this->correlativo}",
                    'cantidad_entrada' => $item['cantidad'],
                    'costo_entrada' => $item['precio'],
                    'total_entrada' => $item['subtotal'],
                    'cantidad_balance' => $nuevaCantidadBalance,
                    'costo_balance' => $costoPromedioPonderado,
                    'total_balance' => round($nuevoTotalBalance, 2),
                    'producto_id' => $item['producto_id'],
                    'almacen_id' => $this->almacen_id,
                    'inventariable_id' => $compra->id,
                    'inventariable_type' => Compras::class,
                ]);
            }

            DB::commit();

            $this->dispatch('swal', [
                'icon' => 'success',
                'title' => 'Compra registrada',
                'text' => 'El stock ha sido actualizado correctamente.',
            ]);

            return redirect()->route('admin.compras.index');

        } catch (\Exception $e) {
            DB::rollBack();
            $this->notification()->error('Error', $e->getMessage());
        }
    }

    // Renderizar vista
    public function render()
    {
        return view('livewire.admin.compras.create-compra', [
            'proveedores' => Proveedores::all(),
            'almacenes' => Almacenes::all(),
            'productos' => Productos::all(),
        ]);
    }
}
