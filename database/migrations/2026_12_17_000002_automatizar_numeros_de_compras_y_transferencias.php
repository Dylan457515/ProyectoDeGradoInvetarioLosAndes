<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('compras', function (Blueprint $table) {
            $table->uuid('solicitud_uuid')->nullable()->unique();
            $table->string('referencia_proveedor', 64)->nullable();
            $table->index(['serie', 'correlativo']);
            $table->unique(['proveedor_id', 'tipo_comprobante', 'referencia_proveedor'], 'compras_referencia_proveedor_unique');
        });

        Schema::table('transferencias', function (Blueprint $table) {
            $table->uuid('solicitud_uuid')->nullable()->unique();
        });

        Schema::create('secuencias_comprobantes', function (Blueprint $table) {
            $table->string('clave', 30)->primary();
        });

        DB::table('secuencias_comprobantes')->insert([
            ['clave' => 'compras'],
            ['clave' => 'transferencias'],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('secuencias_comprobantes');

        Schema::table('transferencias', function (Blueprint $table) {
            $table->dropUnique(['solicitud_uuid']);
            $table->dropColumn('solicitud_uuid');
        });

        Schema::table('compras', function (Blueprint $table) {
            $table->dropUnique('compras_referencia_proveedor_unique');
            $table->dropIndex(['serie', 'correlativo']);
            $table->dropUnique(['solicitud_uuid']);
            $table->dropColumn(['solicitud_uuid', 'referencia_proveedor']);
        });
    }
};
