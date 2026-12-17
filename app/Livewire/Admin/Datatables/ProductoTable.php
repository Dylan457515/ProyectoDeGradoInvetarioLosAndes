<?php

namespace App\Livewire\Admin\Datatables;

use Rappasoft\LaravelLivewireTables\DataTableComponent;
use Rappasoft\LaravelLivewireTables\Views\Column;
use App\Models\Productos;

class ProductoTable extends DataTableComponent
{
    protected $model = Productos::class;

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
            Column::make("Nombre", "nombre")
                ->searchable()
                ->sortable(),
            Column::make("SKU", "sku")
                ->searchable()
                ->sortable(),
            Column::make("Código de Barras", "codigo_barras")
                ->searchable()
                ->sortable(),
            Column::make("Precio", "precio")
                ->sortable()
                ->format(fn($value) => 'Bs. ' . number_format($value, 2)),
            Column::make("Categoría", "Categorias.nombre")
                ->searchable()
                ->sortable(),
            Column::make("Estado", "archivado_en")
                ->format(fn ($fecha) => $fecha ? 'Archivado' : 'Activo'),
            Column::make("Acciones")
                ->hideIf(auth()->user()->cannot('gestionar-catalogos'))
                ->label(function($row){
                    return view('admin.productos.actions', ['producto' => $row]);
                })
        ];
    }
}
