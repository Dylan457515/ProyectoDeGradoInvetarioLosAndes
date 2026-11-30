<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ExigirHttps
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!config('control.https_obligatorio') || $request->isSecure()) {
            return $next($request);
        }
        $base = rtrim((string) config('app.url'), '/');
        abort_unless(parse_url($base, PHP_URL_SCHEME) === 'https', 503, 'Configura APP_URL con HTTPS.');
        abort_unless(in_array($request->method(), ['GET', 'HEAD'], true), 400, 'Usa HTTPS para enviar los datos.');

        return redirect()->away($base.$request->getRequestUri(), 308);
    }
}
