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
        Schema::create('predicciones_demanda', function (Blueprint $table) {
            $table->id();
            $table->foreignId('almacen_id')->nullable()->constrained('almacenes')->restrictOnDelete();
            $table->foreignId('producto_id')->nullable()->constrained('productos')->restrictOnDelete();
            $table->foreignId('categoria_id')->nullable()->constrained('categorias')->restrictOnDelete();
            $table->date('periodo')->index();
            $table->decimal('cantidad_proyectada', 12, 2);
            $table->decimal('limite_inferior', 12, 2)->nullable();
            $table->decimal('limite_superior', 12, 2)->nullable();
            $table->enum('modelo_utilizado', ['promedio_movil', 'holt_winters', 'random_forest', 'lstm'])->default('random_forest');
            $table->decimal('mape_validacion', 6, 2)->nullable();
            $table->string('version_ejecucion', 40)->index();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('predicciones_demanda');
    }
};
