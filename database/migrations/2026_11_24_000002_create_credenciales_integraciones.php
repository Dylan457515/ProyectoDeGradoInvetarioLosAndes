<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('credenciales_integraciones', function (Blueprint $table) {
            $table->string('servicio', 24)->primary();
            $table->json('opciones');
            $table->text('secreto')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('credenciales_integraciones');
    }
};
