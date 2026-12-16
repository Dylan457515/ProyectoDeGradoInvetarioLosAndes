<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\AccesoUsuarios;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class HabilitarCuentasDemoWeb extends Command
{
    protected $signature = 'control:habilitar-demo-web';
    protected $description = 'Habilita las cuentas demo por contraseña web y emite nuevas credenciales';

    public function handle(AccesoUsuarios $acceso): int
    {
        $credenciales = DB::transaction(function () use ($acceso) {
            $cuentas = User::where('demo_acceso', true)->where('demo_acceso_web', false)
                ->orderBy('id')->lockForUpdate()->get();
            $credenciales = [];

            foreach ($cuentas as $cuenta) {
                if (!AccesoUsuarios::correoAdmitido($cuenta->email)) {
                    throw new \RuntimeException('El correo de una cuenta demo no cumple la configuración de acceso.');
                }

                $clave = Str::password(22, symbols: false, spaces: false);
                $cuenta->forceFill(['demo_acceso_web' => true, 'activo' => true, 'password' => $clave]);
                $acceso->actualizar($cuenta);
                $credenciales[] = [$cuenta->email, $clave];
            }

            return $credenciales;
        }, 3);

        foreach ($credenciales as [$correo, $clave]) {
            $this->line($correo."\t".$clave);
        }

        return self::SUCCESS;
    }
}
