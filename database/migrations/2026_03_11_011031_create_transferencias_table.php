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
        Schema::create('transferencias', function (Blueprint $table) {
            $table->id();

            $table->integer('tipo');

            $table->string('serie');

            $table->integer('correlativo');

            $table->timestamp('fecha');

            $table->decimal('total', 10, 2);
            
            $table->string('observacion')
                ->nullable();

            $table->foreignId('almacen_origen_id')
                ->constrained('almacenes')
                ->onDelete('cascade');

            $table->foreignId('almacen_destino_id')
                ->constrained('almacenes')
                ->onDelete('cascade');


            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transferencias');
    }
};
