<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RegistroAuditoria extends Model
{
    protected $connection = 'auditoria';
    protected $table = 'registro_auditoria';
    public $timestamps = false;

    protected $fillable = [
        'almacen_id',
        'user_id',
        'tipo_evento',
        'modulo_afectado',
        'id_registro_afectado',
        'valores_anteriores',
        'valores_nuevos',
        'origen',
        'direccion_ip',
        'agente_usuario',
        'created_at',
    ];

    protected $casts = [
        'valores_anteriores' => 'array',
        'valores_nuevos' => 'array',
        'created_at' => 'datetime',
    ];

    protected function asDateTime($value)
    {
        return \Illuminate\Support\Carbon::parse($value, 'UTC');
    }

    protected function newRelatedInstance($class)
    {
        // La bitácora almacena las referencias, los catálogos viven en la base operativa.
        return (new $class)->setConnection(config('database.default'));
    }

    public function almacen()
    {
        return $this->belongsTo(Almacenes::class, 'almacen_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
