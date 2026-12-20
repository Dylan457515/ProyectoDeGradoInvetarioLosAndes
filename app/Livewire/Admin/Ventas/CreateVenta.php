<?php

namespace App\Livewire\Admin\Ventas;

use App\Models\Almacenes;
use App\Models\Ventas;
use App\Models\DetallesProducto;
use App\Models\Inventarios;
use App\Models\Productos;
use App\Models\Clientes;
use App\Models\ConfiguracionesSistema;
use App\Services\Kardex;
use App\Services\EspacioAlmacen;
use App\Services\Comprobantes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use WireUi\Traits\WireUiActions;

class CreateVenta extends Component
{
    use WireUiActions;

    // Propiedades de cabecera
    public $tipo_comprobante = 1;
    #[Locked]
    public ?string $solicitud = null;
    public $fecha;
    public $cliente_id;
    public $almacen_id;
    public $observacion;

    // Propiedades de detalle
    public $producto_id;
    public $lote_id;
    public $cantidad = 1;
    public $precio;
    #[Locked]
    public $stock_disponible = 0;

    // Lista de items
    #[Locked]
    public $items = [];
    #[Locked]
    public $total = 0;

    public function mount()
    {
        $this->fecha = now()->format('Y-m-d');
        $this->solicitud = (string) Str::uuid();
        $this->almacen_id = auth()->user()->limiteAlmacen() ?? session('sucursal_activa_id');
    }

    public function updatedAlmacenId()
    {
        $this->lote_id = null;
        $this->checkStock();
    }

    public function updatedProductoId()
    {
        $this->precio = $this->producto_id ? Productos::activos()->whereKey($this->producto_id)->value('precio') : null;
        $this->lote_id = null;
        $this->checkStock();
    }

    public function checkStock()
    {
        if ($this->producto_id && $this->almacen_id && auth()->user()->puedeOperarAlmacen((int) $this->almacen_id)) {
            $lastInventory = Inventarios::where('producto_id', $this->producto_id)
                ->where('almacen_id', $this->almacen_id)
                ->orderBy('id', 'desc')
                ->first();
            
            $reservado = collect($this->items)->where('producto_id', $this->producto_id)->sum('cantidad');
            $disponible = app(EspacioAlmacen::class)->disponibleParaSalida(
                (int) $this->almacen_id, (int) $this->producto_id, (int) ($lastInventory?->cantidad_balance ?? 0)
            );
            $this->stock_disponible = max(0, $disponible - $reservado);
        } else {
            $this->stock_disponible = 0;
        }
    }

    public function addItem()
    {
        Gate::authorize('registrar-ventas');
        $this->validate([
            'almacen_id' => 'required',
            'lote_id' => 'nullable|integer|min:1',
            'producto_id' => 'required|integer|exists:productos,id,archivado_en,NULL',
            'cantidad' => 'required|integer|min:1|max:1000000',
        ]);

        $producto = Productos::findOrFail($this->producto_id);
        if (Gate::denies('modificar-precio-venta')) {
            $this->precio = $producto->precio;
        }
        $this->validate(['precio' => 'required|numeric|min:0|max:99999999.99|decimal:0,2']);

        $this->checkStock();

        if ($this->cantidad > $this->stock_disponible) {
            $this->notification()->error('Stock Insuficiente', 'No hay suficientes unidades en el almacén seleccionado.');
            return;
        }

        $this->items[] = [
            'producto_id' => $this->producto_id,
            'lote_id' => $this->lote_id ? (int) $this->lote_id : null,
            'nombre' => $producto->nombre,
            'cantidad' => $this->cantidad,
            'precio' => $this->precio,
            'subtotal' => $this->cantidad * $this->precio,
        ];

        $this->calculateTotal();
        $this->reset(['producto_id', 'lote_id', 'cantidad', 'precio', 'stock_disponible']);
    }

    public function removeItem($index)
    {
        unset($this->items[$index]);
        $this->items = array_values($this->items);
        $this->calculateTotal();
        $this->checkStock();
    }

    private function calculateTotal()
    {
        $this->total = array_sum(array_column($this->items, 'subtotal'));
    }

