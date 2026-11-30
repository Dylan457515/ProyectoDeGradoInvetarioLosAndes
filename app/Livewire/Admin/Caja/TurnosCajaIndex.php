<?php

namespace App\Livewire\Admin\Caja;

use App\Models\Almacenes;
use App\Models\RegistroAuditoria;
use App\Models\TurnosCaja;
use App\Models\Ventas;
use Carbon\Carbon;
use Livewire\Component;
use Livewire\WithPagination;

class TurnosCajaIndex extends Component
{
    use WithPagination;

    // Formulario de Apertura
    public $almacen_id;
    public $turno = 'manana';
    public $monto_apertura = 100.00;

    // Formulario de Cierre / Arqueo
    public $monto_contado;
    public $turnoActivoId = null;

    public function mount()
    {
        $almacenPredeterminado = session('sucursal_activa_id') ?? auth()->user()->almacen_id ?? Almacenes::first()?->id;
        $this->almacen_id = $almacenPredeterminado;
    }

    public function abrirTurno()
    {
        $this->validate([
            'almacen_id' => 'required|exists:almacenes,id',
            'turno' => 'required|in:manana,tarde,completo',
            'monto_apertura' => 'required|numeric|min:0',
        ]);

        // Verificar si ya existe un turno abierto para este usuario y almacén
        $existe = TurnosCaja::where('almacen_id', $this->almacen_id)
            ->where('estado', 'abierto')
            ->first();

        if ($existe) {
            $this->dispatch('swal', [
                'icon' => 'warning',
                'title' => 'Turno Ya Abierto',
                'text' => 'Ya existe una caja abierta en esta sede. Debe cerrarla antes de abrir una nueva.',
            ]);
            return;
        }

        $nuevo = TurnosCaja::create([
            'almacen_id' => $this->almacen_id,
            'user_id' => auth()->id(),
            'turno' => $this->turno,
            'monto_apertura' => (float)$this->monto_apertura,
            'estado' => 'abierto',
            'abierto_en' => now(),
        ]);

        RegistroAuditoria::registrar(
            'creacion',
            'turnos_caja',
            $nuevo->id,
            null,
            $nuevo->toArray(),
            $this->almacen_id
        );

        $this->dispatch('swal', [
            'icon' => 'success',
            'title' => 'Caja Abierta',
            'text' => "Turno {$this->turno} iniciado con Bs. {$this->monto_apertura} de saldo base.",
        ]);
    }

    public function cerrarTurno($turnoId)
    {
        $turno = TurnosCaja::find($turnoId);
        if (!$turno || $turno->estado !== 'abierto') return;

        $this->validate([
            'monto_contado' => 'required|numeric|min:0',
        ]);

        // Calcular ventas realizadas en este almacén desde que se abrió el turno
        $totalVentas = Ventas::where('almacen_id', $turno->almacen_id)
            ->where('created_at', '>=', $turno->abierto_en)
            ->sum('total');

        $montoEsperado = (float)$turno->monto_apertura + (float)$totalVentas;
        $montoContado = (float)$this->monto_contado;
        $diferencia = round($montoContado - $montoEsperado, 2);

        $anterior = $turno->toArray();

        $turno->update([
            'monto_esperado' => $montoEsperado,
            'monto_contado' => $montoContado,
            'diferencia' => $diferencia,
            'estado' => 'cerrado',
            'cerrado_en' => now(),
        ]);

        RegistroAuditoria::registrar(
            'actualizacion',
            'turnos_caja',
            $turno->id,
            $anterior,
            $turno->toArray(),
            $turno->almacen_id
        );

        $this->reset(['monto_contado']);

        $tipoMensaje = $diferencia == 0 ? 'Caja Cuadrada' : ($diferencia > 0 ? 'Sobrante en Caja' : 'Faltante en Caja');

        $this->dispatch('swal', [
            'icon' => $diferencia < 0 ? 'warning' : 'success',
            'title' => 'Arqueo de Caja Registrado',
            'text' => "{$tipoMensaje}: Diferencia de Bs. {$diferencia}. Caja cerrada formalmente.",
        ]);
    }

    public function render()
    {
        $almacenes = Almacenes::all();

        // Buscar si el usuario o la sede tiene un turno actualmente abierto
        $turnoActivo = TurnosCaja::with(['almacen', 'user'])
            ->where('estado', 'abierto')
            ->latest('abierto_en')
            ->first();

        $ventasTurnoActivo = 0;
        if ($turnoActivo) {
            $ventasTurnoActivo = Ventas::where('almacen_id', $turnoActivo->almacen_id)
                ->where('created_at', '>=', $turnoActivo->abierto_en)
                ->sum('total');
        }

        $historialTurnos = TurnosCaja::with(['almacen', 'user'])
            ->orderBy('id', 'desc')
            ->paginate(10);

        return view('livewire.admin.caja.turnos-caja-index', [
            'almacenes' => $almacenes,
            'turnoActivo' => $turnoActivo,
            'ventasTurnoActivo' => (float)$ventasTurnoActivo,
            'historialTurnos' => $historialTurnos,
        ]);
    }
}
