<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('estado_integraciones', function (Blueprint $table) {
            $table->string('servicio', 24);
            $table->char('huella', 64);
            $table->boolean('conectado');
            $table->string('detalle', 255);
            $table->timestamp('comprobado_at');
            $table->primary(['servicio', 'huella']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('estado_integraciones');
    }
};
