<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ordenes_compras', function (Blueprint $table) {
            $table->date('fecha_entrega_prevista')->nullable();
        });
        $this->actualizarAuditoria();
    }

    public function down(): void
    {
        $this->actualizarAuditoria(excluirFecha: true);
        Schema::table('ordenes_compras', function (Blueprint $table) {
            $table->dropColumn('fecha_entrega_prevista');
        });
    }

    private function actualizarAuditoria(bool $excluirFecha = false): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }
        $columnas = Schema::getColumnListing('ordenes_compras');
        if ($excluirFecha) {
            $columnas = array_diff($columnas, ['fecha_entrega_prevista']);
        }
        $snapshot = fn (string $fila) => 'JSON_OBJECT('.implode(', ', array_map(
            fn ($columna) => "'{$columna}', {$fila}.`{$columna}`", $columnas,
        )).')';

        foreach (['INSERT' => 'creacion', 'UPDATE' => 'actualizacion', 'DELETE' => 'eliminacion'] as $operacion => $evento) {
            $fila = $operacion === 'DELETE' ? 'OLD' : 'NEW';
            $anterior = $operacion === 'INSERT' ? 'NULL' : $snapshot('OLD');
            $nuevo = $operacion === 'DELETE' ? 'NULL' : $snapshot('NEW');
            DB::unprepared("DROP TRIGGER IF EXISTS audit_ordenes_compras_{$evento}");
            DB::unprepared("
                CREATE TRIGGER audit_ordenes_compras_{$evento} AFTER {$operacion} ON ordenes_compras FOR EACH ROW
                INSERT INTO auditoria_pendiente
                    (evento_uuid, almacen_id, user_id, tipo_evento, modulo_afectado, id_registro_afectado,
                     valores_anteriores, valores_nuevos, origen, direccion_ip, agente_usuario, created_at)
                VALUES (UUID(), COALESCE({$fila}.almacen_id, @audit_warehouse), @audit_user, '{$evento}', 'ordenes_compras', {$fila}.id,
                    {$anterior}, {$nuevo}, COALESCE(@audit_origin, 'sql_directo'), @audit_ip, @audit_agent, UTC_TIMESTAMP(6))
            ");
        }
    }
};
