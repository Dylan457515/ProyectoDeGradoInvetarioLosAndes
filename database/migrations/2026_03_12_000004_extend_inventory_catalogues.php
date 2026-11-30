<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categorias', function (Blueprint $table) {
            $table->foreignId('categoria_padre_id')->nullable()->constrained('categorias')->restrictOnDelete();
        });
        Schema::table('productos', function (Blueprint $table) {
            $table->unsignedInteger('stock_minimo')->default(5);
        });
        Schema::table('inventarios', function (Blueprint $table) {
            $table->index(['producto_id', 'almacen_id', 'id'], 'inventario_saldo');
            $table->index(['inventariable_type', 'created_at'], 'inventario_ventas_periodo');
        });
    }

    public function down(): void
    {
        Schema::table('inventarios', function (Blueprint $table) {
            $table->dropIndex('inventario_saldo');
            $table->dropIndex('inventario_ventas_periodo');
        });
        Schema::table('productos', fn (Blueprint $table) => $table->dropColumn('stock_minimo'));
        Schema::table('categorias', fn (Blueprint $table) => $table->dropConstrainedForeignId('categoria_padre_id'));
    }
};
