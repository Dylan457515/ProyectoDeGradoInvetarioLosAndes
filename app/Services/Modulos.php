<?php

namespace App\Services;

use App\Models\ConfiguracionesSistema;
use Illuminate\Support\Str;

class Modulos
{
    public const ESTADOS = [
        'visible' => 'Visible',
        'oculto' => 'Oculto',
        'desactivado' => 'Desactivado',
    ];

    public const CATALOGO = [
        'categorias' => ['Categorías', 'admin.categorias.*'],
        'productos' => ['Productos', 'admin.productos.*'],
        'almacenes' => ['Almacenes', 'admin.almacenes.*', 'admin.espacio.*'],
        'identidades' => ['Identidades', 'admin.identidades.*'],
        'proveedores' => ['Proveedores', 'admin.proveedores.*'],
        'clientes' => ['Clientes', 'admin.clientes.*'],
        'inventario' => ['Stock actual y Kárdex', 'admin.inventarios.*'],
        'conteos' => ['Conteo físico', 'admin.conteos.*'],
        'compras' => ['Compras', 'admin.compras.*'],
        'ordenes' => ['Órdenes de compra', 'admin.ordenes.*'],
        'ventas' => ['Ventas', 'admin.ventas.*'],
        'transferencias' => ['Transferencias', 'admin.transferencias.*'],
        'reversiones' => ['Devoluciones y anulaciones', 'admin.reversiones.*'],
        'caja' => ['Arqueo y caja', 'admin.caja.*'],
        'reportes' => ['Exportaciones e impresión', 'admin.reportes.*'],
        'pronostico' => ['Pronóstico de demanda', 'admin.configuracion.factor', 'admin.reposicion.*'],
        'avisos' => ['Campana de avisos', null],
        'auditoria' => ['Consulta de auditoría', 'admin.auditoria.*'],
        'integraciones' => ['Integraciones API', 'admin.integraciones.*', 'api.inventario.*'],
        'rendimiento' => ['Panel de rendimiento', 'pulse'],
    ];

    private const CLAVE = 'sistema.modulos';
    private ?array $estados = null;

    public function estados(): array
    {
        if ($this->estados === null) {
            $guardados = ConfiguracionesSistema::obtener(self::CLAVE, []);
            $this->estados = array_fill_keys(array_keys(self::CATALOGO), 'visible');
            foreach (array_intersect_key((array) $guardados, self::CATALOGO) as $modulo => $estado) {
                if (is_string($estado) && isset(self::ESTADOS[$estado])) {
                    $this->estados[$modulo] = $estado;
                }
            }
        }

        return $this->estados;
    }

    public function guardar(array $estados): void
    {
        ConfiguracionesSistema::updateOrCreate(['clave' => self::CLAVE, 'almacen_id' => null], [
            'valor' => json_encode(array_filter($estados, fn ($estado) => $estado !== 'visible'), JSON_THROW_ON_ERROR),
            'tipo_dato' => 'json',
            'grupo' => 'sistema',
            'descripcion' => 'Visibilidad y disponibilidad de los módulos',
        ]);
        $this->estados = null;
    }

    public function habilitado(string $modulo): bool
    {
        return ($this->estados()[$modulo] ?? 'visible') !== 'desactivado'
            && ($modulo !== 'ordenes' || $this->habilitado('compras'));
    }

    public function visible(string $modulo): bool
    {
        return $this->habilitado($modulo) && ($this->estados()[$modulo] ?? 'visible') === 'visible';
    }

    public function paraRuta(?string $ruta): ?string
    {
        if (!$ruta) {
            return null;
        }

        foreach (self::CATALOGO as $modulo => $definicion) {
            if (Str::is(array_filter(array_slice($definicion, 1)), $ruta)) {
                return $modulo;
            }
        }

        return null;
    }
}
