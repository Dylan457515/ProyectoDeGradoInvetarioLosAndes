<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\CategoriaController;
use App\Http\Controllers\Admin\CatalogoController;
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
use App\Http\Controllers\Admin\ReporteController;
use App\Http\Middleware\ConfirmarAccionSensible;
use App\Http\Controllers\Admin\ConteoInventarioController;
use App\Http\Controllers\Admin\OrdenCompraController;
use App\Http\Controllers\Admin\ReversionController;
use App\Http\Controllers\Admin\IntegracionController;
use App\Http\Controllers\Admin\ModulosController;
use App\Http\Controllers\Admin\ReposicionController;
use App\Http\Controllers\Admin\ResumenSemanalController;
use App\Http\Controllers\Admin\CredencialesController;
use App\Http\Controllers\Admin\CorreoSalienteController;
use App\Http\Controllers\Admin\AvisosController;
use App\Http\Controllers\Admin\UsuarioController;
use App\Http\Controllers\Admin\UbicacionAlmacenController;
use App\Http\Controllers\Admin\EspacioAlmacenController;
use Illuminate\Support\Facades\Route;

// Dashboard
Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
Route::post('avisos/leer-todos', [AvisosController::class, 'leerTodos'])->name('avisos.leer-todos');
Route::post('avisos/{id}/abrir', [AvisosController::class, 'abrir'])->whereUuid('id')->name('avisos.abrir');
Route::get('reposicion', [ReposicionController::class, 'index'])
    ->middleware('can:consultar-reposicion')->name('reposicion.index');
Route::controller(IntegracionController::class)->middleware('can:usar-api-inventario')->group(function () {
    Route::get('integraciones', 'index')->name('integraciones.index');
    Route::middleware(ConfirmarAccionSensible::class.':admin.integraciones.index')->group(function () {
        Route::get('integraciones/confirmar', fn () => to_route('admin.integraciones.index'))->name('integraciones.confirmar');
        Route::post('integraciones', 'store')->name('integraciones.store');
        Route::delete('integraciones/{id}', 'destroy')->whereNumber('id')->name('integraciones.destroy');
    });
});
Route::post('usuarios/{usuario}/desbloquear', [UsuarioController::class, 'desbloquear'])
    ->middleware(['can:administrar-usuarios', ConfirmarAccionSensible::class.':admin.usuarios.index'])
    ->name('usuarios.desbloquear');
Route::resource('usuarios', UsuarioController::class)
    ->except(['show', 'destroy'])->middleware('can:administrar-usuarios')
    ->middlewareFor(['create', 'store'], ConfirmarAccionSensible::class.':admin.usuarios.create')
    ->middlewareFor(['edit', 'update'], ConfirmarAccionSensible::class.':admin.usuarios.edit')
    ->parameters(['usuarios' => 'usuario']);

// Mantenimientos
Route::controller(EspacioAlmacenController::class)->prefix('espacio')->name('espacio.')
    ->middleware('can:mover-inventario')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/{almacen}/zonas', 'zona')->middleware('can:gestionar-catalogos')->name('zonas');
        Route::post('/{almacen}/reglas', 'regla')->middleware('can:gestionar-catalogos')->name('reglas');
        Route::post('/{almacen}/ubicar', 'ubicar')->name('ubicar');
        Route::post('/{almacen}/reservar', 'reservar')->name('reservar');
        Route::post('/{almacen}/reservas/{reserva}/liberar', 'liberar')->whereNumber('reserva')->name('liberar');
    });
Route::controller(UbicacionAlmacenController::class)->prefix('almacenes/ubicacion')
    ->middleware(['can:gestionar-catalogos', 'throttle:12,1'])->group(function () {
        Route::get('buscar', 'buscar')->name('almacenes.ubicacion.buscar');
        Route::get('direccion', 'direccion')->name('almacenes.ubicacion.direccion');
    });
Route::patch('catalogos/{catalogo}/{id}/archivo', [CatalogoController::class, 'cambiarArchivo'])
    ->whereNumber('id')->middleware('can:gestionar-catalogos')->name('catalogos.archivo');
Route::resource('categorias', CategoriaController::class)->except(['show', 'destroy'])->middlewareFor(['create', 'store', 'edit', 'update'], 'can:gestionar-catalogos');
Route::resource('productos', ProductoController::class)->except(['show', 'destroy'])->middlewareFor(['create', 'store', 'edit', 'update'], 'can:gestionar-catalogos');
Route::resource('almacenes', AlmacenController::class)->except(['show', 'destroy'])->middlewareFor(['create', 'store', 'edit', 'update'], 'can:gestionar-catalogos');
Route::resource('identidades', IdentidadController::class)->except(['show', 'destroy'])->middlewareFor(['create', 'store', 'edit', 'update'], 'can:gestionar-catalogos');
Route::resource('proveedores', ProveedorController::class)->except(['show', 'destroy'])
    ->middlewareFor('index', 'can:consultar-compras')
    ->middlewareFor(['create', 'store', 'edit', 'update'], 'can:gestionar-catalogos');
