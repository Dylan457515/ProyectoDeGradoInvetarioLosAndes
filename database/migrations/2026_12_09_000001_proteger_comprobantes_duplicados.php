<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const COMPROBANTES = [
        'compras' => ['proveedor_id', 'tipo_comprobante', 'serie', 'correlativo'],
        'ventas' => ['almacen_id', 'tipo_comprobante', 'serie', 'correlativo'],
        'transferencias' => ['serie', 'correlativo'],
    ];

    public function up(): void
    {
        foreach (self::COMPROBANTES as $tabla => $columnas) {
            if (DB::table($tabla)->select($columnas)->groupBy($columnas)->havingRaw('COUNT(*) > 1')->exists()) {
                throw new RuntimeException("Hay comprobantes duplicados en {$tabla}. Revísalos antes de aplicar el índice.");
            }
        }

        foreach (self::COMPROBANTES as $tabla => $columnas) {
            $indice = "{$tabla}_comprobante_unico";
            if (!Schema::hasIndex($tabla, $indice)) {
                Schema::table($tabla, fn (Blueprint $estructura) => $estructura->unique($columnas, $indice));
            }
        }
    }

    public function down(): void
    {
        foreach (array_keys(self::COMPROBANTES) as $tabla) {
            Schema::table($tabla, fn (Blueprint $estructura) => $estructura->dropUnique("{$tabla}_comprobante_unico"));
        }
    }
};
