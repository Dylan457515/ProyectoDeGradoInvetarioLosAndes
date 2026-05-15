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

// Reportes
Route::get('inventario', [InventarioReporteController::class, 'index'])->name('inventarios.index');
