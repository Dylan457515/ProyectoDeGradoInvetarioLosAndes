<?php

namespace App\Livewire\Admin;

use App\Notifications\AvisoOperativo;
use App\Services\AvisosOperativos;
use App\Services\Modulos;
use Livewire\Attributes\On;
use Livewire\Component;

class CampanaAvisos extends Component
{
    #[On('control-avisos-cambio')]
    public function refrescar(): void {}

    public function abrir(string $id)
    {
        $aviso = $this->consulta()->find($id);
        abort_unless($aviso, 404);
        $aviso->markAsRead();

        return redirect($aviso->data['ruta']);
    }

    public function leerTodos(): void
    {
        $this->consulta()->whereNull('read_at')->update(['read_at' => now()]);
    }

    public function render()
    {
        return view('livewire.admin.campana-avisos', [
            'avisos' => $this->consulta()->latest()->limit(12)->get(),
            'noLeidos' => $this->consulta()->whereNull('read_at')->count(),
        ]);
    }

    private function consulta()
    {
        $usuario = auth()->user();
        abort_unless($usuario?->activo && app(Modulos::class)->habilitado('avisos'), 403);
        $almacen = $usuario->limiteAlmacen();

        return $usuario->notifications()->where('type', AvisoOperativo::class)
            ->whereIn('data->tipo', AvisosOperativos::tiposPara($usuario))
            ->when($almacen, fn ($query) => $query->where('data->almacen_id', $almacen));
    }
}
