<?php

namespace App\Services;

use App\Models\Inventarios;
use App\Models\Productos;
use App\Models\Ventas;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DemandaPredictorService
{
    public function predecirDemandaProximosMeses()
    {
        $proyecciones = [];
        $topProductos = Productos::take(3)->get();
        
        foreach ($topProductos as $producto) {
            $datosHistoricos = [];
            $labels = [];
            
            // Ventas de los últimos 6 meses
            for ($i = 5; $i >= 0; $i--) {
                $mes = Carbon::now()->subMonths($i);
                $ventas = Inventarios::where('producto_id', $producto->id)
                    ->whereNotNull('cantidad_salida')
                    ->whereMonth('created_at', $mes->month)
                    ->whereYear('created_at', $mes->year)
                    ->sum('cantidad_salida');
                
                $datosHistoricos[] = (int) $ventas;
                $labels[] = $mes->translatedFormat('M Y');
            }

            // Simulación de modelo IA
            // Calcular crecimiento y estacionalidad
            $promedio = array_sum($datosHistoricos) / count($datosHistoricos);
            $proyeccion = [];
            
            for ($i = 1; $i <= 3; $i++) {
                $mesProy = Carbon::now()->addMonths($i);
                $labels[] = $mesProy->translatedFormat('M Y');
                
                // Simulación: promedio + tendencia + ruido
                $factorEstacional = ($mesProy->month % 3 == 0) ? 1.4 : 1.0;
                $valorProyectado = round(($promedio * 1.05) * $factorEstacional);
                $proyeccion[] = $valorProyectado;
            }

            $proyecciones[] = [
                'producto' => $producto->nombre,
                'labels' => $labels,
                'historico' => $datosHistoricos,
                'proyeccion' => $proyeccion,
            ];
        }

        return $proyecciones;
    }
}
