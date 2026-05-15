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
        Schema::create('inventarios', function (Blueprint $table) {
            $table->id();

            $table->string('detalle') 
                ->nullable();

            $table->integer('cantidad_entrada')
                ->default(0);
            $table->decimal('costo_entrada', 10, 2)
                ->default(0);
            $table->decimal('total_entrada', 10, 2)
                ->default(0);

            $table->integer('cantidad_salida')
                ->default(0);
            $table->decimal('costo_salida', 10, 2)
                ->default(0);
            $table->decimal('total_salida', 10, 2)
                ->default(0);

            $table->integer('cantidad_balance')
                ->default(0);
            $table->decimal('costo_balance', 10, 2)
                ->default(0);
            $table->decimal('total_balance', 10, 2)
                ->default(0);

            $table->foreignId('producto_id')
                ->constrained('productos')
                ->onDelete('cascade');

            $table->foreignId('almacen_id')
                ->constrained('almacenes')
                ->onDelete('cascade');
            
            $table->morphs('inventariable');
            

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inventarios');
    }
};
