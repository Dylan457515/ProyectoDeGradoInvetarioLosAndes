<?php

namespace App\Livewire\Admin\Inventarios;

use App\Models\Almacenes;
use App\Models\Productos;
use App\Services\Kardex;
use Livewire\Component;
use Livewire\Attributes\On;

class StockReport extends Component
{
    public $search = '';

    #[On('control-stock-cambio')]
    public function actualizarStock(): void {}

    public function render()
    {
        $almacenId = auth()->user()->limiteAlmacen() ?? session('sucursal_activa_id');
        $almacenes = Almacenes::activos()->when($almacenId, fn ($query) => $query->whereKey($almacenId))->orderBy('nombre')->get();
        $saldos = app(Kardex::class)->existencias($almacenId)
            ->when(filled($this->search), fn ($query) => $query->where(fn ($query) => $query
                ->where('productos.nombre', 'like', "%{$this->search}%")
                ->orWhere('productos.sku', 'like', "%{$this->search}%")))
            ->get()->groupBy('producto_id');

        $productos = Productos::with('Categorias')->whereKey($saldos->keys()->all())->orderBy('nombre')->get();

        $reporte = [];

        foreach ($productos as $producto) {
            $stockPorAlmacen = $saldos->get($producto->id, collect())->pluck('cantidad', 'almacen_id');

            $reporte[] = [
                'id' => $producto->id,
                'nombre' => $producto->nombre,
                'sku' => $producto->sku,
                'categoria' => $producto->Categorias->nombre ?? 'Sin categoría',
                'existencias' => $stockPorAlmacen,
                'total' => $stockPorAlmacen->sum(),
                'minimo' => $producto->stock_minimo,
            ];
        }

        return view('livewire.admin.inventarios.stock-report', [
            'almacenes' => $almacenes,
            'cantidadSaldos' => $saldos->sum(fn ($filas) => $filas->count()),
            'reporte' => $reporte
        ]);
    }
}
