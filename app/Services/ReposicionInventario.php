<?php

namespace App\Services;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class ReposicionInventario
{
    public function __construct(
        private Kardex $kardex,
        private DemandaPredictorService $predictor,
        private Ajustes $ajustes,
        private Modulos $modulos,
        private PlazosCompra $plazosCompra,
    ) {}

    public function disponible(bool $soloVisible = true): bool
    {
        return $soloVisible
            ? $this->modulos->visible('inventario') && $this->modulos->visible('pronostico')
            : $this->modulos->habilitado('inventario') && $this->modulos->habilitado('pronostico');
    }

    public function almacenPara(User $usuario, ?int $seleccionado): ?int
    {
        return $usuario->limiteAlmacen() ?? $seleccionado;
    }

    public function calcular(?int $almacen, bool $buscarTraslados = false): Collection
    {
        $ajustes = $this->ajustes->valores();
        $hoy = CarbonImmutable::today();
        $saldos = $this->kardex->existencias($buscarTraslados ? null : $almacen)
            ->whereNull('productos.archivado_en')->whereNull('almacenes.archivado_en')->get();
        $alcanceCompras = $buscarTraslados ? null : $almacen;
        $proveedores = $this->modulos->habilitado('ordenes') ? $this->plazosCompra->historico($hoy, $alcanceCompras) : collect();
        $pendientes = $this->modulos->habilitado('ordenes') ? $this->plazosCompra->pendientes($alcanceCompras)
            ->get(['orden.almacen_id', 'orden.proveedor_id', 'orden.fecha', 'orden.fecha_entrega_prevista',
                'linea.producto_id', 'linea.cantidad', 'linea.recibida'])
            ->groupBy(fn ($fila) => $fila->almacen_id.':'.$fila->producto_id) : collect();

        $filas = $saldos->groupBy('almacen_id')->flatMap(function (Collection $filas, int $sede) use ($ajustes, $hoy, $proveedores, $pendientes) {
            $series = collect($this->predictor->pronosticoParaPanel($sede))->keyBy('id');

            return $filas->map(function ($saldo) use ($series, $ajustes, $hoy, $proveedores, $pendientes) {
                $clave = $saldo->almacen_id.':'.$saldo->producto_id;
                $serie = $series->get($saldo->producto_id);
                $meses = $serie['meses_con_ventas'] ?? 0;
                $diario = ($serie['mes_actual'] ?? 0) / $hoy->daysInMonth;
                $stock = (int) $saldo->cantidad;
                $plazos = $proveedores->get($clave, collect());
                $preferido = $plazos->where('muestras', '>=', 3)->sortBy('dias')->first();
                $entrega = $preferido['dias'] ?? (int) $ajustes['reposicion'];
                $diasStock = $diario > 0 ? (int) floor($stock / $diario) : null;
                $horizonte = (int) $ajustes['cobertura'] + $entrega;
                $pedidos = $pendientes->get($clave, collect());
                $recepciones = $pedidos->map(function ($pedido) use ($plazos, $ajustes) {
                    $fecha = $this->plazosCompra->fechaDeLinea($pedido, $plazos, (int) $ajustes['reposicion']);

                    return ['fecha' => $fecha, 'unidades' => (int) $pedido->cantidad - (int) $pedido->recibida];
                })->sortBy('fecha');
                $proyectado = $stock;
                if ($diario > 0) {
                    foreach ($recepciones as $recepcion) {
                        if ($recepcion['fecha']->lt($hoy) || $hoy->diffInDays($recepcion['fecha']) > $diasStock) {
                            continue;
                        }
                        $proyectado += $recepcion['unidades'];
                        $diasStock = (int) floor($proyectado / $diario);
                    }
                }
                $objetivo = max((int) $saldo->stock_minimo, (int) ceil($diario * $horizonte));
                $usable = $meses >= 3 && $diario > 0;
                $riesgo = $usable && ($diasStock <= $entrega || ($stock === 0 && $proyectado === 0));

                return [
                    'id' => (int) $saldo->producto_id, 'producto' => $saldo->producto, 'stock' => $stock,
                    'almacen_id' => (int) $saldo->almacen_id, 'almacen' => $saldo->almacen,
                    'dias_stock' => $usable ? $diasStock : null, 'meses' => $meses, 'riesgo' => $riesgo,
                    'fecha_agotamiento' => $usable && $diasStock <= 365 ? $hoy->addDays($diasStock)->toDateString() : null,
                    'reposicion' => $usable ? max(0, $objetivo - $proyectado) : 0,
                    'compras_pendientes' => $recepciones->sum('unidades'),
                    'pedidos_atrasados' => $recepciones->filter(fn ($fila) => $fila['fecha']->lt($hoy))->count(),
                    'dias_cobertura' => $horizonte, 'entrega' => $entrega, 'proveedor' => $preferido,
                    'excedente' => $usable ? max(0, $stock - $objetivo) : 0,
                ];
            });
        });

        $origenes = $buscarTraslados ? $filas->where('excedente', '>', 0)->groupBy('id') : collect();

        return $filas->when($almacen, fn ($filas) => $filas->where('almacen_id', $almacen))
            ->map(function ($fila) use ($origenes) {
                $origen = $fila['reposicion'] > 0
                    ? $origenes->get($fila['id'], collect())->where('almacen_id', '!=', $fila['almacen_id'])
                        ->sortByDesc('excedente')->first()
                    : null;
                $fila['traslado'] = $origen ? [
                    'almacen_id' => $origen['almacen_id'], 'almacen' => $origen['almacen'],
                    'cantidad' => min($origen['excedente'], $fila['reposicion']),
                ] : null;

                return $fila;
            })->values();
    }
}
