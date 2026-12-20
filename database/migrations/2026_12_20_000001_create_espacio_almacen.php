<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('zonas_almacen', function (Blueprint $table) {
            $table->id();
            $table->foreignId('almacen_id')->constrained('almacenes')->restrictOnDelete();
            $table->string('nombre', 80);
            $table->string('tipo', 80);
            $table->unsignedInteger('capacidad');
            $table->boolean('en_servicio')->default(true);
            $table->unique(['almacen_id', 'nombre']);
            $table->timestamps();
        });
        Schema::create('reglas_almacen', function (Blueprint $table) {
            $table->foreignId('almacen_id')->constrained('almacenes')->restrictOnDelete();
            $table->foreignId('producto_id')->constrained('productos')->restrictOnDelete();
            $table->string('rotacion', 10);
            $table->unsignedInteger('minimo')->nullable();
            $table->unsignedInteger('maximo')->nullable();
            $table->boolean('habilitado')->default(true);
            $table->primary(['almacen_id', 'producto_id']);
        });
        Schema::create('lotes_almacen', function (Blueprint $table) {
            $table->id();
            $table->foreignId('almacen_id')->constrained('almacenes')->restrictOnDelete();
            $table->foreignId('producto_id')->constrained('productos')->restrictOnDelete();
            $table->foreignId('zona_id')->nullable()->constrained('zonas_almacen')->restrictOnDelete();
            $table->string('codigo', 60)->nullable();
            $table->date('ingreso')->nullable();
            $table->date('vence')->nullable();
            $table->unsignedInteger('cantidad');
            $table->unsignedInteger('unidades_por_posicion')->default(1);
            $table->boolean('bloqueado')->default(false);
            $table->index(['almacen_id', 'producto_id', 'cantidad']);
            $table->timestamps();
        });
        Schema::create('reservas_zona', function (Blueprint $table) {
            $table->id();
            $table->foreignId('zona_id')->constrained('zonas_almacen')->restrictOnDelete();
            $table->unsignedInteger('posiciones');
            $table->string('motivo', 180);
            $table->timestamp('liberada_en')->nullable();
            $table->timestamps();
        });
        Schema::create('historial_lotes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lote_id')->constrained('lotes_almacen')->restrictOnDelete();
            $table->foreignId('zona_id')->nullable()->constrained('zonas_almacen')->restrictOnDelete();
            $table->foreignId('inventario_id')->nullable()->constrained('inventarios')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('accion', 24);
            $table->integer('cantidad');
            $table->string('motivo', 180)->nullable();
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        foreach (['historial_lotes', 'reservas_zona', 'lotes_almacen', 'reglas_almacen', 'zonas_almacen'] as $tabla) {
            Schema::dropIfExists($tabla);
        }
    }
};
