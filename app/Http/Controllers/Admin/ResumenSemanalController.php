<?php

namespace App\Http\Controllers\Admin;

use App\Models\Almacenes;
use App\Services\RedaccionOperativa;
use App\Services\ResumenSemanalInventario;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class ResumenSemanalController
{
    public function index(Request $request, ResumenSemanalInventario $resumen)
    {
        return $this->mostrar($request, $resumen);
    }

    public function redactar(Request $request, ResumenSemanalInventario $resumen, RedaccionOperativa $redaccion)
    {
        return $this->mostrar($request, $resumen, $redaccion);
    }

    private function mostrar(Request $request, ResumenSemanalInventario $resumen, ?RedaccionOperativa $redaccion = null)
    {
        $filtro = $request->validate(['almacen_id' => 'nullable|integer']);
        $limite = $request->user()->limiteAlmacen();
        abort_if($limite !== null && isset($filtro['almacen_id']) && (int) $filtro['almacen_id'] !== $limite, 403);
        $seleccionado = $limite ?? (array_key_exists('almacen_id', $filtro) ? $filtro['almacen_id'] : $request->session()->get('sucursal_activa_id'));
        $almacen = $seleccionado === null ? null : Almacenes::findOrFail((int) $seleccionado);
        $alcance = $almacen?->nombre ?? 'Todos los almacenes';
        $datos = $resumen->calcular($almacen?->id, CarbonImmutable::now());
        $borrador = $redaccion ? $this->borrador($redaccion, $datos, $alcance) : null;

        return view('admin.reportes.semanal', [
            'datos' => $datos, 'almacen' => $almacen, 'alcance' => $alcance, 'borrador' => $borrador,
            'almacenes' => $limite === null ? Almacenes::orderBy('nombre')->get(['id', 'nombre']) : null,
        ]);
    }

    private function borrador(RedaccionOperativa $redaccion, array $datos, string $alcance): array
    {
        ['quiebres' => $quiebres, 'conteos' => $conteos, 'atrasos' => $atrasos] = $datos;
        $texto = 'Resumen semanal de inventario · '.$alcance."\n"
            .'Semana del '.$datos['desde']->format('d/m/Y').' al '.$datos['hasta']->format('d/m/Y').".\n\n";
        if ($quiebres !== null) {
            $texto .= "Posiciones que llegaron a cero durante la semana: {$quiebres}.\n";
        }
        $texto .= 'Pendientes al '.$datos['corte']->format('d/m/Y H:i')."\n";
        if ($conteos !== null) {
            $texto .= "Conteos pendientes de revisión: {$conteos}.\n";
        }
        if ($atrasos !== null) {
            $texto .= "Órdenes atrasadas: {$atrasos}. Unidades pendientes en líneas atrasadas: {$datos['unidades_atrasadas']}.\n";
        }
        $parrafo = $redaccion->resumen($quiebres, $conteos, $atrasos);
        $revision = match (true) {
            $quiebres > 0 => 'Prioriza las posiciones que llegaron a cero y revisa la reposición.',
            $atrasos > 0 => 'Revisa las órdenes fuera de plazo y confirma la próxima fecha de entrega.',
            $conteos > 0 => 'Revisa los conteos pendientes y valida las diferencias contra el Kárdex.',
            $quiebres === null && $conteos === null && $atrasos === null => 'Los módulos que alimentan los indicadores están desactivados.',
            default => 'Los indicadores disponibles no muestran incidencias pendientes de estas categorías.',
        };

        return ['texto' => $texto."\n".($parrafo ?? $revision), 'gemini' => $parrafo !== null];
    }
}
