<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLES = [
        'categorias', 'productos', 'almacenes', 'identidades', 'proveedores', 'clientes',
        'compras', 'ventas', 'cotizaciones', 'ordenes_compras', 'inventarios', 'detalles_productos',
        'transferencias', 'movimientos', 'razones', 'imagenes', 'turnos_caja', 'notificaciones',
        'configuraciones_sistema', 'factores_estacionales', 'predicciones_demanda', 'users',
    ];

    public function up(): void
    {
        Schema::create('auditoria_pendiente', function (Blueprint $table) {
            $table->id();
            $table->uuid('evento_uuid')->unique();
            $table->unsignedBigInteger('almacen_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('tipo_evento', 32);
            $table->string('modulo_afectado', 64);
            $table->unsignedBigInteger('id_registro_afectado')->nullable();
            $table->json('valores_anteriores')->nullable();
            $table->json('valores_nuevos')->nullable();
            $table->string('origen', 40);
            $table->string('direccion_ip', 45)->nullable();
            $table->string('agente_usuario', 255)->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('entregado_at', 6)->nullable();
            $table->index(['entregado_at', 'id']);
        });

        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        foreach (self::TABLES as $table) {
            $columns = Schema::getColumnListing($table);
            foreach (['INSERT' => 'creacion', 'UPDATE' => 'actualizacion', 'DELETE' => 'eliminacion'] as $operation => $event) {
                $row = $operation === 'DELETE' ? 'OLD' : 'NEW';
                $warehouse = in_array('almacen_id', $columns, true) ? "$row.almacen_id" : '@audit_warehouse';
                $before = $operation === 'INSERT' ? 'NULL' : $this->snapshot('OLD', $table, $columns);
                $after = $operation === 'DELETE' ? 'NULL' : $this->snapshot('NEW', $table, $columns);
                DB::unprepared("
                    CREATE TRIGGER audit_{$table}_{$event} AFTER {$operation} ON `{$table}`
                    FOR EACH ROW
                    INSERT INTO auditoria_pendiente
                       (evento_uuid, almacen_id, user_id, tipo_evento, modulo_afectado, id_registro_afectado,
                        valores_anteriores, valores_nuevos, origen, direccion_ip, agente_usuario, created_at)
                    VALUES (UUID(), {$warehouse}, @audit_user, '{$event}', '{$table}', {$row}.id,
                        {$before}, {$after}, COALESCE(@audit_origin, 'sql_directo'), @audit_ip,
                        @audit_agent, UTC_TIMESTAMP(6))
                ");
            }
        }
    }

    private function snapshot(string $row, string $table, array $columns): string
    {
        $safeColumns = match ($table) {
            'users' => ['id', 'name', 'email', 'rol', 'almacen_id', 'activo', 'created_at', 'updated_at'],
            'configuraciones_sistema' => array_diff($columns, ['valor']),
            default => $columns,
        };
        $pairs = array_map(fn ($column) => "'{$column}', {$row}.`{$column}`", $safeColumns);

        return 'JSON_OBJECT('.implode(', ', $pairs).')';
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            foreach (self::TABLES as $table) {
                foreach (['creacion', 'actualizacion', 'eliminacion'] as $event) {
                    DB::unprepared("DROP TRIGGER IF EXISTS audit_{$table}_{$event}");
                }
            }
        }
        Schema::dropIfExists('auditoria_pendiente');
    }
};
