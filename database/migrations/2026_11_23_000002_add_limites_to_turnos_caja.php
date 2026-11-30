<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('turnos_caja', function (Blueprint $table) {
            $table->unsignedBigInteger('venta_inicial_id')->nullable();
            $table->unsignedBigInteger('reversion_inicial_id')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('turnos_caja', fn (Blueprint $table) => $table->dropColumn(['venta_inicial_id', 'reversion_inicial_id']));
    }
};
