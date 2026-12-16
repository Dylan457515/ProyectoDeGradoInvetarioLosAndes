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
        // Obtener el último registro de inventario para cada producto en cada almacén
        $query = Productos::with(['Categorias']);

        if (filled($this->search)) {
            $query->where('nombre', 'like', '%' . $this->search . '%')
                  ->orWhere('sku', 'like', '%' . $this->search . '%');
        }

        $productos = $query->get();
        $almacenId = auth()->user()->almacen_id ?? session('sucursal_activa_id');
        $almacenes = Almacenes::when($almacenId, fn ($query) => $query->whereKey($almacenId))->get();
        $saldos = app(Kardex::class)->existencias($almacenId)->get()->groupBy('producto_id');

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
            'reporte' => $reporte
        ]);
    }
}
