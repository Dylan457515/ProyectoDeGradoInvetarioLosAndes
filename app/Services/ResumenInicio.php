<?php

namespace App\Services;

use App\Models\Almacenes;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ResumenInicio
{
    public function __construct(private Modulos $modulos, private PlazosCompra $plazos) {}

    public function obtener(User $usuario, ?int $sede, Collection $sugerencias, bool $verReposicion): array
    {
        $sedes = Almacenes::activos()->when($sede, fn ($q) => $q->whereKey($sede))->orderBy('nombre')->pluck('nombre', 'id');
        $hoy = CarbonImmutable::today();
        $verOrdenes = $this->modulos->visible('ordenes') && $usuario->can('registrar-compras');
        $verConteos = $this->modulos->visible('conteos') && $usuario->can('mover-inventario');
        $verEspacio = $this->modulos->visible('almacenes') && $usuario->can('mover-inventario');
        $riesgos = $sugerencias->where('riesgo', true)->sortBy('dias_stock')->values();
        $atrasadas = collect();
        $recepciones = collect();
        if ($verOrdenes) {
            $ordenes = $this->plazos->evaluarPendientes($hoy, $sede)
                ->filter(fn ($linea) => $sedes->has($linea['almacen_id']))
                ->sortBy('fecha')->unique('orden_id');
            $atrasadas = $ordenes->where('atrasada', true);
            $recepciones = $ordenes->where('atrasada', false)->filter(fn ($linea) => $linea['fecha']->lte($hoy->addDays(7)));
        }
        $conteos = $verConteos ? DB::table('conteos_inventario')
            ->whereIn('almacen_id', $sedes->keys())->where('estado', 'pendiente')->orderBy('id')->get(['id', 'almacen_id']) : collect();
        $vencimientos = $verEspacio ? DB::table('lotes_almacen as lote')
            ->join('productos', 'productos.id', '=', 'lote.producto_id')
            ->whereIn('lote.almacen_id', $sedes->keys())->where('lote.cantidad', '>', 0)
            ->whereNull('productos.archivado_en')
            ->whereBetween('lote.vence', [$hoy->toDateString(), $hoy->addDays(30)->toDateString()])
            ->orderBy('lote.vence')->orderBy('lote.id')
            ->get(['lote.id', 'lote.almacen_id', 'lote.vence', 'lote.codigo', 'productos.nombre']) : collect();

        $tarjetas = array_values(array_filter([
            $verReposicion ? ['Productos en riesgo', $riesgos->unique('id')->count(), route('admin.reposicion.index', ['solo_riesgos' => 1]), 'amber', 'triangle-exclamation'] : null,
            $verOrdenes ? ['Órdenes atrasadas', $atrasadas->count(), route('admin.ordenes.index'), 'red', 'truck-field'] : null,
            $verConteos ? ['Conteos pendientes', $conteos->count(), route('admin.conteos.index'), 'blue', 'clipboard-list'] : null,
            $verEspacio ? ['Lotes por vencer en 30 días', $vencimientos->count(), route('admin.espacio.index', ['sede' => $sede]).'#lotes', 'amber', 'calendar-days'] : null,
        ]));

        $pendientes = collect([
            $riesgos->take(5)->map(fn ($fila) => [
                'reposicion', 'Riesgo de agotamiento', $fila['producto'],
                $sedes->get($fila['almacen_id']), route('admin.reposicion.index', ['almacen_id' => $fila['almacen_id'], 'solo_riesgos' => 1]),
            ]),
            $atrasadas->take(5)->map(fn ($fila) => [
                'ordenes', 'Orden atrasada', $fila['referencia'].' · Entrega prevista '.$fila['fecha']->format('d/m'),
                $sedes->get($fila['almacen_id']), route('admin.ordenes.show', $fila['orden_id']),
            ]),
            $vencimientos->take(5)->map(fn ($lote) => [
                'lotes', 'Lote por vencer', $lote->nombre.' · '.($lote->codigo ?: 'Lote '.$lote->id)
                    .' · Vence '.CarbonImmutable::parse($lote->vence)->format('d/m'),
                $sedes->get($lote->almacen_id), route('admin.espacio.index', ['sede' => $lote->almacen_id, 'lote' => $lote->id]).'#lote-'.$lote->id,
            ]),
            $recepciones->take(5)->map(fn ($fila) => [
                'recepciones', 'Recepción prevista', $fila['referencia'].' · '.$fila['fecha']->format('d/m').($fila['estimada'] ? ' · fecha estimada' : ''),
                $sedes->get($fila['almacen_id']), route('admin.ordenes.show', $fila['orden_id']),
            ]),
            $conteos->take(5)->map(fn ($conteo) => [
                'conteos', 'Conteo por revisar', 'Conteo #'.$conteo->id, $sedes->get($conteo->almacen_id),
                route('admin.conteos.show', $conteo->id),
            ]),
            $sugerencias->filter(fn ($fila) => filled($fila['traslado'] ?? null))->take(5)->map(fn ($fila) => [
                'traslados', 'Traslado sugerido', $fila['producto'].' · '.$fila['traslado']['cantidad'].' u. desde '.$fila['traslado']['almacen'],
                $sedes->get($fila['almacen_id']), route('admin.reposicion.index', ['almacen_id' => $fila['almacen_id']]),
            ]),
        ])->filter(fn (Collection $grupo) => $grupo->isNotEmpty());
        $principales = $pendientes->map(fn ($grupo) => $grupo->first());
        $restantes = $pendientes->flatMap(fn ($grupo) => $grupo->slice(1)->values());

        return [
            'tarjetas' => $tarjetas,
            'pendientes' => $principales->concat($restantes)->take(5)->values(),
            'ocupacion' => $verEspacio ? $this->ocupacion($sedes, $sede) : null,
        ];
    }

    private function ocupacion(Collection $sedes, ?int $sede): Collection
    {
        $zonas = DB::table('zonas_almacen')->whereIn('almacen_id', $sedes->keys())
            ->where('en_servicio', true)->orderBy('nombre')->get();
        $ocupadas = DB::table('lotes_almacen')->whereIn('zona_id', $zonas->pluck('id'))->where('cantidad', '>', 0)
            ->get(['zona_id', 'cantidad', 'unidades_por_posicion'])->groupBy('zona_id')
            ->map(fn (Collection $lotes) => $lotes->sum(fn ($lote) => (int) ceil($lote->cantidad / $lote->unidades_por_posicion)));
        $reservadas = DB::table('reservas_zona')->whereIn('zona_id', $zonas->pluck('id'))->whereNull('liberada_en')
            ->groupBy('zona_id')->selectRaw('zona_id, SUM(posiciones) as total')->pluck('total', 'zona_id');
        $grupos = $zonas->groupBy($sede ? 'id' : 'almacen_id');

        $filas = $grupos->map(function (Collection $grupo) use ($sedes, $sede, $ocupadas, $reservadas) {
            $zona = $grupo->first();
            $capacidad = $grupo->sum('capacidad');
            $espacioOcupado = $grupo->sum(fn ($fila) => $ocupadas->get($fila->id, 0));
            $espacioReservado = $grupo->sum(fn ($fila) => $reservadas->get($fila->id, 0));

            return [
                'nombre' => $sede ? $zona->nombre : $sedes->get($zona->almacen_id),
                'capacidad' => $capacidad, 'ocupadas' => $espacioOcupado, 'reservadas' => $espacioReservado,
                'libres' => max(0, $capacidad - $espacioOcupado - $espacioReservado),
                'href' => route('admin.espacio.index', ['sede' => $zona->almacen_id]).($sede ? '#zona-'.$zona->id : '#zonas'),
            ];
        });
        if (!$sede) {
            foreach ($sedes->diffKeys($grupos) as $id => $nombre) {
                $filas->push([
                    'nombre' => $nombre, 'capacidad' => 0,
                    'href' => route('admin.espacio.index', ['sede' => $id]).'#zonas',
                ]);
            }
        }

        return $filas->sortBy('nombre')->values();
    }
}
