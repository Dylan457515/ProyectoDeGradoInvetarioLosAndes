<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\AccesoUsuarios;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ActualizarCuentasDemo extends Command
{
    protected $signature = 'control:correos-demo';
    protected $description = 'Cambia a Gmail los identificadores de demostración y genera claves nuevas de Control';

    public function handle(AccesoUsuarios $acceso): int
    {
        if (!AccesoUsuarios::sitioDemoLocal(request())) {
            $this->error('Este comando se ejecuta únicamente en la demostración local.');
            return self::FAILURE;
        }

        $nombres = ['admin', 'gerencia', 'ventas', 'compras', 'almacen', 'auditor'];
        $anteriores = array_map(fn ($nombre) => $nombre.'@control.example', $nombres);
        $nuevos = array_map(fn ($nombre) => $nombre.'@gmail.com', $nombres);
        $credenciales = DB::transaction(function () use ($anteriores, $nuevos, $acceso) {
            $cuentas = User::whereIn('email', [...$anteriores, ...$nuevos])->orderBy('id')->lockForUpdate()
                ->get()->keyBy(fn (User $cuenta) => strtolower($cuenta->email));
            foreach (array_combine($anteriores, $nuevos) as $anterior => $nuevo) {
                if ($cuentas->has($anterior) && $cuentas->has($nuevo)) {
                    throw new \RuntimeException('El correo de destino ya está registrado: '.$nuevo);
                }
            }

            $credenciales = [];
            foreach (array_combine($anteriores, $nuevos) as $anterior => $nuevo) {
                if (!$cuenta = $cuentas->get($anterior)) {
                    continue;
                }
                $clave = Str::password(20, symbols: false, spaces: false);
                $cuenta->fill(['email' => $nuevo, 'password' => $clave]);
                $acceso->actualizar($cuenta);
                $cuenta->forceFill(['demo_acceso' => true])->save();
                $credenciales[] = [$nuevo, $clave];
            }
            return $credenciales;
        }, 3);

        foreach ($credenciales as [$correo, $clave]) {
            $this->line($correo."\t".$clave);
        }
        return self::SUCCESS;
    }
}
