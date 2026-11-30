<?php

namespace App\Http\Middleware;

use App\Services\Modulos;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ModuloDisponible
{
    public function __construct(private Modulos $modulos) {}

    public function handle(Request $request, Closure $next): Response
    {
        $ruta = $request->route()?->getName();
        $principal = $this->modulos->paraRuta($ruta);
        $adicionales = match ($ruta) {
            'admin.reportes.indice' => [match ($request->route('reporte')) {
                'existencias', 'kardex' => 'inventario',
                default => $request->route('reporte'),
            }],
            'admin.reportes.venta' => ['ventas'],
            'admin.reportes.compra' => ['compras'],
            'admin.ventas.ticket' => ['reportes'],
            'api.inventario.conteos' => ['conteos'],
            'api.inventario.existencias' => ['inventario'],
            'api.inventario.producto' => ['productos'],
            'api.inventario.almacenes' => ['almacenes'],
            default => $principal === 'reversiones' ? [$request->route('tipo')] : [],
        };

        foreach (array_filter([$principal, ...$adicionales]) as $modulo) {
            abort_unless($this->modulos->habilitado($modulo), 403, 'Este módulo está desactivado en Ajustes.');
        }

        return $next($request);
    }
}