Route::resource('clientes', ClienteController::class)->except(['show', 'destroy'])
    ->middlewareFor('index', 'can:consultar-ventas')
    ->middlewareFor(['create', 'store', 'edit', 'update'], 'can:gestionar-catalogos');

// Movimientos
Route::resource('compras', CompraController::class)->only(['index', 'create', 'show'])
    ->middleware('can:consultar-compras')->middlewareFor('create', 'can:registrar-compras');
Route::resource('ventas', VentaController::class)->only(['index', 'create', 'show'])
    ->middleware('can:consultar-ventas')->middlewareFor('create', 'can:registrar-ventas');
Route::get('ventas/{venta}/ticket', [VentaController::class, 'ticket'])->middleware('can:consultar-ventas')->name('ventas.ticket');
Route::resource('transferencias', \App\Http\Controllers\Admin\TransferenciaController::class)->only(['index', 'create', 'show'])
    ->middleware('can:consultar-transferencias')->middlewareFor('create', 'can:mover-inventario');
Route::get('caja', [\App\Http\Controllers\Admin\CajaController::class, 'index'])->middleware('can:operar-caja')->name('caja.index');

Route::controller(ConteoInventarioController::class)->middleware('can:mover-inventario')->group(function () {
    Route::get('conteos', 'index')->name('conteos.index');
    Route::post('conteos', 'store')->name('conteos.store');
    Route::get('conteos/{conteo}', 'show')->name('conteos.show');
    Route::get('conteos/{conteo}/confirmar', fn (string $conteo) => to_route('admin.conteos.show', $conteo))
        ->middleware(['can:gestionar-catalogos', ConfirmarAccionSensible::class.':admin.conteos.show'])->name('conteos.confirmar');
    Route::post('conteos/{conteo}/resolver', 'resolver')->middleware(['can:gestionar-catalogos', ConfirmarAccionSensible::class.':admin.conteos.show'])->name('conteos.resolver');
});
Route::controller(OrdenCompraController::class)->middleware('can:registrar-compras')->group(function () {
    Route::get('ordenes-compra', 'index')->name('ordenes.index');
    Route::post('ordenes-compra', 'store')->name('ordenes.store');
    Route::get('ordenes-compra/{orden}', 'show')->name('ordenes.show');
    Route::post('ordenes-compra/{orden}/recibir', 'recibir')->name('ordenes.recibir');
    Route::post('ordenes-compra/{orden}/cancelar', 'cancelar')->name('ordenes.cancelar');
    Route::post('ordenes-compra/{orden}/seguimiento', 'redactar')
        ->middleware('throttle:8,1,redaccion-operativa:')->name('ordenes.seguimiento');
});
Route::controller(ReversionController::class)->prefix('reversiones/{tipo}/{id}')->where(['tipo' => 'ventas|compras', 'id' => '[0-9]{1,18}'])->group(function () {
    Route::get('/', 'show')->name('reversiones.show');
    Route::get('/confirmar', fn (string $tipo, string $id) => to_route('admin.reversiones.show', compact('tipo', 'id')))
        ->middleware(ConfirmarAccionSensible::class.':admin.reversiones.show')->name('reversiones.confirmar');
    Route::post('/', 'store')->middleware(ConfirmarAccionSensible::class.':admin.reversiones.show')->name('reversiones.store');
});

// Reportes
Route::controller(ResumenSemanalController::class)->middleware('can:gestionar-catalogos')->group(function () {
    Route::get('reportes/semanal', 'index')->name('reportes.semanal');
    Route::post('reportes/semanal/redactar', 'redactar')
        ->middleware('throttle:8,1,redaccion-operativa:')->name('reportes.semanal.redactar');
});
Route::get('inventario', [InventarioReporteController::class, 'index'])->name('inventarios.index');
Route::get('inventario/kardex', [InventarioReporteController::class, 'kardex'])->name('inventarios.kardex');
Route::get('reportes/{reporte}', [ReporteController::class, 'indice'])
    ->whereIn('reporte', ['existencias', 'kardex', 'compras', 'ventas'])->name('reportes.indice');
