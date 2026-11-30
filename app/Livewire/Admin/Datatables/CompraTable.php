<?php

namespace App\Livewire\Admin\Datatables;

use Rappasoft\LaravelLivewireTables\DataTableComponent;
use Rappasoft\LaravelLivewireTables\Views\Column;
use App\Models\Compras;

class CompraTable extends DataTableComponent
{
    protected $model = Compras::class;

    public function builder(): \Illuminate\Database\Eloquent\Builder
    {
        return Compras::query()->when(auth()->user()->almacen_id ?? session('sucursal_activa_id'),
            fn ($query, $id) => $query->where('compras.almacen_id', $id));
    }

    public function configure(): void
    {
        $this->setPrimaryKey('id');
        $this->setDefaultSort('id', 'desc');
        $this->setTableWrapperAttributes([
            'class' => 'overflow-x-auto w-full shadow-sm border border-gray-200 sm:rounded-lg',
        ]);
    }

    public function columns(): array
    {
        return [
            Column::make("Id", "id")
                ->sortable(),
            Column::make("Fecha", "fecha")
                ->sortable()
                ->format(fn($value) => \Carbon\Carbon::parse($value)->format('d/m/Y H:i:s')),
            Column::make("Comprobante", "tipo_comprobante")
                ->format(fn($value) => $value == 1 ? 'Factura' : 'Boleta'),
            Column::make("Serie", "serie")
                ->searchable(),
            Column::make("Correlativo", "correlativo")
                ->searchable(),
            Column::make("Proveedor", "Proveedores.nombre")
                ->searchable(),
            Column::make("Almacén", "Almacenes.nombre")
                ->searchable(),
            Column::make("Total", "total")
                ->sortable()
                ->format(fn($value) => 'Bs. ' . number_format($value, 2)),
            Column::make("Acciones")
                ->label(function($row){
                    return view('admin.compras.actions', ['compra' => $row]);
                })
        ];
    }
}
