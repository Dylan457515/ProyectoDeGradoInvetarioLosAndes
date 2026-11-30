<?php

namespace App\Listeners;

use App\Models\RegistroAuditoria;
use Illuminate\Auth\Events\Login;

class RegistrarInicioSesionAuditoria
{
    /**
     * Manejar el evento de inicio de sesión de usuario.
     */
    public function handle(Login $event): void
    {
        $user = $event->user;

        RegistroAuditoria::create([
            'almacen_id' => $user->almacen_id,
            'user_id' => $user->id,
            'tipo_evento' => 'login',
            'modulo_afectado' => 'autenticacion',
            'id_registro_afectado' => $user->id,
            'valores_anteriores' => null,
            'valores_nuevos' => [
                'evento' => 'Inicio de sesión exitoso',
                'correo' => $user->email,
                'nombre' => $user->name,
                'rol' => $user->nombre_rol,
                'sede_asignada' => $user->almacen ? $user->almacen->nombre : 'Vista Global Corporativa',
            ],
            'origen' => 'autenticacion_web',
            'direccion_ip' => request()->ip() ?? '127.0.0.1',
            'agente_usuario' => request()->userAgent() ?? 'Navegador Web',
            'created_at' => now(),
        ]);
    }
}
