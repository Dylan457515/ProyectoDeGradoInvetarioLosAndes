<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Almacenes;
use App\Models\Categorias;
use App\Models\Compras;
use App\Models\Productos;
use App\Models\Proveedores;
use App\Services\DemandaPredictorService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    // Vista principal del dashboard
    public function index(DemandaPredictorService $predictor)
    {
        $user = Auth::user();
        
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

        $stats = [
            'productos' => Productos::count(),
            'categorias' => Categorias::count(),
            'proveedores' => Proveedores::count(),
            'compras_total' => $comprasQuery->sum('total'),
            'ventas_total' => $ventasQuery->sum('total'),
        ];

        $recent_purchases_query = Compras::with(['Proveedores', 'Almacenes'])->orderBy('id', 'desc');
        if ($sucursalId) {
            $recent_purchases_query->where('almacen_id', $sucursalId);
        }
        $recent_purchases = $recent_purchases_query->take(5)->get();

        $ai_projections = $predictor->predecirDemandaProximosMeses($sucursalId);

        $sucursalActual = $sucursalId ? Almacenes::find($sucursalId) : null;

        return view('admin.dashboard', compact('stats', 'recent_purchases', 'ai_projections', 'sucursalActual'));
    }
}
