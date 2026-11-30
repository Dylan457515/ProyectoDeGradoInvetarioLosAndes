<?php

namespace App\Livewire\Admin\Auditoria;

use App\Models\Almacenes;
use App\Models\RegistroAuditoria;
use Livewire\Component;
use Livewire\WithPagination;

class AuditoriaIndex extends Component
{
    use WithPagination;

    public $sucursal_id = '';
    public $tipo_evento = '';
    public $modulo = '';
    public $search = '';

    // Detalle para modal
    public $registroSeleccionado = null;
    public $mostrarModal = false;

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function verDetalle($id)
    {
        $this->registroSeleccionado = RegistroAuditoria::with(['almacen', 'user'])->find($id);
        $this->mostrarModal = true;
    }

    public function cerrarModal()
    {
        $this->mostrarModal = false;
        $this->registroSeleccionado = null;
    }

    public function render()
    {
        $query = RegistroAuditoria::with(['almacen', 'user']);

        // Contexto multi-sucursal
        $user = auth()->user();
        if ($user && !$user->isSuperAdmin() && $user->almacen_id) {
            $query->where('almacen_id', $user->almacen_id);
        } elseif ($this->sucursal_id) {
            $query->where('almacen_id', $this->sucursal_id);
        }

        if ($this->tipo_evento) {
            $query->where('tipo_evento', $this->tipo_evento);
        }

        if ($this->modulo) {
            $query->where('modulo_afectado', $this->modulo);
        }

        if ($this->search) {
            $term = "%{$this->search}%";
            $userIds = \App\Models\User::where('name', 'like', $term)->orWhere('email', 'like', $term)->pluck('id');
            $query->where(function ($q) use ($term, $userIds) {
                $q->where('direccion_ip', 'like', $term)
                  ->orWhere('modulo_afectado', 'like', $term)
                  ->orWhereIn('user_id', $userIds);
            });
        }

        $registros = $query->orderBy('id', 'desc')->paginate(15);
        $sucursales = Almacenes::all();

        return view('livewire.admin.auditoria.auditoria-index', [
            'registros' => $registros,
            'sucursales' => $sucursales,
        ]);
    }
}
