<?php

namespace App\Livewire\Admin\Auditoria;

use App\Models\Almacenes;
use App\Services\ConsultaAuditoria;
use Illuminate\Database\QueryException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class AuditoriaIndex extends Component
{
    use WithPagination;

    #[Url]
    public $sucursal_id = '';

    #[Url(as: 'evento')]
    public $tipo_evento = '';

    #[Url]
    public $modulo = '';

    #[Url]
    public $search = '';

    #[Url]
    public $usuario = '';

    #[Url]
    public $desde = '';

    #[Url]
    public $hasta = '';

    #[Url]
    public $comprobante = '';

    #[Locked]
    public ?array $historial = null;

    #[Locked]
    public ?int $registroId = null;

    public bool $mostrarModal = false;

    public function updated(string $campo): void
    {
        if (in_array($campo, ConsultaAuditoria::CAMPOS, true)) {
            $this->resetPage();
        }
    }

    public function limpiar(): void
    {
        $this->reset(ConsultaAuditoria::CAMPOS);
        $this->resetPage();
    }

    public function refrescar(): void
    {
        if ($this->mostrarModal || $this->historial || $this->getPage() > 1) {
            $this->skipRender();
        }
    }

    public function verDetalle(int $id, ConsultaAuditoria $consulta): void
    {
        $consulta->consulta(auth()->user(), [], $this->historial['tipo'] ?? null, $this->historial['id'] ?? null)
            ->findOrFail($id);
        $this->registroId = $id;
        $this->mostrarModal = true;
    }

    public function cerrarModal(): void
    {
        $this->mostrarModal = false;
        $this->registroId = null;
    }

    public function render(ConsultaAuditoria $consulta)
    {
        $actor = auth()->user();
        $consulta->alcance($actor);
        $filtros = array_map(fn ($v) => is_string($v) ? trim($v) : $v, $this->only(ConsultaAuditoria::CAMPOS));
        $validacion = Validator::make($filtros, $consulta->reglas($filtros), [
            'comprobante.regex' => 'Escribe la serie y el número del comprobante, por ejemplo SIM-V-123.',
            'hasta.after_or_equal' => 'La fecha final debe ser igual o posterior a la inicial.',
        ]);
        $sinConexion = false;
        $detalle = null;
        $registros = new LengthAwarePaginator([], 0, 15);
        $errores = $validacion->errors();
        $tipo = $this->historial['tipo'] ?? null;
        $id = $this->historial['id'] ?? null;

        if ($errores->isEmpty()) {
            try {
                $direccion = $this->historial ? 'asc' : 'desc';
                $registros = $consulta->consulta($actor, $validacion->validated(), $tipo, $id)
                    ->orderBy('created_at', $direccion)->orderBy('id', $direccion)->paginate(15);
                if ($this->mostrarModal && $this->registroId !== null) {
                    $detalle = $consulta->consulta($actor, [], $tipo, $id)->find($this->registroId);
                }
            } catch (QueryException $error) {
                report($error);
                $sinConexion = true;
            }
        }

        return view('livewire.admin.auditoria.auditoria-index', [
            'registros' => $registros, 'sinConexion' => $sinConexion, 'detalle' => $detalle,
            'cambios' => $detalle ? ConsultaAuditoria::cambios($detalle) : [],
            'sucursales' => Almacenes::query()->when($actor->limiteAlmacen(), fn ($q, $id) => $q->whereKey($id))
                ->orderBy('nombre')->get(['id', 'nombre']),
            'filtros' => $filtros, 'erroresFiltros' => $errores,
        ]);
    }
}

