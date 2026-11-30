<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\ConteoInventarioController;
use App\Http\Controllers\Api\InventarioController;
use App\Http\Middleware\ContextoAuditoria;
use App\Http\Middleware\TokenInventario;
use App\Http\Middleware\CuentaApiActiva;
use App\Http\Middleware\ModuloDisponible;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware(['auth:sanctum', CuentaApiActiva::class, 'can:usar-api-inventario',
    TokenInventario::class.':inventario:leer', ModuloDisponible::class])->name('api.inventario.usuario');

Route::prefix('v1')->name('api.inventario.')
    ->middleware(['auth:sanctum', CuentaApiActiva::class, 'throttle:inventario-api', 'can:usar-api-inventario', ModuloDisponible::class])->group(function () {
    Route::middleware(TokenInventario::class.':inventario:leer')->controller(InventarioController::class)->group(function () {
        Route::get('almacenes', 'almacenes')->name('almacenes');
        Route::get('existencias', 'existencias')->name('existencias');
        Route::get('productos/{sku}', 'producto')->name('producto');
    });
    Route::post('conteos', [ConteoInventarioController::class, 'store'])
        ->middleware([TokenInventario::class.':conteos:registrar', 'can:api-registrar-conteos', ContextoAuditoria::class])->name('conteos');
});
