<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('factores_estacionales', function (Blueprint $table) {
            $table->id();
            $table->string('nombre_evento', 100);
            $table->enum('tipo_factor', ['rango_meses', 'dia_semana', 'rango_fechas'])->default('rango_meses');
            $table->foreignId('categoria_id')->nullable()->constrained('categorias')->restrictOnDelete();
            $table->foreignId('almacen_id')->nullable()->constrained('almacenes')->restrictOnDelete();
            $table->unsignedTinyInteger('mes_inicio')->nullable();
            $table->unsignedTinyInteger('mes_fin')->nullable();
            $table->json('dias_semana')->nullable();
            $table->char('fecha_inicio', 5)->nullable(); // MM-DD
            $table->char('fecha_fin', 5)->nullable();   // MM-DD
            $table->decimal('multiplicador_demanda', 4, 2)->default(1.00);
            $table->string('descripcion', 255)->nullable();
            $table->enum('estado', ['activo', 'inactivo'])->default('activo');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('factores_estacionales');
    }
};