Route::get('ventas/{venta}/reportes', [ReporteController::class, 'venta'])->middleware('can:consultar-ventas')->name('reportes.venta');
Route::get('compras/{compra}/reportes', [ReporteController::class, 'compra'])->middleware('can:consultar-compras')->name('reportes.compra');
Route::controller(AuditoriaController::class)->prefix('auditoria')->name('auditoria.')
    ->middleware('can:consultar-auditoria')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/historial/{documento}/{registro}', 'historial')->whereNumber('registro')->name('historial');
        Route::post('/exportar', 'exportar')->middleware([
            ConfirmarAccionSensible::class.':admin.auditoria.index', 'throttle:10,1,auditoria-exportar:',
        ])->name('exportar');
    });

// Parametrización Zero-Code y Ajustes
Route::get('apariencia.css', [ConfiguracionController::class, 'estilosPanel'])->name('apariencia.estilos');
Route::middleware('can:administrar-ajustes')->group(function () {
    Route::get('configuracion', [ConfiguracionController::class, 'index'])->name('configuracion.index');
    Route::post('configuracion/bases-de-datos/verificar', [ConfiguracionController::class, 'verificarBases'])
        ->middleware('throttle:10,1,verificar-bases:')->name('configuracion.bases.verificar');
    Route::put('configuracion', [ConfiguracionController::class, 'update'])->name('configuracion.update');
    Route::put('configuracion/apariencia', [ConfiguracionController::class, 'apariencia'])->name('configuracion.apariencia');
    Route::get('configuracion/logo-original', [ConfiguracionController::class, 'original'])->name('configuracion.logo-original');
    Route::put('configuracion/logo', [ConfiguracionController::class, 'seleccionarLogo'])->name('configuracion.logo.seleccionar');
    Route::put('configuracion/factor/{factor}', [ConfiguracionController::class, 'factor'])->name('configuracion.factor');
    Route::controller(CorreoSalienteController::class)->prefix('configuracion/correo')->name('configuracion.correo.')
        ->middleware(ConfirmarAccionSensible::class.':admin.configuracion.correo.index')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::put('/', 'guardar')->name('guardar');
            Route::post('/probar', 'probar')->middleware('throttle:5,1,correo-prueba:')->name('probar');
        });
    Route::get('configuracion/credenciales/confirmar', [CredencialesController::class, 'confirmar'])
        ->name('configuracion.credenciales.confirmar');
    Route::post('configuracion/credenciales/confirmar', [CredencialesController::class, 'validarConfirmacion'])
        ->middleware('throttle:confirmacion-sensible')->name('configuracion.credenciales.confirmar.store');
    Route::controller(CredencialesController::class)->prefix('configuracion/credenciales')->name('configuracion.credenciales.')
        ->middleware(ConfirmarAccionSensible::class.':admin.configuracion.credenciales.index')
        ->where(['servicio' => 'gemini|google|captcha|inventario'])->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/gemini/probar', 'probarGemini')->middleware('throttle:5,1,gemini-prueba:')
                ->name('gemini.probar');
            Route::patch('/gemini/clave', 'reemplazarClaveGemini')->name('gemini.clave');
            Route::put('/{servicio}', 'update')->name('update');
            Route::delete('/{servicio}', 'restablecer')->name('restablecer');
        });
    Route::controller(ModulosController::class)->prefix('configuracion/modulos')->name('configuracion.modulos.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::middleware(ConfirmarAccionSensible::class.':admin.configuracion.modulos.index')->group(function () {
            Route::get('/confirmar', fn () => to_route('admin.configuracion.modulos.index'))->name('confirmar');
            Route::put('/', 'update')->name('update');
            Route::post('/restablecer', 'restablecer')->name('restablecer');
        });
    });
    Route::middleware(ConfirmarAccionSensible::class.':admin.configuracion.index')->group(function () {
        Route::get('configuracion/confirmar', fn () => redirect(route('admin.configuracion.index').'#seguridad'))
            ->name('configuracion.confirmar');
        Route::put('configuracion/seguridad', [ConfiguracionController::class, 'seguridad'])->name('configuracion.seguridad');
        Route::post('configuracion/restablecer', [ConfiguracionController::class, 'restablecer'])->name('configuracion.restablecer');
    });
});

// Contexto Multi-Sucursal
Route::post('cambiar-sucursal', function (\Illuminate\Http\Request $request) {
    $request->validate(['sucursal_id' => 'nullable|exists:almacenes,id,archivado_en,NULL']);
    abort_if($request->user()->limiteAlmacen() !== null, 403);
    session(['sucursal_activa_id' => $request->filled('sucursal_id') ? $request->integer('sucursal_id') : null]);
    return back();
})->name('sucursal.cambiar');
