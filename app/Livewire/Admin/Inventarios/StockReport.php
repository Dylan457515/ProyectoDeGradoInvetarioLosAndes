<?php

namespace App\Livewire\Admin\Inventarios;

use App\Models\Almacenes;
use App\Models\Inventarios;
use App\Models\Productos;
use Livewire\Component;

class StockReport extends Component
{
    public $almacen_id;
    public $search = '';

    public function render()
    {
        // Obtener el último registro de inventario para cada producto en cada almacén
        $query = Productos::with(['Categorias']);

        if ($this->search) {
            $query->where('nombre', 'like', '%' . $this->search . '%')
                  ->orWhere('sku', 'like', '%' . $this->search . '%');
        }

        $productos = $query->get();
        $almacenes = Almacenes::all();

        $reporte = [];

        foreach ($productos as $producto) {
            $stockPorAlmacen = [];
            $totalGeneral = 0;

            foreach ($almacenes as $almacen) {
                // Buscar el balance más reciente
                $ultimoMovimiento = Inventarios::where('producto_id', $producto->id)
                    ->where('almacen_id', $almacen->id)
                    ->orderBy('id', 'desc')
                    ->first();
                
                $cantidad = $ultimoMovimiento ? $ultimoMovimiento->cantidad_balance : 0;
                $stockPorAlmacen[$almacen->id] = $cantidad;
                $totalGeneral += $cantidad;
            }

            $reporte[] = [
                'id' => $producto->id,
                'nombre' => $producto->nombre,
                'sku' => $producto->sku,
                'categoria' => $producto->Categorias->nombre ?? 'Sin categoría',
                'existencias' => $stockPorAlmacen,
                'total' => $totalGeneral
            ];
        }

        return view('livewire.admin.inventarios.stock-report', [
            'almacenes' => $almacenes,
            'reporte' => $reporte
        ]);
    }
}
