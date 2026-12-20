<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Almacenes;
use App\Models\Categorias;
use App\Models\Compras;
use App\Models\Productos;
use App\Models\Proveedores;
use App\Models\Reversion;
use App\Models\Ventas;
use App\Services\DemandaPredictorService;
use App\Services\Kardex;
use App\Services\Modulos;
use App\Services\ReposicionInventario;
use App\Services\ResumenInicio;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    // Vista principal del dashboard
    public function index(DemandaPredictorService $predictor, Kardex $kardex, Modulos $modulos,
        ReposicionInventario $reposicion, ResumenInicio $resumen)
    {
        $user = Auth::user();
        $mostrarCompras = $modulos->visible('compras') && $user->can('consultar-compras');
        $mostrarVentas = $modulos->visible('ventas') && $user->can('consultar-ventas');
        $mostrarPronostico = $modulos->visible('pronostico')
            && ($user->can('consultar-reposicion') || $user->can('consultar-auditoria'));
        
        // Determinar contexto de sucursal
        $sucursalId = session('sucursal_activa_id');
        if (!$user->isSuperAdmin() && $user->almacen_id) {
            $sucursalId = $user->almacen_id;
        }

        $comprasQuery = Compras::query();
        $ventasQuery = DB::table('ventas');

        if ($sucursalId) {
            $comprasQuery->where('almacen_id', $sucursalId);
            $ventasQuery->where('almacen_id', $sucursalId);
        }

        $saldos = $kardex->existencias($sucursalId)->get();
        $alertas = $saldos->filter(fn ($saldo) => $saldo->cantidad <= $saldo->stock_minimo)->sortBy('cantidad')->values();
        $inicioMes = now()->startOfMonth();
        $reversionesMes = Reversion::query()
            ->when($sucursalId, fn ($query) => $query->where('almacen_id', $sucursalId))
            ->whereBetween('created_at', [$inicioMes, now()])
            ->selectRaw('documento_type, SUM(total) AS importe')
            ->groupBy('documento_type')->pluck('importe', 'documento_type');
        $stats = [
            'productos' => Productos::count(),
            'categorias' => Categorias::count(),
            'proveedores' => Proveedores::count(),
            'compras_total' => $mostrarCompras ? $comprasQuery->whereBetween('fecha', [$inicioMes, now()])->sum('total') - $reversionesMes->get((new Compras)->getMorphClass(), 0) : null,
            'ventas_total' => $mostrarVentas ? $ventasQuery->whereBetween('fecha', [$inicioMes, now()])->sum('total') - $reversionesMes->get((new Ventas)->getMorphClass(), 0) : null,
            'valor_stock' => $saldos->sum('valor'),
        ];
        $rotacion = $mostrarVentas ? DB::table('inventarios as i')->join('productos as p', 'p.id', '=', 'i.producto_id')
            ->join('categorias as c', 'c.id', '=', 'p.categoria_id')
            ->where('i.inventariable_type', (new Ventas)->getMorphClass())
            ->where('i.created_at', '>=', now()->subDays(30))
            ->when($sucursalId, fn ($query) => $query->where('i.almacen_id', $sucursalId))
            ->selectRaw('c.nombre AS categoria, SUM(i.cantidad_salida) AS unidades')
            ->groupBy('c.id', 'c.nombre')->orderByDesc('unidades')->get() : collect();

        $recent_purchases_query = Compras::with(['Proveedores', 'Almacenes'])->orderByDesc('fecha')->orderByDesc('id');
        if ($sucursalId) {
            $recent_purchases_query->where('almacen_id', $sucursalId);
        }
        $recent_purchases = $mostrarCompras ? $recent_purchases_query->take(5)->get() : collect();

        $sucursalActual = $sucursalId ? Almacenes::find($sucursalId) : null;
        $puedeConsultarReposicion = $reposicion->disponible() && $user->can('consultar-reposicion');
        $puedeTrasladar = $modulos->visible('transferencias') && $user->can('mover-inventario') && $user->limiteAlmacen() === null;
        $sugerencias = $puedeConsultarReposicion ? $reposicion->calcular($sucursalId, $puedeTrasladar) : collect();
        $operativas = $sucursalActual ? $sugerencias->keyBy('id') : collect();
        $productosEnRiesgo = $sugerencias->where('riesgo', true)->pluck('id')->flip();
        $ai_projections = array_map(function (array $serie) use ($operativas, $productosEnRiesgo) {
            $reposicion = $operativas->get($serie['id']);
            $serie['en_riesgo'] = $productosEnRiesgo->has($serie['id']);
            $serie['reposicion'] = $reposicion ? array_intersect_key($reposicion, array_flip([
                'stock', 'compras_pendientes', 'reposicion', 'dias_cobertura', 'fecha_agotamiento', 'meses',
            ])) : null;

            return $serie;
        }, $mostrarPronostico ? $predictor->pronosticoParaPanel($sucursalId) : []);
        $productosIniciales = collect($ai_projections)->where('meses_con_ventas', '>', 0)
            ->sortBy([
                fn (array $a, array $b) => $b['en_riesgo'] <=> $a['en_riesgo'],
                fn (array $a, array $b) => array_sum(array_slice($b['historico'], -3)) <=> array_sum(array_slice($a['historico'], -3)),
            ])->take(3)->pluck('id')->values()->all();
        $resumenInicio = $resumen->obtener($user, $sucursalId, $sugerencias, $puedeConsultarReposicion);
        $totalRiesgos = $sugerencias->where('riesgo', true)->count();
        return view('admin.dashboard', compact('stats', 'recent_purchases', 'ai_projections', 'sucursalActual',
            'alertas', 'rotacion', 'modulos', 'mostrarCompras', 'mostrarVentas', 'mostrarPronostico',
            'resumenInicio', 'productosIniciales', 'puedeConsultarReposicion', 'totalRiesgos'));
    }
}
