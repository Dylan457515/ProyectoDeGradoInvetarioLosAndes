<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLAS = ['almacenes', 'categorias', 'clientes', 'identidades', 'productos', 'proveedores'];

    public function up(): void
    {
        foreach (self::TABLAS as $tabla) {
            Schema::table($tabla, fn (Blueprint $table) => $table->timestamp('archivado_en')->nullable());
            $this->actualizarAuditoria($tabla);
        }
    }

    public function down(): void
    {
        foreach (self::TABLAS as $tabla) {
            Schema::table($tabla, fn (Blueprint $table) => $table->dropColumn('archivado_en'));
            $this->actualizarAuditoria($tabla);
        }
    }

    private function actualizarAuditoria(string $tabla): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        $columnas = Schema::getColumnListing($tabla);
        $json = fn (string $fila) => 'JSON_OBJECT('.implode(', ', array_map(
            fn (string $columna) => "'{$columna}', {$fila}.`{$columna}`", $columnas
        )).')';
        $trigger = "audit_{$tabla}_actualizacion";
        $antes = $json('OLD');
        $despues = $json('NEW');

        DB::unprepared("DROP TRIGGER IF EXISTS `{$trigger}`");
        DB::unprepared("
            CREATE TRIGGER `{$trigger}` AFTER UPDATE ON `{$tabla}` FOR EACH ROW
            INSERT INTO auditoria_pendiente
                (evento_uuid, almacen_id, user_id, tipo_evento, modulo_afectado, id_registro_afectado,
                valores_anteriores, valores_nuevos, origen, direccion_ip, agente_usuario, created_at)
            VALUES (UUID(), @audit_warehouse, @audit_user, 'actualizacion', '{$tabla}', NEW.id,
                {$antes}, {$despues}, COALESCE(@audit_origin, 'sql_directo'), @audit_ip, @audit_agent, UTC_TIMESTAMP(6))
        ");
    }
};
