<?php

namespace App\Services;

use App\Models\Compras;
use App\Models\OrdenesCompra;
use App\Models\Reversion;
use App\Models\Ventas;
use Illuminate\Database\Eloquent\Builder;

class HistorialAuditoria
{
    public const DOCUMENTOS = [
        'ventas' => Ventas::class, 'compras' => Compras::class, 'ordenes_compras' => OrdenesCompra::class,
    ];

    public function porComprobante(Builder $consulta, Builder $alcance, string $comprobante): void
    {
        preg_match('/^(.+)-(\d+)$/u', $comprobante, $partes);
        [, $serie, $numero] = $partes;
        $consulta->where(function (Builder $grupos) use ($alcance, $serie, $numero) {
            foreach (self::DOCUMENTOS as $tipo => $modelo) {
                $raices = (clone $alcance)->where('modulo_afectado', $tipo)
                    ->where(fn (Builder $versiones) => $this->versiones($versiones, [
                        'serie' => $serie, 'correlativo' => (int) $numero,
                    ]))
                    ->select('id_registro_afectado');
                $grupos->orWhere(fn (Builder $grupo) => $this->agregar($grupo, $alcance, $tipo, $raices));
            }
        });
    }

    public function agregar(Builder $consulta, Builder $alcance, string $tipo, array|Builder $ids): void
    {
        $consulta->where(function (Builder $grupo) use ($alcance, $tipo, $ids) {
            $grupo->where(fn (Builder $q) => $q->where('modulo_afectado', $tipo)->whereIn('id_registro_afectado', $ids));

            if ($tipo === 'ordenes_compras') {
                $this->enlazar($grupo, 'orden_compra_lineas', ['orden_id' => $ids]);
                $compras = (clone $alcance)->where('modulo_afectado', 'compras')
                    ->where(fn (Builder $q) => $this->versiones($q, ['orden_compra_id' => $ids]))
                    ->select('id_registro_afectado');
                $grupo->orWhere(fn (Builder $q) => $this->agregar($q, $alcance, 'compras', $compras));
                return;
            }

            $morfismo = (new (self::DOCUMENTOS[$tipo]))->getMorphClass();
            $vinculo = ['documento_type' => $morfismo, 'documento_id' => $ids];
            $reversiones = (clone $alcance)->where('modulo_afectado', 'reversiones')
                ->where(fn (Builder $q) => $this->versiones($q, $vinculo))->select('id_registro_afectado');
            $this->enlazar($grupo, 'reversiones', $vinculo);
            $this->enlazar($grupo, 'reversion_lineas', ['reversion_id' => $reversiones]);
            $this->enlazar($grupo, 'detalles_productos', ['detalles_type' => $morfismo, 'detalles_id' => $ids]);
            $this->enlazar($grupo, 'inventarios', ['inventariable_type' => $morfismo, 'inventariable_id' => $ids]);
            $this->enlazar($grupo, 'inventarios', ['inventariable_type' => (new Reversion)->getMorphClass(), 'inventariable_id' => $reversiones]);
        });
    }

    private function enlazar(Builder $grupo, string $modulo, array $campos): void
    {
        $grupo->orWhere(fn (Builder $q) => $q->where('modulo_afectado', $modulo)
            ->where(fn (Builder $q) => $this->versiones($q, $campos)));
    }

    private function versiones(Builder $grupo, array $campos): void
    {
        foreach (['valores_nuevos', 'valores_anteriores'] as $version) {
            $grupo->orWhere(function (Builder $fila) use ($version, $campos) {
                foreach ($campos as $campo => $valor) {
                    $columna = $version.'->'.$campo;
                    if (is_array($valor) || $valor instanceof Builder) {
                        $fila->whereIn($columna, $valor);
                    } else {
                        $fila->where($columna, $valor);
                    }
                }
            });
        }
    }
}
