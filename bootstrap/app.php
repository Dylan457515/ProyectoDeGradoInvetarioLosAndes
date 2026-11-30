<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use Throwable as Excepcion;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
        then: function(){
            Route::middleware('web', 'auth', \App\Http\Middleware\ModuloDisponible::class)
                ->prefix('admin')
                ->name('admin.')
                ->group(base_path('routes/admin.php'));
        }
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->replace(\Illuminate\Http\Middleware\TrustProxies::class, \App\Http\Middleware\ProxiesConfiables::class);
        $middleware->web(prepend: [\App\Http\Middleware\ExigirHttps::class]);
        $middleware->api(prepend: [\App\Http\Middleware\ExigirHttps::class]);
        $middleware->web(append: [\App\Http\Middleware\UsuarioActivo::class, \App\Http\Middleware\ContextoAuditoria::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['cf-turnstile-response', 'secreto']);
        $exceptions->shouldRenderJsonWhen(fn (Request $request, Excepcion $error) =>
            $request->is('api/*') || $request->expectsJson());
    })->create();
