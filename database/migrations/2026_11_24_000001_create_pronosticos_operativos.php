<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pronosticos_operativos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('almacen_id')->constrained('almacenes')->cascadeOnDelete();
            $table->foreignId('producto_id')->constrained('productos')->cascadeOnDelete();
            $table->date('mes_emision');
            $table->date('mes_objetivo');
            $table->unsignedTinyInteger('horizonte');
            $table->decimal('previsto', 14, 2);
            $table->unsignedBigInteger('vendido')->nullable();
            $table->date('primer_dia_sin_stock')->nullable();
            $table->timestamp('evaluado_at')->nullable();
            $table->timestamp('created_at');
            $table->unique(['almacen_id', 'producto_id', 'mes_emision', 'mes_objetivo'], 'pronosticos_operativos_unicos');
            $table->index(['evaluado_at', 'mes_objetivo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pronosticos_operativos');
    }
};
