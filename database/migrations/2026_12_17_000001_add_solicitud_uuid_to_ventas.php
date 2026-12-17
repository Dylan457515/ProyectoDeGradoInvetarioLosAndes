<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ventas', fn (Blueprint $table) => $table->uuid('solicitud_uuid')->nullable()->unique());
    }

    public function down(): void
    {
        Schema::table('ventas', function (Blueprint $table) {
            $table->dropUnique(['solicitud_uuid']);
            $table->dropColumn('solicitud_uuid');
        });
    }
};
