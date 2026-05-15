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
        Schema::create('proveedores', function (Blueprint $table) {
            $table->id();

            $table->foreignId('identidad_id')
                ->constrained('identidades')
                ->onDelete('cascade');

            $table ->string('numero_documento')
                ->unique();

            $table->string('nombre');

            $table -> string('direccion') 
                -> nullable();

            $table -> string('email') 
                -> nullable();

            $table -> string('telefono') 
                -> nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('proveedores');
    }
};
