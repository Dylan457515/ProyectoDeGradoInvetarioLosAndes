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
        Schema::table('users', function (Blueprint $table) {
            $table->string('rol', 30)->default('vendedor')->after('email');
            $table->foreignId('almacen_id')->nullable()->after('rol')->constrained('almacenes')->restrictOnDelete();
            $table->boolean('activo')->default(true)->after('almacen_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['almacen_id']);
            $table->dropColumn(['rol', 'almacen_id', 'activo']);
        });
    }
};
