<?php

namespace App\Services;

use App\Models\Ventas;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class HistorialPronosticos
{
    public function guardar(int $almacen, array $series): void
    {
        $ahora = CarbonImmutable::now();
        $emision = $ahora->startOfMonth();
        $filas = [];
        foreach ($series as $serie) {
            if ($serie['meses_con_ventas'] === 0) {
                continue;
            }
            foreach ($serie['proyeccion'] as $indice => $previsto) {
                $horizonte = $indice + 1;
                $filas[] = [
                    'almacen_id' => $almacen, 'producto_id' => $serie['id'],
                    'mes_emision' => $emision->toDateString(),
                    'mes_objetivo' => $emision->addMonths($horizonte)->toDateString(),
                    'horizonte' => $horizonte, 'previsto' => $previsto, 'created_at' => $ahora,
                ];
            }
        }
        foreach (array_chunk($filas, 100) as $lote) {
            DB::table('pronosticos_operativos')->insertOrIgnore($lote);
        }
    }

    public function evaluar(): void
    {
        $corte = CarbonImmutable::now()->startOfMonth()->toDateString();
        $meses = DB::table('pronosticos_operativos')->whereNull('evaluado_at')
            ->where('mes_objetivo', '<', $corte)->distinct()->pluck('mes_objetivo');

        foreach ($meses as $mes) {
            $inicio = CarbonImmutable::parse($mes)->startOfMonth();
            $fin = $inicio->addMonth();
            DB::table('pronosticos_operativos')->where('mes_objetivo', $mes)->whereNull('evaluado_at')
                ->chunkById(300, function ($filas) use ($inicio, $fin) {
                    foreach ($filas->groupBy('almacen_id') as $almacen => $pronosticos) {
                        $movimientos = DB::table('inventarios')->where('almacen_id', $almacen)
                            ->whereIn('producto_id', $pronosticos->pluck('producto_id')->unique());
                        $iniciales = (clone $movimientos)->where('created_at', '<', $inicio)
                            ->selectRaw('MAX(id) AS id')->groupBy('producto_id');
                        $saldos = DB::table('inventarios')->whereIn('id', $iniciales)->pluck('cantidad_balance', 'producto_id');
                        $periodo = (clone $movimientos)->where('created_at', '>=', $inicio)->where('created_at', '<', $fin);
                        $ventas = (clone $periodo)->where('inventariable_type', (new Ventas)->getMorphClass())
                            ->selectRaw('producto_id, SUM(cantidad_salida) AS unidades')
                            ->groupBy('producto_id')->pluck('unidades', 'producto_id');
                        $sinStock = (clone $periodo)->where('cantidad_balance', '<=', 0)
                            ->selectRaw('producto_id, MIN(created_at) AS primer_quiebre')
                            ->groupBy('producto_id')->pluck('primer_quiebre', 'producto_id');

                        foreach ($pronosticos as $fila) {
                            $primerDia = (int) $saldos->get($fila->producto_id, 0) <= 0
                                ? $inicio->toDateString()
                                : $sinStock->get($fila->producto_id);
                            DB::table('pronosticos_operativos')->where('id', $fila->id)->whereNull('evaluado_at')->update([
                                'vendido' => (int) $ventas->get($fila->producto_id, 0),
                                'primer_dia_sin_stock' => $primerDia ? substr($primerDia, 0, 10) : null,
                                'evaluado_at' => now(),
                            ]);
                        }
                    }
                });
        }
    }

    public function resumen(?int $almacen): array
    {
        $datos = DB::table('pronosticos_operativos')->whereNotNull('evaluado_at')->where('horizonte', 1)
            ->where('mes_objetivo', '>=', now()->startOfMonth()->subMonths(12)->toDateString())
            ->when($almacen, fn ($query) => $query->where('almacen_id', $almacen))
            ->selectRaw('COUNT(*) AS evaluados, COUNT(primer_dia_sin_stock) AS quiebres')
            ->selectRaw('SUM(CASE WHEN primer_dia_sin_stock IS NULL THEN ABS(previsto - vendido) ELSE 0 END) AS error')
            ->selectRaw('SUM(CASE WHEN primer_dia_sin_stock IS NULL THEN vendido ELSE 0 END) AS ventas')
            ->first();

        return [
            'evaluados' => (int) $datos->evaluados,
            'quiebres' => (int) $datos->quiebres,
            'error' => $datos->ventas > 0 ? round(100 * $datos->error / $datos->ventas, 1) : null,
        ];
    }
}
