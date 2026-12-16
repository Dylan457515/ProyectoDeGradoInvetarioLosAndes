<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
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
        $exceptions->render(function (HttpExceptionInterface $error, Request $request) {
            if ($error->getStatusCode() === 419 && $request->routeIs('login.store') && !$request->expectsJson()) {
                return to_route('login')->with('aviso_sesion',
                    'La página de acceso caducó. Vuelve a ingresar tu correo y contraseña.');
            }

            if ($error->getStatusCode() === 403 && $request->isMethod('GET')
                && $request->routeIs('admin.*') && !$request->routeIs('admin.dashboard')
                && $request->user() && !$request->expectsJson()
                && $request->header('Sec-Fetch-Mode') === 'navigate') {
                return to_route('admin.dashboard')->with('aviso_acceso',
                    'Esta sección no está disponible para tu cuenta. Puedes abrir las secciones de tu menú.');
            }

            return null;
        });
    })->create();
