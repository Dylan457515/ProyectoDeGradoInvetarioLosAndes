<?php

namespace App\Livewire\Admin\Datatables;

use Rappasoft\LaravelLivewireTables\DataTableComponent;
use Rappasoft\LaravelLivewireTables\Views\Column;
use App\Models\Identidades;

class IdentidadTable extends DataTableComponent
{
    protected $model = Identidades::class;

    public function configure(): void
    {
        $this->setPrimaryKey('id');
        $this->setDefaultSort('id', 'desc');
    }

    public function columns(): array
    {
        return [
            Column::make("Id", "id")
                ->sortable(),
            Column::make("Nombre", "nombre")
                ->searchable()
                ->sortable(),
            Column::make("Acciones")
                ->label(function($row){
                    return view('admin.identidades.actions', ['identidade' => $row]);
                })
        ];
    }
}
