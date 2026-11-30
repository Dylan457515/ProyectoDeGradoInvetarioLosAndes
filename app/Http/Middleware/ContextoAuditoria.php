<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class ContextoAuditoria
{
    public function handle(Request $request, Closure $next): Response
    {
        if (config('database.default') !== 'mysql' || in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true)) {
            return $next($request);
        }

        DB::statement('SET @audit_user = ?, @audit_warehouse = ?, @audit_origin = ?, @audit_ip = ?, @audit_agent = ?', [
            $request->user()?->id,
            $request->user()?->almacen_id,
            $request->is('api/*') ? 'api_sanctum' : 'aplicacion',
            $request->ip(),
            mb_substr($request->userAgent() ?? '', 0, 255),
        ]);

        try {
            return $next($request);
        } finally {
            DB::statement('SET @audit_user = NULL, @audit_warehouse = NULL, @audit_origin = NULL, @audit_ip = NULL, @audit_agent = NULL');
        }
    }
}
