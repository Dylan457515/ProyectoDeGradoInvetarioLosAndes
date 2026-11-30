<?php

namespace App\Livewire\Admin\Ventas;

use App\Models\Almacenes;
use App\Models\Ventas;
use App\Models\DetallesProducto;
use App\Models\Inventarios;
use App\Models\Productos;
use App\Models\Clientes;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use WireUi\Traits\WireUiActions;

class CreateVenta extends Component
{
    use WireUiActions;

    // Propiedades de cabecera
    public $tipo_comprobante = 1;
    public $serie;
    public $correlativo;
    public $fecha;
    public $cliente_id;
    public $almacen_id;
    public $observacion;

    // Propiedades de detalle
    public $producto_id;
    public $cantidad = 1;
    public $precio;
    public $stock_disponible = 0;

    // Lista de items
    public $items = [];
    public $total = 0;

    public function mount()
    {
        $this->fecha = now()->format('Y-m-d');
    }

    public function updatedAlmacenId()
    {
        $this->checkStock();
    }

    public function updatedProductoId($value)
    {
        if ($value) {
            $producto = Productos::find($value);
            $this->precio = $producto->precio;
            $this->checkStock();
        }
    }

    public function checkStock()
    {
        if ($this->producto_id && $this->almacen_id) {
            $lastInventory = Inventarios::where('producto_id', $this->producto_id)
                ->where('almacen_id', $this->almacen_id)
                ->orderBy('id', 'desc')
                ->first();
            
            $this->stock_disponible = $lastInventory ? $lastInventory->cantidad_balance : 0;
        } else {
            $this->stock_disponible = 0;
        }
    }

    public function addItem()
    {
        $this->validate([
            'almacen_id' => 'required',
            'producto_id' => 'required|exists:productos,id',
            'cantidad' => 'required|integer|min:1',
            'precio' => 'required|numeric|min:0',
        ]);

        $this->checkStock();

        if ($this->cantidad > $this->stock_disponible) {
            $this->notification()->error('Stock Insuficiente', 'No hay suficientes unidades en el almacén seleccionado.');
            return;
        }

        $producto = Productos::find($this->producto_id);

        $this->items[] = [
            'producto_id' => $this->producto_id,
            'nombre' => $producto->nombre,
            'cantidad' => $this->cantidad,
            'precio' => $this->precio,
            'subtotal' => $this->cantidad * $this->precio,
        ];

        $this->calculateTotal();
        $this->reset(['producto_id', 'cantidad', 'precio', 'stock_disponible']);
    }

    public function removeItem($index)
    {
        unset($this->items[$index]);
        $this->items = array_values($this->items);
        $this->calculateTotal();
    }

    public function calculateTotal()
    {
        $this->total = array_sum(array_column($this->items, 'subtotal'));
    }

    public function save()
    {
        $this->validate([
            'tipo_comprobante' => 'required',
            'serie' => 'required|string',
            'correlativo' => 'required|integer',
            'fecha' => 'required|date',
            'cliente_id' => 'required|exists:clientes,id',
            'almacen_id' => 'required|exists:almacenes,id',
            'items' => 'required|array|min:1',
        ]);

        try {
            DB::beginTransaction();

            $fechaCompleta = \Carbon\Carbon::parse($this->fecha)->setTimeFrom(now());

            $ventaId = DB::table('ventas')->insertGetId([
                'tipo_comprobante' => $this->tipo_comprobante,
                'serie' => $this->serie,
                'correlativo' => $this->correlativo,
                'fecha' => $fechaCompleta,
                'cliente_id' => $this->cliente_id,
                'almacen_id' => $this->almacen_id,
                'total' => $this->total,
                'observacion' => $this->observacion,
                'cotizaciones_id' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach ($this->items as $item) {
                // Guardar detalle
                DetallesProducto::create([
                    'producto_id' => $item['producto_id'],
                    'detalles_type' => Ventas::class,
                    'detalles_id' => $ventaId,
                    'cantidad' => $item['cantidad'],
                    'precio' => $item['precio'],
                    'subtotal' => $item['subtotal'],
                ]);

                // Actualizar Kardex con CPP
                $lastInventory = Inventarios::where('producto_id', $item['producto_id'])
                    ->where('almacen_id', $this->almacen_id)
                    ->orderBy('id', 'desc')
                    ->first();

                $balanceAnterior = $lastInventory ? (float)$lastInventory->cantidad_balance : 0;
                $totalBalanceAnterior = $lastInventory ? (float)$lastInventory->total_balance : 0;
                $costoUnitarioInventario = $lastInventory && $lastInventory->costo_balance > 0 
                    ? (float)$lastInventory->costo_balance 
                    : (float)$item['precio'];

                if ($balanceAnterior < (float)$item['cantidad']) {
                    throw new \Exception("Stock insuficiente para el producto '{$item['nombre']}'. Disponible: {$balanceAnterior}");
                }

                $totalSalidaContable = round($costoUnitarioInventario * (float)$item['cantidad'], 2);
                $nuevaCantidadBalance = $balanceAnterior - (float)$item['cantidad'];
                $nuevoTotalBalance = max(0, $totalBalanceAnterior - $totalSalidaContable);
                $nuevoCostoBalance = $nuevaCantidadBalance > 0 
                    ? round($nuevoTotalBalance / $nuevaCantidadBalance, 4) 
                    : $costoUnitarioInventario;

                Inventarios::create([
                    'detalle' => "Venta - {$this->serie}-{$this->correlativo}",
                    'cantidad_salida' => $item['cantidad'],
                    'costo_salida' => $costoUnitarioInventario,
                    'total_salida' => $totalSalidaContable,
                    'cantidad_balance' => $nuevaCantidadBalance,
                    'costo_balance' => $nuevoCostoBalance,
                    'total_balance' => round($nuevoTotalBalance, 2),
                    'producto_id' => $item['producto_id'],
                    'almacen_id' => $this->almacen_id,
                    'inventariable_id' => $ventaId,
                    'inventariable_type' => Ventas::class,
                ]);
            }

            DB::commit();

            session()->flash('swal', [
                'icon' => 'success',
                'title' => 'Venta registrada!',
                'text' => 'El stock ha sido descontado correctamente.',
            ]);

            return redirect()->route('admin.ventas.index');

        } catch (\Exception $e) {
            DB::rollBack();
            $this->notification()->error('Error', $e->getMessage());
        }
    }

    public function render()
    {
        return view('livewire.admin.ventas.create-venta', [
            'clientes' => Clientes::all(),
            'almacenes' => Almacenes::all(),
            'productos' => Productos::all(),
        ]);
    }
}
