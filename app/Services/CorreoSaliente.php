<?php

namespace App\Services;

use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportException;

class CorreoSaliente
{
    public const MAILER = 'control_recuperacion';

    public function __construct(private CredencialesIntegraciones $credenciales, private Marca $marca) {}

    public function prepararRecuperacion(): bool
    {
        $ajustes = $this->credenciales->enAjustes('correo');
        if (!$ajustes['guardado_en_panel']) {
            return !in_array(config('mail.default'), [null, 'log', 'array'], true);
        }
        if (!$ajustes['activo'] || !$ajustes['clave_configurada'] || blank($ajustes['remitente'])) {
            return false;
        }

        config(['mail.mailers.'.self::MAILER => $this->configuracion()]);
        Mail::purge(self::MAILER);

        return true;
    }

    public function configuraEnPanel(): bool
    {
        return $this->credenciales->enAjustes('correo')['guardado_en_panel'];
    }

    public function enviarPrueba(string $destino): void
    {
        $config = $this->configuracion();
        $enviado = Mail::build($config)->raw('Este mensaje verifica el envío de correo de '.$config['from']['name'].'.',
            fn (Message $mensaje) => $mensaje->from($config['from']['address'], $config['from']['name'])
                ->to($destino)->subject('Prueba de correo saliente'));
        if ($enviado === null) {
            throw new TransportException('El sistema de correo no devolvió una confirmación de envío.');
        }
    }

    private function configuracion(): array
    {
        $ajustes = $this->credenciales->valores('correo');

        return [
            'transport' => 'smtp', 'scheme' => 'smtp', 'host' => 'smtp.gmail.com',
            'port' => 587, 'require_tls' => true, 'timeout' => 8,
            'username' => $ajustes['remitente'], 'password' => $ajustes['secreto'],
            'from' => [
                'address' => $ajustes['remitente'],
                'name' => $ajustes['nombre'] ?: $this->marca->datos()['empresa'],
            ],
        ];
    }
}
