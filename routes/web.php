<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\GoogleAccesoController;
use App\Http\Controllers\ConfirmacionSensibleController;

Route::redirect('/', '/admin');
Route::get('/user/confirmacion-sensible/estado', [ConfirmacionSensibleController::class, 'estado'])
    ->middleware('auth')->name('password.confirm.estado');
Route::post('/user/confirm-password/cancelar', [ConfirmacionSensibleController::class, 'cancelar'])
    ->middleware('auth')->name('password.confirm.cancelar');
Route::get('/marca/logo.png', [\App\Http\Controllers\Admin\ConfiguracionController::class, 'logo'])->name('marca.logo');
Route::get('/favicon.ico', [\App\Http\Controllers\Admin\ConfiguracionController::class, 'favicon'])->name('marca.favicon');
Route::controller(GoogleAccesoController::class)->middleware(['guest', 'throttle:12,1'])->group(function () {
    Route::get('/acceso/google', 'iniciar')->name('google.iniciar');
    Route::get('/acceso/google/respuesta', 'volver')->name('google.respuesta');
});

// Route::get('/', function () {
//     return view('welcome');
// });


Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'verified',
])->group(function () {
    Route::get('/dashboard', function () {
        return redirect()->route('admin.dashboard');
    })->name('dashboard');
});
