<?php

namespace App\Livewire\Admin\Datatables;

use Rappasoft\LaravelLivewireTables\DataTableComponent;
use Rappasoft\LaravelLivewireTables\Views\Column;
use App\Models\Categorias;

class CategoriaTable extends DataTableComponent
{
    protected $model = Categorias::class;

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

            Column::make("Descripcion", "descripcion")
                ->sortable(),

            Column::make("Estado", "archivado_en")
                ->format(fn ($fecha) => $fecha ? 'Archivado' : 'Activo'),
            Column::make("Acciones")
                ->hideIf(auth()->user()->cannot('gestionar-catalogos'))
                ->label(function($row){
                    return view('admin.categorias.actions', ['categoria' => $row]);
                })

            // Column::make("Created at", "created_at")
            //     ->sortable(),
            // Column::make("Updated at", "updated_at")
            //     ->sortable(),
        ];
    }
}
