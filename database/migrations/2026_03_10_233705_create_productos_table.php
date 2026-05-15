<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

use function Laravel\Prompts\table;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('productos', function (Blueprint $table) {
            $table->id();

            $table->string('nombre') ->unique();

            $table->text('descripcion') ->nullable();

            $table->string('sku') 
                ->unique()
                ->nullable();

            $table->string('codigo_barras') 
                ->unique()
                ->nullable();
            
            $table->decimal('precio', 10, 2) 
                ->default(0.00);

            $table->foreignId('categoria_id')
                ->constrained()
                ->onDelete('cascade');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('productos');
    }
};
