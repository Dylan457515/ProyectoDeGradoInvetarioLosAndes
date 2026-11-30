<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\CategoriaController;
use App\Http\Controllers\Admin\ProductoController;
use App\Http\Controllers\Admin\AlmacenController;
use App\Http\Controllers\Admin\IdentidadController;
use App\Http\Controllers\Admin\ProveedorController;
use App\Http\Controllers\Admin\ClienteController;
use App\Http\Controllers\Admin\CompraController;
use App\Http\Controllers\Admin\VentaController;
use App\Http\Controllers\Admin\InventarioReporteController;
use App\Http\Controllers\Admin\AuditoriaController;
use App\Http\Controllers\Admin\ConfiguracionController;
use Illuminate\Support\Facades\Route;

// Dashboard
Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

// Mantenimientos
Route::resource('categorias', CategoriaController::class)->except(['show']);
Route::resource('productos', ProductoController::class)->except(['show']);
Route::resource('almacenes', AlmacenController::class)->except(['show']);
Route::resource('identidades', IdentidadController::class)->except(['show']);
Route::resource('proveedores', ProveedorController::class)->except(['show']);
Route::resource('clientes', ClienteController::class)->except(['show']);

// Movimientos
Route::resource('compras', CompraController::class)->only(['index', 'create', 'show']);
Route::resource('ventas', VentaController::class)->only(['index', 'create', 'show']);
Route::get('ventas/{venta}/ticket', [VentaController::class, 'ticket'])->name('ventas.ticket');
Route::resource('transferencias', \App\Http\Controllers\Admin\TransferenciaController::class)->only(['index', 'create', 'show']);
Route::get('caja', [\App\Http\Controllers\Admin\CajaController::class, 'index'])->name('caja.index');

// Reportes
Route::get('inventario', [InventarioReporteController::class, 'index'])->name('inventarios.index');
Route::get('auditoria', [AuditoriaController::class, 'index'])->name('auditoria.index');

// Parametrización Zero-Code y Ajustes
Route::get('configuracion', [ConfiguracionController::class, 'index'])->name('configuracion.index');

// Contexto Multi-Sucursal
Route::post('cambiar-sucursal', function (\Illuminate\Http\Request $request) {
    $request->validate(['sucursal_id' => 'nullable|exists:almacenes,id']);
    session(['sucursal_activa_id' => $request->sucursal_id]);
    return back();
})->name('sucursal.cambiar');

// Asistente Inteligente Gemini
Route::post('asistente/consultar', function (\Illuminate\Http\Request $request, \App\Services\DemandaPredictorService $predictor) {
    $request->validate(['pregunta' => 'required|string|max:500']);
    $respuesta = $predictor->consultarAsistente($request->pregunta, [
        'sucursal_id' => session('sucursal_activa_id'),
        'usuario' => auth()->user()->name,
        'rol' => auth()->user()->nombre_rol,
    ]);
    return response()->json(['respuesta' => $respuesta]);
})->name('asistente.consultar');
