<?php

namespace App\Livewire\Admin;

use App\Services\AvisosOperativos;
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
        return AvisosOperativos::consultaPara(auth()->user());
    }
}
