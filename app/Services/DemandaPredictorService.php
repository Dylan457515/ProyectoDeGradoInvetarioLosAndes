<?php

namespace App\Services;

use App\Models\FactoresEstacionales;
use App\Models\Inventarios;
use App\Models\Productos;
use App\Models\Ventas;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class DemandaPredictorService
{
    private const VERSION_CACHE = 'control:pronostico-version';

    public function pronosticoParaPanel(?int $almacenId): array
    {
        return Cache::remember($this->claveCache($almacenId), now()->addHours(36),
            fn () => $this->predecirDemandaProximosMeses($almacenId));
    }

    public function renovarPronostico(?int $almacenId): void
    {
        $clave = $this->claveCache($almacenId);
        Cache::put($clave, $this->predecirDemandaProximosMeses($almacenId), now()->addHours(36));
    }

    public static function invalidarCache(): void
    {
        Cache::forever(self::VERSION_CACHE, (string) Str::uuid());
    }

    private function claveCache(?int $almacenId): string
    {
        $mes = now()->startOfMonth();
        $ultimo = Inventarios::where('inventariable_type', (new Ventas)->getMorphClass())
            ->where('created_at', '<', $mes)
            ->when($almacenId, fn ($query) => $query->where('almacen_id', $almacenId))->max('id');
        return 'control:pronostico:v2:'.$mes->format('Ym').':'.($almacenId ?? 'todo').':'.($ultimo ?? 0)
            .':'.Cache::get(self::VERSION_CACHE, 'inicial').':'.(int) config('control.pronostico_ml');
    }

    public function predecirDemandaProximosMeses(?int $almacenId = null): array
    {
        $corte = CarbonImmutable::now()->startOfMonth();
        $inicio = $corte->subMonths(12);
        $meses = array_map(fn ($i) => $inicio->addMonths($i), range(0, 15));
        $periodo = (new Inventarios)->getConnection()->getDriverName() === 'sqlite'
            ? "strftime('%Y-%m', created_at)" : "DATE_FORMAT(created_at, '%Y-%m')";
        $ventas = Inventarios::query()
            ->where('inventariable_type', (new Ventas)->getMorphClass())
            ->where('created_at', '>=', $inicio)
            ->where('created_at', '<', $corte)
            ->when($almacenId, fn ($query) => $query->where('almacen_id', $almacenId))
            ->selectRaw("producto_id, {$periodo} as periodo, SUM(cantidad_salida) as unidades")
            ->groupBy('producto_id', 'periodo')->get()->groupBy('producto_id');
        $labels = array_map(fn ($mes) => $mes->translatedFormat('M Y'), [...array_slice($meses, 0, 12), ...array_slice($meses, 13)]);
        $factores = FactoresEstacionales::where('estado', 'activo')->get();

        $proyecciones = Productos::activos()->orderBy('nombre')->get()->map(function (Productos $producto) use ($meses, $labels, $ventas, $factores, $almacenId) {
            $serie = $ventas->get($producto->id, collect())->pluck('unidades', 'periodo');
            $historial = [];
            $coeficientes = [];
            $aplicables = $factores->filter(fn ($factor) =>
                ($factor->categoria_id === null || $factor->categoria_id === $producto->categoria_id) &&
                ($factor->almacen_id === null || $factor->almacen_id === $almacenId)
            );
            foreach ($meses as $i => $mes) {
                if ($i < 12) {
                    $historial[] = (float) $serie->get($mes->format('Y-m'), 0);
                }
                $coeficientes[] = $this->factorMensual($mes, $aplicables);
            }

            $normalizados = array_map(fn ($unidades, $factor) => $unidades / $factor, $historial, array_slice($coeficientes, 0, 12));
            $base = $this->promedioPonderado($normalizados);
            $proyeccion = array_map(fn ($factor) => round($base * $factor, 2), array_slice($coeficientes, 13));
            $errores = [];
            for ($i = 9; $i < 12; $i++) {
                if ($historial[$i] > 0) {
                    $estimado = $this->promedioPonderado(array_slice($normalizados, 0, $i)) * $coeficientes[$i];
                    $errores[] = abs($historial[$i] - $estimado) / $historial[$i] * 100;
                }
            }

            return [
                'id' => $producto->id,
                'producto' => $producto->nombre,
                'labels' => $labels,
                'historico' => $historial,
                'proyeccion' => $proyeccion,
                'mes_actual' => round($base * $coeficientes[12], 2),
                'meses_con_ventas' => count(array_filter($historial)),
                'modelo' => 'Promedio ponderado estacional',
                'mape' => count($errores) ? round(array_sum($errores) / count($errores), 2) : null,
                'entrada_ml' => ['historial' => $normalizados, 'factores' => array_slice($coeficientes, 12)],
            ];
        });

        if (config('control.pronostico_ml')) {
            $proyecciones = $proyecciones->chunk(48)->flatMap(fn (Collection $grupo) => $this->agregarModelos($grupo));
        }

        return $proyecciones->map(function (array $serie) {
            unset($serie['entrada_ml']);
            return $serie;
        })->values()->all();
    }

    private function agregarModelos(Collection $grupo): Collection
    {
        $datos = $grupo->pluck('entrada_ml')->all();
        try {
            $clave = 'control:pronostico-ml:'.hash('sha256', json_encode($datos, JSON_THROW_ON_ERROR));
            $estimaciones = Cache::remember($clave, now()->addDay(), fn () =>
                Http::connectTimeout(2)->timeout(12)->post('http://modelos:8000/pronostico', $datos)->throw()->json()
            );
        } catch (\Exception $error) {
            report($error);
            return $grupo;
        }

        return $grupo->values()->map(function ($serie, $i) use ($estimaciones) {
            $serie['experimental'] = $estimaciones[$i] ?? null;
            return $serie;
        });
    }

    private function promedioPonderado(array $historial): float
    {
        $acumulado = 0;
        $pesos = 0;
        foreach ($historial as $i => $unidades) {
            $acumulado += $unidades * ($i + 1);
            $pesos += $i + 1;
        }
        return $acumulado / $pesos;
    }

    private function factorMensual(CarbonImmutable $mes, Collection $factores): float
    {
        $total = 0.0;
        for ($i = 0; $i < $mes->daysInMonth; $i++) {
            $dia = $mes->addDays($i);
            $factorDia = 1.0;
            foreach ($factores as $factor) {
                $coincide = match ($factor->tipo_factor) {
                    'rango_meses' => $this->enRango($dia->month, $factor->mes_inicio, $factor->mes_fin),
                    'rango_fechas' => $this->enRango($dia->format('m-d'), $factor->fecha_inicio, $factor->fecha_fin),
                    'dia_semana' => in_array($dia->isoWeekday(), $factor->dias_semana ?? [], false),
                    default => false,
                };
                if ($coincide) {
                    $factorDia *= max(0.1, $factor->multiplicador_demanda);
                }
            }
            $total += $factorDia;
        }
        return $total / $mes->daysInMonth;
    }

    private function enRango(int|string $valor, int|string|null $inicio, int|string|null $fin): bool
    {
        if ($inicio === null || $fin === null) {
            return false;
        }
        return $inicio <= $fin ? $valor >= $inicio && $valor <= $fin : $valor >= $inicio || $valor <= $fin;
    }
}
