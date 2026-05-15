<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Categorias;
use App\Models\Compras;
use App\Models\Productos;
use App\Models\Proveedores;
use App\Services\DemandaPredictorService;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    // Vista principal del dashboard
    public function index(DemandaPredictorService $predictor)
    {
        $stats = [
            'productos' => Productos::count(),
            'categorias' => Categorias::count(),
            'proveedores' => Proveedores::count(),
            'compras_total' => Compras::sum('total'),
            'ventas_total' => DB::table('ventas')->sum('total'),
        ];

        $recent_purchases = Compras::with(['Proveedores', 'Almacenes'])
            ->orderBy('id', 'desc')
            ->take(5)
            ->get();

        $ai_projections = $predictor->predecirDemandaProximosMeses();

        return view('admin.dashboard', compact('stats', 'recent_purchases', 'ai_projections'));
    }
}
