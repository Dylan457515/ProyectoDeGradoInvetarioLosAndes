<?php

namespace App\Services;

use App\Models\Almacenes;
use App\Models\Categorias;
use App\Models\Clientes;
use App\Models\Compras;
use App\Models\ConteoInventario;
use App\Models\Cotizaciones;
use App\Models\DetallesProducto;
use App\Models\Identidades;
use App\Models\Inventarios;
use App\Models\Movimientos;
use App\Models\OrdenesCompra;
use App\Models\Productos;
use App\Models\Proveedores;
use App\Models\Razones;
use App\Models\Reversion;
use App\Models\Transferencias;
use App\Models\User;
use App\Models\Ventas;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Str;

class ReferenciasAuditoria
{
    private const DIRECTAS = [
        'categoria_id' => ['Categoría', Categorias::class],
        'categoria_padre_id' => ['Categoría superior', Categorias::class],
        'almacen_id' => ['Almacén', Almacenes::class],
        'almacen_origen_id' => ['Almacén de origen', Almacenes::class],
        'almacen_destino_id' => ['Almacén de destino', Almacenes::class],
        'producto_id' => ['Producto', Productos::class],
        'proveedor_id' => ['Proveedor', Proveedores::class],
        'cliente_id' => ['Cliente', Clientes::class],
        'identidad_id' => ['Tipo de documento', Identidades::class],
        'user_id' => ['Usuario', User::class],
        'resuelto_por' => ['Resuelto por', User::class],
        'orden_id' => ['Orden de compra', OrdenesCompra::class],
        'orden_compra_id' => ['Orden de compra', OrdenesCompra::class],
        'cotizaciones_id' => ['Cotización', Cotizaciones::class],
        'razon_id' => ['Motivo de movimiento', Razones::class],
        'conteo_id' => ['Conteo físico', ConteoInventario::class],
        'saldo_id' => ['Saldo de inventario', Inventarios::class],
        'reversion_id' => ['Devolución o anulación', Reversion::class],
        'detalle_id' => ['Partida de comprobante', DetallesProducto::class],
        'venta_inicial_id' => ['Venta inicial', Ventas::class],
        'reversion_inicial_id' => ['Devolución o anulación inicial', Reversion::class],
    ];

    private const MORFICAS = [
        'documento_id' => ['Comprobante', 'documento_type'],
        'inventariable_id' => ['Documento de inventario', 'inventariable_type'],
        'detalles_id' => ['Comprobante de la partida', 'detalles_type'],
        'imagenable_id' => ['Registro asociado a la imagen', 'imagenable_type'],
    ];

    private const TIPOS = [
        'documento_type' => 'Tipo de comprobante',
        'inventariable_type' => 'Tipo de documento de inventario',
        'detalles_type' => 'Tipo de comprobante de la partida',
        'imagenable_type' => 'Tipo de registro asociado a la imagen',
    ];

    private const MODELOS = [
        Categorias::class => ['Categoría', ['nombre']],
        Almacenes::class => ['Almacén', ['nombre']],
        Productos::class => ['Producto', ['nombre']],
        Proveedores::class => ['Proveedor', ['nombre']],
        Clientes::class => ['Cliente', ['nombre']],
        Identidades::class => ['Documento de identidad', ['nombre']],
        User::class => ['Usuario', ['name']],
        Razones::class => ['Motivo de movimiento', ['nombre']],
        Compras::class => ['Compra', ['serie', 'correlativo']],
        Ventas::class => ['Venta', ['serie', 'correlativo']],
        OrdenesCompra::class => ['Orden de compra', ['serie', 'correlativo']],
        Transferencias::class => ['Transferencia', ['serie', 'correlativo']],
        Cotizaciones::class => ['Cotización', ['serie', 'correlativo']],
        Movimientos::class => ['Movimiento', ['serie', 'correlativo']],
        ConteoInventario::class => ['Conteo físico', ['motivo']],
        Inventarios::class => ['Movimiento de inventario', ['detalle']],
        Reversion::class => ['Devolución o anulación', ['tipo']],
        DetallesProducto::class => ['Partida de comprobante', ['producto_id']],
    ];

    public static function etiqueta(string $campo): ?string
    {
        return self::DIRECTAS[$campo][0] ?? self::MORFICAS[$campo][0] ?? self::TIPOS[$campo] ?? null;
    }

    public static function campoTipo(string $campo): ?string
    {
        return self::MORFICAS[$campo][1] ?? null;
    }

    public static function valores(array $cambios, array $antes, array $despues): array
    {
        $referencias = $ids = $valores = [];
        foreach (array_intersect_key($cambios, self::DIRECTAS + self::MORFICAS + self::TIPOS) as $campo => $par) {
            foreach ([$antes, $despues] as $lado => $datos) {
                $valor = $par[$lado];
                if (isset(self::TIPOS[$campo])) {
                    $modelo = self::modelo($valor);
                    $valores[$campo][$lado] = self::MODELOS[$modelo][0] ?? null;
                    continue;
                }
                if (!(is_int($valor) || is_string($valor)) || !ctype_digit((string) $valor)) {
                    continue;
                }

                $tipo = self::campoTipo($campo);
                $modelo = $tipo ? self::modelo($datos[$tipo] ?? null) : self::DIRECTAS[$campo][1];
                $referencias[$campo][$lado] = [$modelo, $valor];
                if ($modelo) {
                    $ids[$modelo][] = $valor;
                }
            }
        }

        $nombres = [];
        foreach ($ids as $modelo => $grupo) {
            [, $columnas] = self::MODELOS[$modelo];
            $consulta = $modelo::query()->whereKey(array_unique($grupo));
            if ($modelo === DetallesProducto::class) {
                $consulta->with('producto:id,nombre');
            }
            foreach ($consulta->get(['id', ...$columnas]) as $registro) {
                $nombres[$modelo][$registro->getKey()] = self::nombre($registro, $columnas);
            }
        }

        foreach ($referencias as $campo => $lados) {
            foreach ($lados as $lado => [$modelo, $id]) {
                $nombre = $nombres[$modelo][$id] ?? null;
                $etiqueta = self::MODELOS[$modelo][0] ?? self::etiqueta($campo);
                $valores[$campo][$lado] = filled($nombre) ? "{$nombre} (#{$id})" : "{$etiqueta} #{$id}";
            }
        }

        return $valores;
    }

    private static function modelo(mixed $tipo): ?string
    {
        if (!is_string($tipo)) {
            return null;
        }

        $modelo = Relation::getMorphedModel($tipo) ?? $tipo;

        return isset(self::MODELOS[$modelo]) ? $modelo : null;
    }

    private static function nombre(Model $registro, array $columnas): ?string
    {
        if ($columnas === ['serie', 'correlativo']) {
            return "{$registro->serie}-{$registro->correlativo}";
        }

        return match (true) {
            $registro instanceof DetallesProducto => $registro->producto?->nombre,
            $registro instanceof Reversion => $registro->tipo === 'anulacion' ? 'Anulación' : 'Devolución',
            $registro instanceof ConteoInventario => Str::limit($registro->motivo, 80),
            default => $registro->{$columnas[0]},
        };
    }
}
