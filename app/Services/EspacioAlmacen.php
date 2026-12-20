<?php

namespace App\Services;

use App\Models\Compras;
use App\Models\Inventarios;
use App\Models\Reversion;
use App\Models\Transferencias;
use App\Models\Ventas;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EspacioAlmacen
{
    public const REGLAS = ['fifo' => 'FIFO', 'fefo' => 'FEFO', 'manual' => 'Selección manual'];

    public function lotes(int $almacen, int $producto)
    {
        return DB::table('lotes_almacen')->where(['lotes_almacen.almacen_id' => $almacen, 'lotes_almacen.producto_id' => $producto])
            ->where('cantidad', '>', 0);
    }

    public function regla(int $almacen, int $producto): ?object
    {
        return DB::table('reglas_almacen')->where(['almacen_id' => $almacen, 'producto_id' => $producto])->first();
    }

    public function opcionesManuales(int $almacen, int $producto): ?Collection
    {
        if ($this->regla($almacen, $producto)?->rotacion !== 'manual') {
            return null;
        }

        return $this->aptos($this->lotes($almacen, $producto))
            ->leftJoin('zonas_almacen', 'zonas_almacen.id', '=', 'lotes_almacen.zona_id')
            ->get(['lotes_almacen.id', 'codigo', 'cantidad', 'zonas_almacen.nombre as zona']);
    }

    public function disponibleParaSalida(int $almacen, int $producto, int $saldo): int
    {
        $regla = $this->regla($almacen, $producto)?->rotacion;
        $consulta = $this->lotes($almacen, $producto);
        $aptos = $this->aptos(clone $consulta);
        if ($regla === 'fefo') {
            return (int) $aptos->whereNotNull('vence')->sum('cantidad');
        }
        if ($regla === 'manual') {
            return (int) $aptos->sum('cantidad');
        }

        return max(0, $saldo - ((int) $consulta->sum('cantidad') - (int) $aptos->sum('cantidad')));
    }

    private function aptos($consulta)
    {
        return $consulta->where('bloqueado', false)->where(fn ($query) =>
            $query->whereNull('vence')->orWhere('vence', '>=', today()->toDateString()));
    }

    public function despachos(Model $documento): Collection
    {
        return DB::table('historial_lotes as h')
            ->join('inventarios as i', 'i.id', '=', 'h.inventario_id')
            ->join('lotes_almacen as l', 'l.id', '=', 'h.lote_id')
            ->join('productos as p', 'p.id', '=', 'l.producto_id')
            ->leftJoin('zonas_almacen as z', 'z.id', '=', 'h.zona_id')
            ->where('i.inventariable_type', $documento->getMorphClass())->where('i.inventariable_id', $documento->getKey())
            ->where('h.accion', 'salida')->orderBy('h.id')
            ->get(['p.nombre as producto', 'l.codigo', 'l.vence', 'z.nombre as zona', 'h.cantidad']);
    }

    /** Se ejecuta dentro de la misma transacción que el movimiento de Kárdex. */
    public function registrar(Inventarios $movimiento, ?int $loteElegido = null, array $trasladados = []): array
    {
        $documento = $movimiento->inventariable_type;
        $regla = $this->regla($movimiento->almacen_id, $movimiento->producto_id);
        if ($movimiento->cantidad_entrada > 0 && in_array($documento, [Compras::class, Transferencias::class], true)
            && $regla && !$regla->habilitado) {
            $this->rechazar('El producto está deshabilitado para nuevas entradas en el almacén de destino.');
        }

        foreach ($trasladados as [$lote, $cantidad]) {
            $this->crearLote([
                'almacen_id' => $movimiento->almacen_id, 'producto_id' => $movimiento->producto_id,
                'codigo' => $lote->codigo, 'ingreso' => $lote->ingreso, 'vence' => $lote->vence,
                'cantidad' => $cantidad,
            ], 'traslado_recibido', $movimiento->id);
        }
        if ($documento === Reversion::class && $movimiento->cantidad_entrada > 0) {
            $this->crearLote([
                'almacen_id' => $movimiento->almacen_id, 'producto_id' => $movimiento->producto_id,
                'cantidad' => $movimiento->cantidad_entrada, 'bloqueado' => true,
            ], 'devuelto', $movimiento->id);
        }
        if (!$movimiento->cantidad_salida) {
            return [];
        }

        $operativa = in_array($documento, [Ventas::class, Transferencias::class], true);
        $consulta = $this->lotes($movimiento->almacen_id, $movimiento->producto_id);
        $lotes = (clone $consulta)->orderBy('id')->lockForUpdate()->get();
        $sinUbicar = max(0, $movimiento->cantidad_balance + $movimiento->cantidad_salida - $lotes->sum('cantidad'));
        $pendiente = (int) $movimiento->cantidad_salida;

        if ($operativa) {
            $consulta = $this->aptos($consulta);
            if ($regla?->rotacion === 'manual') {
                $consulta->where('id', $loteElegido);
            }
            if ($regla?->rotacion === 'fefo') {
                $consulta->whereNotNull('vence')->orderBy('vence');
            }
            $lotes = $consulta->orderByRaw('CASE WHEN ingreso IS NULL THEN 1 ELSE 0 END')
                ->orderBy('ingreso')->orderBy('id')->lockForUpdate()->get();
            if ($lotes->sum('cantidad') + (!$regla || $regla->rotacion === 'fifo' ? $sinUbicar : 0) < $pendiente) {
                $this->rechazar('El saldo de lotes aptos no alcanza. Revisa la selección, los vencimientos o las unidades pendientes de ubicar.');
            }
        } else {
            $pendiente = max(0, $pendiente - $sinUbicar);
        }

        $consumidos = [];
        foreach ($lotes as $lote) {
            if (!$pendiente) {
                break;
            }
            $cantidad = min($pendiente, $lote->cantidad);
            $this->reducir($lote, $cantidad);
            $this->anotar($lote->id, $lote->zona_id, 'salida', -$cantidad, $movimiento->id, $movimiento->detalle);
            $consumidos[] = [$lote, $cantidad];
            $pendiente -= $cantidad;
        }

        return $consumidos;
    }

    public function crearLote(array $datos, string $accion, ?int $movimiento = null, ?string $motivo = null): int
    {
        $id = DB::table('lotes_almacen')->insertGetId($datos + ['created_at' => now(), 'updated_at' => now()]);
        $this->anotar($id, $datos['zona_id'] ?? null, $accion, $datos['cantidad'], $movimiento, $motivo);

        return $id;
    }

    public function reducir(object $lote, int $cantidad): void
    {
        DB::table('lotes_almacen')->where('id', $lote->id)->decrement('cantidad', $cantidad, ['updated_at' => now()]);
    }

    public function ocupacion(int $zona, bool $bloquear = false): array
    {
        $lotes = DB::table('lotes_almacen')->where('zona_id', $zona)->where('cantidad', '>', 0)
            ->when($bloquear, fn ($q) => $q->lockForUpdate())->get(['cantidad', 'unidades_por_posicion']);
        $reservas = DB::table('reservas_zona')->where('zona_id', $zona)->whereNull('liberada_en')
            ->when($bloquear, fn ($q) => $q->lockForUpdate())->pluck('posiciones');

        return [
            'ocupadas' => $lotes->sum(fn ($lote) => (int) ceil($lote->cantidad / $lote->unidades_por_posicion)),
            'reservadas' => $reservas->sum(),
        ];
    }

    public function anotar(int $lote, ?int $zona, string $accion, int $cantidad, ?int $movimiento = null, ?string $motivo = null): void
    {
        DB::table('historial_lotes')->insert([
            'lote_id' => $lote, 'zona_id' => $zona, 'accion' => $accion, 'cantidad' => $cantidad,
            'inventario_id' => $movimiento, 'motivo' => $motivo ? mb_substr($motivo, 0, 180) : null,
            'user_id' => auth()->id(), 'created_at' => now(),
        ]);
    }

    public function rechazar(string $mensaje): never
    {
        throw ValidationException::withMessages(['items' => $mensaje]);
    }
}
