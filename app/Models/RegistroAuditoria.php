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

    public function almacen()
    {
        return $this->belongsTo(Almacenes::class, 'almacen_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public static function registrar($evento, $modulo, $idRegistro = null, $anteriores = null, $nuevos = null, $almacenId = null)
    {
        return self::create([
            'almacen_id' => $almacenId ?? (auth()->check() ? auth()->user()->almacen_id : null),
            'user_id' => auth()->id(),
            'tipo_evento' => $evento,
            'modulo_afectado' => $modulo,
            'id_registro_afectado' => $idRegistro,
            'valores_anteriores' => $anteriores,
            'valores_nuevos' => $nuevos,
            'direccion_ip' => request()->ip(),
            'agente_usuario' => request()->userAgent(),
            'created_at' => now(),
        ]);
    }
}
