<?php

namespace App\Livewire\Admin\Caja;

use App\Models\Almacenes;
use App\Models\Reversion;
use App\Models\TurnosCaja;
use App\Models\User;
use App\Models\Ventas;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithPagination;

class TurnosCajaIndex extends Component
{
    use WithPagination;

    public $almacen_id;
    public $turno = 'manana';
    public $monto_apertura = 100.00;
    public $monto_contado;

    public function mount(): void
    {
        $this->almacen_id = auth()->user()->limiteAlmacen() ?? session('sucursal_activa_id') ?? Almacenes::activos()->first()?->id;
    }

    public function abrirTurno(): void
    {
        Gate::authorize('operar-caja');
        $this->validate([
            'almacen_id' => 'required|integer|exists:almacenes,id,archivado_en,NULL',
            'turno' => 'required|in:manana,tarde,completo',
            'monto_apertura' => 'required|numeric|min:0|max:99999999.99|decimal:0,2',
        ]);
        abort_unless(auth()->user()->puedeOperarAlmacen((int) $this->almacen_id), 403);
        DB::transaction(function () {
            Almacenes::bloquearActivos([$this->almacen_id], 'almacen_id');
            if (TurnosCaja::where('almacen_id', $this->almacen_id)->where('estado', 'abierto')->exists()) {
                throw ValidationException::withMessages(['almacen_id' => 'Ya existe un turno abierto en esta sede.']);
            }
            TurnosCaja::create([
                'almacen_id' => $this->almacen_id, 'user_id' => auth()->id(), 'turno' => $this->turno,
                'monto_apertura' => $this->monto_apertura, 'estado' => 'abierto', 'abierto_en' => now(),
                'venta_inicial_id' => Ventas::where('almacen_id', $this->almacen_id)->max('id') ?? 0,
                'reversion_inicial_id' => $this->reversionesVenta((int) $this->almacen_id)->max('id') ?? 0,
            ]);
        }, 3);
        $this->dispatch('swal', ['icon' => 'success', 'title' => 'Caja abierta', 'text' => 'Turno registrado.']);
    }

    public function cerrarTurno(int $turnoId): void
    {
        Gate::authorize('operar-caja');
        $turno = TurnosCaja::findOrFail($turnoId);
        abort_unless($this->puedeCerrar($turno), 403);
        $this->validate(['monto_contado' => 'required|numeric|min:0|max:99999999.99|decimal:0,2']);

        $diferencia = DB::transaction(function () use ($turno) {
            Almacenes::lockForUpdate()->findOrFail($turno->almacen_id);
            $turno = TurnosCaja::lockForUpdate()->findOrFail($turno->id);
            if ($turno->estado !== 'abierto') {
                throw ValidationException::withMessages(['monto_contado' => 'Este turno ya fue cerrado.']);
            }
            $ahora = now();
            $esperado = round($turno->monto_apertura + $this->ventasNetas($turno, $ahora), 2);
            $diferencia = round($this->monto_contado - $esperado, 2);
            $turno->update([
                'monto_esperado' => $esperado, 'monto_contado' => $this->monto_contado, 'diferencia' => $diferencia,
                'estado' => 'cerrado', 'cerrado_en' => $ahora,
            ]);
            return $diferencia;
        }, 3);

        $this->reset('monto_contado');
        $this->dispatch('swal', [
            'icon' => $diferencia < 0 ? 'warning' : 'success', 'title' => 'Arqueo registrado',
            'text' => 'Diferencia de Bs. '.number_format($diferencia, 2),
        ]);
    }

    public function render()
    {
        Gate::authorize('operar-caja');
        $limite = auth()->user()->limiteAlmacen();
        $almacenes = Almacenes::activos()->when($limite, fn ($query) => $query->whereKey($limite))->orderBy('nombre')->get();
        $seleccionado = $limite ?? $this->almacen_id;
        $turnos = TurnosCaja::with(['almacen', 'user'])->where('almacen_id', $seleccionado);
        $turnoActivo = (clone $turnos)->where('estado', 'abierto')->latest('abierto_en')->first();

        return view('livewire.admin.caja.turnos-caja-index', [
            'almacenes' => $almacenes, 'turnoActivo' => $turnoActivo,
            'ventasTurnoActivo' => $turnoActivo ? $this->ventasNetas($turnoActivo, now()) : 0,
            'puedeCerrarTurno' => $turnoActivo && $this->puedeCerrar($turnoActivo),
            'historialTurnos' => $turnos->latest('id')->paginate(10),
        ]);
    }

    public function updatedAlmacenId(): void
    {
        $this->resetPage();
        $this->reset('monto_contado');
    }

    private function puedeCerrar(TurnosCaja $turno): bool
    {
        $user = auth()->user();
        return $user->puedeOperarAlmacen($turno->almacen_id)
            && ((int) $turno->user_id === (int) $user->id || $user->hasRole(User::ROLE_GERENTE));
    }

    private function ventasNetas(TurnosCaja $turno, $hasta): float
    {
        $ventas = Ventas::where('almacen_id', $turno->almacen_id);
        $reversiones = $this->reversionesVenta($turno->almacen_id);
        foreach ([[$ventas, $turno->venta_inicial_id], [$reversiones, $turno->reversion_inicial_id]] as [$consulta, $idInicial]) {
            $consulta->where('created_at', '<=', $hasta);
            if ($idInicial === null) {
                $consulta->where('created_at', '>=', $turno->abierto_en);
            } else {
                $consulta->where('id', '>', $idInicial);
            }
        }

        return round($ventas->sum('total') - $reversiones->sum('total'), 2);
    }

    private function reversionesVenta(int $almacen)
    {
        return Reversion::where('almacen_id', $almacen)->where('documento_type', (new Ventas)->getMorphClass());
    }
}