    public function save()
    {
        Gate::authorize('registrar-ventas');
        $this->validate([
            'tipo_comprobante' => 'required|in:1,2',
            'solicitud' => 'required|uuid',
            'fecha' => 'required|date|before_or_equal:today',
            'observacion' => 'nullable|string|max:255',
            'cliente_id' => 'required|exists:clientes,id,archivado_en,NULL',
            'almacen_id' => 'required|exists:almacenes,id,archivado_en,NULL',
            'items' => 'required|array|min:1',
        ], ['solicitud.required' => 'Vuelve a abrir el formulario de venta para actualizar el comprobante.']);

        abort_unless(auth()->user()->puedeOperarAlmacen((int) $this->almacen_id), 403);
        try {
            DB::beginTransaction();
            Almacenes::bloquearActivos([$this->almacen_id], 'almacen_id');
            Clientes::bloquearActivos([$this->cliente_id], 'cliente_id');
            if (DB::table('ventas')->where('solicitud_uuid', $this->solicitud)->exists()) {
                DB::commit();

                return redirect()->route('admin.ventas.index');
            }
            $serie = ConfiguracionesSistema::obtener('ventas.serie_predeterminada', 'V001');
            $ultimo = DB::table('ventas')->where('almacen_id', $this->almacen_id)
                ->where('tipo_comprobante', $this->tipo_comprobante)->where('serie', $serie)
                ->max('correlativo');
            $correlativo = (int) $ultimo + 1;
            if ($correlativo > 2147483647) {
                throw ValidationException::withMessages(['correlativo' => 'La serie alcanzó su límite. Configura una serie nueva en Ajustes.']);
            }
            $kardex = app(Kardex::class);
            if (Gate::allows('modificar-precio-venta')) {
                Productos::bloquearActivos(array_column($this->items, 'producto_id'), 'items');
            } else {
                $precios = Productos::activos()->whereKey(array_column($this->items, 'producto_id'))
                    ->orderBy('id')->lockForUpdate()->pluck('precio', 'id');
                foreach ($this->items as $item) {
                    $vigente = $precios->get($item['producto_id']);
                    if ($vigente === null || (float) $vigente !== (float) $item['precio']) {
                        throw ValidationException::withMessages([
                            'items' => "Revisa el precio vigente de {$item['nombre']}. Quita el producto y vuelve a agregarlo antes de guardar.",
                        ]);
                    }
                }
            }

            $fechaCompleta = \Carbon\Carbon::parse($this->fecha)->setTimeFrom(now());

            $ventaId = Comprobantes::crear(fn () => DB::table('ventas')->insertGetId([
                'tipo_comprobante' => $this->tipo_comprobante,
                'serie' => $serie,
                'correlativo' => $correlativo,
                'solicitud_uuid' => $this->solicitud,
                'fecha' => $fechaCompleta,
                'cliente_id' => $this->cliente_id,
                'almacen_id' => $this->almacen_id,
                'total' => $this->total,
                'observacion' => $this->observacion,
                'created_at' => now(),
                'updated_at' => now(),
            ]), 'No se pudo asignar el número de la venta. Vuelve a intentar.');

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
                $lastInventory = $kardex->ultimo($item['producto_id'], $this->almacen_id, true);

                $balanceAnterior = $lastInventory ? (float)$lastInventory->cantidad_balance : 0;
                $totalBalanceAnterior = $lastInventory ? (float)$lastInventory->total_balance : 0;
                $costoUnitarioInventario = (float) ($lastInventory?->costo_balance ?? 0);

                if ($balanceAnterior < (float)$item['cantidad']) {
                    throw new \DomainException("Stock insuficiente para el producto '{$item['nombre']}'. Disponible: {$balanceAnterior}");
                }

                $totalSalidaContable = $balanceAnterior === (float) $item['cantidad']
                    ? $totalBalanceAnterior : min($totalBalanceAnterior, round($costoUnitarioInventario * (float) $item['cantidad'], 2));
                $nuevaCantidadBalance = $balanceAnterior - (float)$item['cantidad'];
                $nuevoTotalBalance = max(0, $totalBalanceAnterior - $totalSalidaContable);
                $nuevoCostoBalance = $nuevaCantidadBalance > 0 
                    ? round($nuevoTotalBalance / $nuevaCantidadBalance, 4) 
                    : $costoUnitarioInventario;

                $kardex->guardar([
                    'detalle' => "Venta - {$serie}-{$correlativo}",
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
                ], $item['lote_id'] ?? null);
            }

            DB::commit();

            session()->flash('swal', [
                'icon' => 'success',
                'title' => 'Venta registrada!',
                'text' => 'El stock ha sido descontado correctamente.',
            ]);

            return redirect()->route('admin.ventas.index');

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

    public function render()
    {
        return view('livewire.admin.ventas.create-venta', [
            'clientes' => Clientes::activos()->get(),
            'almacenes' => Almacenes::activos()->when(auth()->user()->limiteAlmacen(), fn ($query, $id) => $query->whereKey($id))->get(),
            'lotesManuales' => $this->almacen_id && $this->producto_id && auth()->user()->puedeOperarAlmacen((int) $this->almacen_id)
                ? app(EspacioAlmacen::class)->opcionesManuales((int) $this->almacen_id, (int) $this->producto_id) : null,
            'productos' => Productos::activos()->get(),
            'serieVenta' => ConfiguracionesSistema::obtener('ventas.serie_predeterminada', 'V001'),
            'puedeModificarPrecio' => Gate::allows('modificar-precio-venta'),
        ]);
    }
}
