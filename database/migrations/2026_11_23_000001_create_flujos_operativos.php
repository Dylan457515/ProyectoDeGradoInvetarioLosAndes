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
            $table->foreignId('almacen_id')->nullable()->constrained('almacenes')->restrictOnDelete();
            $table->string('estado', 24)->default('historica');
        });
        Schema::create('orden_compra_lineas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('orden_id')->constrained('ordenes_compras')->restrictOnDelete();
            $table->foreignId('producto_id')->constrained('productos')->restrictOnDelete();
            $table->unsignedInteger('cantidad');
            $table->unsignedInteger('recibida')->default(0);
            $table->decimal('precio', 10, 2);
            $table->unique(['orden_id', 'producto_id']);
        });
        Schema::create('conteos_inventario', function (Blueprint $table) {
            $table->id();
            $table->foreignId('almacen_id')->constrained('almacenes')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('resuelto_por')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('estado', 24)->default('pendiente');
            $table->string('motivo', 500);
            $table->timestamps();
        });
        Schema::create('conteo_inventario_lineas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conteo_id')->constrained('conteos_inventario')->restrictOnDelete();
            $table->foreignId('producto_id')->constrained('productos')->restrictOnDelete();
            $table->foreignId('saldo_id')->nullable()->constrained('inventarios')->restrictOnDelete();
            $table->unsignedInteger('existencia');
            $table->unsignedInteger('cantidad');
            $table->decimal('costo', 12, 4)->nullable();
            $table->unique(['conteo_id', 'producto_id']);
        });
        Schema::create('reversiones', function (Blueprint $table) {
            $table->id();
            $table->morphs('documento');
            $table->foreignId('almacen_id')->constrained('almacenes')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('tipo', 24);
            $table->string('motivo', 500);
            $table->decimal('total', 10, 2);
            $table->timestamps();
            $table->index(['almacen_id', 'created_at']);
        });
        Schema::create('reversion_lineas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reversion_id')->constrained('reversiones')->restrictOnDelete();
            $table->foreignId('detalle_id')->constrained('detalles_productos')->restrictOnDelete();
            $table->unsignedInteger('cantidad');
            $table->decimal('importe', 10, 2);
            $table->unique(['reversion_id', 'detalle_id']);
        });

        if (DB::getDriverName() === 'mysql') {
            foreach ([
                'ordenes_compras' => null, 'orden_compra_lineas' => ['ordenes_compras', 'orden_id'],
                'conteos_inventario' => null, 'conteo_inventario_lineas' => ['conteos_inventario', 'conteo_id'],
                'reversiones' => null, 'reversion_lineas' => ['reversiones', 'reversion_id'],
            ] as $table => $parent) {
                $columns = Schema::getColumnListing($table);
                foreach (['INSERT' => 'creacion', 'UPDATE' => 'actualizacion', 'DELETE' => 'eliminacion'] as $operation => $event) {
                    $row = $operation === 'DELETE' ? 'OLD' : 'NEW';
                    $warehouse = $parent ? "(SELECT almacen_id FROM `{$parent[0]}` WHERE id = {$row}.`{$parent[1]}`)" : "{$row}.almacen_id";
                    $before = $operation === 'INSERT' ? 'NULL' : $this->snapshot('OLD', $columns);
                    $after = $operation === 'DELETE' ? 'NULL' : $this->snapshot('NEW', $columns);
                    $name = "{$table}_{$event}";
                    if ($table === 'ordenes_compras') {
                        DB::unprepared("DROP TRIGGER IF EXISTS audit_{$name}");
                    }
                    DB::unprepared("
                        CREATE TRIGGER audit_{$name} AFTER {$operation} ON `{$table}` FOR EACH ROW
                        INSERT INTO auditoria_pendiente
                            (evento_uuid, almacen_id, user_id, tipo_evento, modulo_afectado, id_registro_afectado,
                             valores_anteriores, valores_nuevos, origen, direccion_ip, agente_usuario, created_at)
                        VALUES (UUID(), COALESCE({$warehouse}, @audit_warehouse), @audit_user, '{$event}', '{$table}', {$row}.id,
                            {$before}, {$after}, COALESCE(@audit_origin, 'sql_directo'), @audit_ip, @audit_agent, UTC_TIMESTAMP(6))
                    ");
                }
            }
        }
    }

    private function snapshot(string $row, array $columns): string
    {
        return 'JSON_OBJECT('.implode(', ', array_map(fn ($column) => "'{$column}', {$row}.`{$column}`", $columns)).')';
    }

    public function down(): void
    {
        foreach (['reversion_lineas', 'reversiones', 'conteo_inventario_lineas', 'conteos_inventario', 'orden_compra_lineas'] as $table) {
            Schema::dropIfExists($table);
        }
        $mysql = DB::getDriverName() === 'mysql';
        $events = ['INSERT' => 'creacion', 'UPDATE' => 'actualizacion', 'DELETE' => 'eliminacion'];
        if ($mysql) {
            foreach ($events as $event) {
                DB::unprepared("DROP TRIGGER IF EXISTS audit_ordenes_compras_{$event}");
            }
        }
        Schema::table('ordenes_compras', function (Blueprint $table) {
            $table->dropForeign(['almacen_id']);
            $table->dropColumn(['almacen_id', 'estado']);
        });
        if ($mysql) {
            $columns = Schema::getColumnListing('ordenes_compras');
            foreach ($events as $operation => $event) {
                $row = $operation === 'DELETE' ? 'OLD' : 'NEW';
                $before = $operation === 'INSERT' ? 'NULL' : $this->snapshot('OLD', $columns);
                $after = $operation === 'DELETE' ? 'NULL' : $this->snapshot('NEW', $columns);
                DB::unprepared("
                    CREATE TRIGGER audit_ordenes_compras_{$event} AFTER {$operation} ON ordenes_compras FOR EACH ROW
                    INSERT INTO auditoria_pendiente
                        (evento_uuid, almacen_id, user_id, tipo_evento, modulo_afectado, id_registro_afectado,
                         valores_anteriores, valores_nuevos, origen, direccion_ip, agente_usuario, created_at)
                    VALUES (UUID(), @audit_warehouse, @audit_user, '{$event}', 'ordenes_compras', {$row}.id,
                        {$before}, {$after}, COALESCE(@audit_origin, 'sql_directo'), @audit_ip, @audit_agent, UTC_TIMESTAMP(6))
                ");
            }
        }
    }
};
