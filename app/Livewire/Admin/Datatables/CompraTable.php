<?php

namespace App\Livewire\Admin\Datatables;

use Rappasoft\LaravelLivewireTables\DataTableComponent;
use Rappasoft\LaravelLivewireTables\Views\Column;
use App\Models\Compras;
use App\Services\FiltrosReporte;
use Livewire\Attributes\Locked;

class CompraTable extends DataTableComponent
{
    protected $model = Compras::class;

    #[Locked]
    public array $filtros = [];

    public function builder(): \Illuminate\Database\Eloquent\Builder
    {
        return FiltrosReporte::documentos('compras', auth()->user()->limiteAlmacen() ?? session('sucursal_activa_id'), $this->filtros);
    }

    public function configure(): void
    {
        $this->setPrimaryKey('id');
        $this->setSearchDisabled();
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
            Column::make("Serie", "serie"),
            Column::make("Correlativo", "correlativo"),
            Column::make("Proveedor", "Proveedores.nombre"),
            Column::make("Almacén", "Almacenes.nombre"),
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
