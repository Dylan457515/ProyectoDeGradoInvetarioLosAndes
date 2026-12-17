<?php

namespace App\Livewire\Admin\Compras;

use App\Models\Almacenes;
use App\Models\Compras;
use App\Models\DetallesProducto;
use App\Models\Inventarios;
use App\Models\Productos;
use App\Models\Proveedores;
use Carbon\Carbon;
use App\Services\Kardex;
use App\Services\Comprobantes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use WireUi\Traits\WireUiActions;

class CreateCompra extends Component
{
    use WireUiActions;

    // Propiedades de cabecera
    public $tipo_comprobante = 1; // 1: Factura, 2: Boleta, etc.
    #[Locked]
    public string $solicitud;
    public $referencia_proveedor;
    public $fecha;
    public $proveedor_id;
    public $almacen_id;
    public $observacion;

    // Propiedades de detalle
    public $producto_id;
    public $cantidad = 1;
    public $precio;

    // Lista de items
    #[Locked]
    public $items = [];
    #[Locked]
    public $total = 0;

    // Inicializar fecha
    public function mount()
    {
        $this->fecha = now()->format('Y-m-d');
        $this->solicitud = (string) Str::uuid();
        $this->almacen_id = auth()->user()->limiteAlmacen() ?? session('sucursal_activa_id');
    }

    // Agregar producto a la lista
    public function addItem()
    {
        $this->validate([
            'producto_id' => 'required|exists:productos,id,archivado_en,NULL',
            'cantidad' => 'required|integer|min:1|max:1000000',
            'precio' => 'required|numeric|min:0|max:99999999.99|decimal:0,2',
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
        \Illuminate\Support\Facades\Gate::authorize('registrar-compras');
        $this->validate([
            'tipo_comprobante' => 'required|in:1,2',
            'referencia_proveedor' => 'nullable|string|max:64',
            'fecha' => 'required|date|before_or_equal:today',
            'observacion' => 'nullable|string|max:255',
            'proveedor_id' => 'required|exists:proveedores,id,archivado_en,NULL',
            'almacen_id' => 'required|exists:almacenes,id,archivado_en,NULL',
            'items' => 'required|array|min:1',
        ]);

        abort_unless(auth()->user()->puedeOperarAlmacen((int) $this->almacen_id), 403);
        try {
            DB::beginTransaction();
            Comprobantes::bloquearNumeracion('compras');
            Proveedores::bloquearActivos([$this->proveedor_id], 'proveedor_id');
            Almacenes::bloquearActivos([$this->almacen_id], 'almacen_id');
            if (Compras::where('solicitud_uuid', $this->solicitud)->exists()) {
                DB::commit();

                return redirect()->route('admin.compras.index');
            }

            $kardex = app(Kardex::class);
            Productos::bloquearActivos(array_column($this->items, 'producto_id'), 'items');

            $fechaCompleta = Carbon::parse($this->fecha)->setTimeFrom(now());

            $compra = Comprobantes::crearCompra([
                'tipo_comprobante' => $this->tipo_comprobante,
                'solicitud_uuid' => $this->solicitud,
                'referencia_proveedor' => $this->referencia_proveedor,
                'fecha' => $fechaCompleta,
                'proveedor_id' => $this->proveedor_id,
                'almacen_id' => $this->almacen_id,
                'total' => $this->total,
                'observacion' => $this->observacion,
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
                $lastInventory = $kardex->ultimo($item['producto_id'], $this->almacen_id, true);

                $balanceAnterior = $lastInventory ? (float)$lastInventory->cantidad_balance : 0;
                $totalBalanceAnterior = $lastInventory ? (float)$lastInventory->total_balance : 0;

                $nuevaCantidadBalance = $balanceAnterior + (float)$item['cantidad'];
                $nuevoTotalBalance = $totalBalanceAnterior + (float)$item['subtotal'];
                $costoPromedioPonderado = $nuevaCantidadBalance > 0 
                    ? round($nuevoTotalBalance / $nuevaCantidadBalance, 4) 
                    : (float)$item['precio'];

                Inventarios::create([
                    'detalle' => "Compra - {$compra->serie}-{$compra->correlativo}",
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

        } catch (ValidationException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Throwable $e) {
            DB::rollBack();
            if (! $e instanceof \DomainException) {
                report($e);
            }
            $this->notification()->error('Error', $e instanceof \DomainException ? $e->getMessage() : 'No se pudo registrar la operación. Revise los datos e intente de nuevo.');
        }
    }

    // Renderizar vista
    public function render()
    {
        return view('livewire.admin.compras.create-compra', [
            'serieCompra' => Comprobantes::serieCompra(),
            'proveedores' => Proveedores::activos()->get(),
            'almacenes' => Almacenes::activos()->when(auth()->user()->limiteAlmacen(), fn ($query, $id) => $query->whereKey($id))->get(),
            'productos' => Productos::activos()->get(),
        ]);
    }
}
