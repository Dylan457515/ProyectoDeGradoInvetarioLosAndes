<?php

namespace App\Services;

use Illuminate\Support\Str;

class NavegacionModulos
{
    public const GRUPOS = [
        'catalogos' => ['Catálogos', 'fa-solid fa-list', [
            'admin.categorias.*', 'admin.productos.*', 'admin.identidades.*',
        ]],
        'inventario' => ['Inventario y almacenes', 'fa-solid fa-warehouse', [
            'admin.inventarios.*', 'admin.conteos.*', 'admin.almacenes.*', 'admin.espacio.*', 'admin.transferencias.*',
        ]],
        'compras' => ['Compras y reposición', 'fa-solid fa-cart-shopping', [
            'admin.proveedores.*', 'admin.compras.*', 'admin.ordenes.*', 'admin.reposicion.*',
        ]],
        'ventas' => ['Ventas y caja', 'fa-solid fa-cash-register', [
            'admin.clientes.*', 'admin.ventas.*', 'admin.caja.*',
        ]],
        'seguimiento' => ['Seguimiento', 'fa-solid fa-chart-column', [
            'admin.reportes.semanal', 'admin.reportes.semanal.*', 'admin.auditoria.*',
        ]],
        'administracion' => ['Administración', 'fa-solid fa-user-gear', [
            'admin.usuarios.*', 'admin.configuracion.*',
        ]],
    ];

    public static function grupoPara(?string $ruta, ?string $tipo = null): ?string
    {
        if ($ruta === null) {
            return null;
        }

        if (Str::is('admin.reversiones.*', $ruta) && in_array($tipo, ['compras', 'ventas'], true)) {
            return $tipo;
        }

        foreach (self::GRUPOS as $clave => [, , $rutas]) {
            if (Str::is($rutas, $ruta)) {
                return $clave;
            }
        }

        return null;
    }

    public static function agruparRuta(array $breadcrumbs, ?string $ruta, ?string $tipo = null): array
    {
        $grupo = self::grupoPara($ruta, $tipo);

        if ($breadcrumbs === [] || $grupo === null) {
            return $breadcrumbs;
        }

        if ($breadcrumbs[0]['name'] === 'Inicio') {
            array_shift($breadcrumbs);
        }

        return [
            ['name' => 'Inicio', 'href' => route('admin.dashboard')],
            ['name' => self::GRUPOS[$grupo][0]],
            ...$breadcrumbs,
        ];
    }
}
