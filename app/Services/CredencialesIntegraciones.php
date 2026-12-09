<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class CredencialesIntegraciones
{
    public const ROLES_INVENTARIO = [User::ROLE_SUPER_ADMIN, User::ROLE_GERENTE, User::ROLE_BODEGUERO, User::ROLE_DESPACHADOR];
    private const ROLES_GEMINI_ANTERIORES = [User::ROLE_SUPER_ADMIN, User::ROLE_GERENTE, User::ROLE_COMPRADOR, User::ROLE_BODEGUERO];

    private array $registros = [];

    public function valores(string $servicio): array
    {
        $base = $this->base($servicio);
        $registro = $this->buscar($servicio);
        if (!$registro) {
            return $base;
        }

        $opciones = json_decode($registro->opciones, true, flags: JSON_THROW_ON_ERROR);
        if ($registro->secreto !== null) {
            $opciones['secreto'] = Crypt::decryptString($registro->secreto);
        }

        return array_replace($base, $opciones);
    }

    public function enAjustes(string $servicio): array
    {
        $base = $this->base($servicio);
        $registro = $this->buscar($servicio);
        $configurada = $registro?->secreto !== null || filled($base['secreto'] ?? null);
        unset($base['secreto']);
        $opciones = $registro ? json_decode($registro->opciones, true, flags: JSON_THROW_ON_ERROR) : [];

        return array_replace($base, $opciones) + [
            'clave_configurada' => $configurada,
            'clave_guardada_en_panel' => $registro?->secreto !== null,
            'guardado_en_panel' => (bool) $registro,
        ];
    }

    public function guardar(string $servicio, array $opciones, ?string $secreto): bool
    {
        $cifrado = DB::table('credenciales_integraciones')->where('servicio', $servicio)->lockForUpdate()->value('secreto');
        $reemplazado = $secreto !== null && !$this->mismoSecreto($cifrado, $secreto);
        if ($reemplazado) {
            $cifrado = Crypt::encryptString($secreto);
        }
        DB::table('credenciales_integraciones')->upsert([[
            'servicio' => $servicio,
            'opciones' => json_encode($opciones, JSON_THROW_ON_ERROR),
            'secreto' => $cifrado, 'created_at' => now(), 'updated_at' => now(),
        ]], ['servicio'], ['opciones', 'secreto', 'updated_at']);
        unset($this->registros[$servicio]);

        return $reemplazado;
    }

    public function reemplazarSecreto(string $servicio, string $secreto): bool
    {
        $registro = $this->buscar($servicio);
        $opciones = $registro ? json_decode($registro->opciones, true, flags: JSON_THROW_ON_ERROR) : [];

        return $this->guardar($servicio, $opciones, $secreto);
    }

    private function mismoSecreto(?string $cifrado, string $secreto): bool
    {
        try {
            return $cifrado !== null && hash_equals(Crypt::decryptString($cifrado), $secreto);
        } catch (DecryptException) {
            return false;
        }
    }

    public function restablecer(string $servicio): bool
    {
        unset($this->registros[$servicio]);

        return DB::table('credenciales_integraciones')->where('servicio', $servicio)->delete() > 0;
    }

    public function huellaEstado(string $servicio, bool $huellaAnterior = false): string
    {
        $registro = $this->buscar($servicio);
        $efectiva = array_replace($this->base($servicio), $registro
            ? json_decode($registro->opciones, true, flags: JSON_THROW_ON_ERROR) : []);
        if ($registro?->secreto !== null) {
            $efectiva['secreto'] = $registro->secreto;
        }
        if ($servicio === 'gemini' && !$huellaAnterior) {
            unset($efectiva['activo'], $efectiva['roles']);
        } elseif ($servicio === 'gemini') {
            $efectiva += ['roles' => self::ROLES_GEMINI_ANTERIORES];
        }
        if ($servicio === 'google') {
            $efectiva['redirect'] = config('services.google.redirect');
        } elseif ($servicio === 'captcha') {
            $efectiva['host'] = config('control.captcha.hostname') ?: parse_url(config('app.url'), PHP_URL_HOST);
        }
        ksort($efectiva);

        return hash_hmac('sha256', json_encode($efectiva, JSON_THROW_ON_ERROR), (string) config('app.key'));
    }

    private function buscar(string $servicio): ?object
    {
        if (!array_key_exists($servicio, $this->registros)) {
            $this->registros[$servicio] = DB::table('credenciales_integraciones')->where('servicio', $servicio)->first();
        }

        return $this->registros[$servicio];
    }

    private function base(string $servicio): array
    {
        return match ($servicio) {
            'gemini' => [
                'activo' => (bool) config('services.gemini.enabled'), 'secreto' => config('services.gemini.key'),
                'modelo' => config('services.gemini.model'),
            ],
            'google' => [
                'activo' => filled(config('services.google.client_id')) && filled(config('services.google.client_secret')),
                'cliente' => config('services.google.client_id'), 'secreto' => config('services.google.client_secret'),
            ],
            'captcha' => [
                'activo' => filled(config('control.captcha.site')) && filled(config('control.captcha.secret')),
                'sitio' => config('control.captcha.site'), 'secreto' => config('control.captcha.secret'),
                'desde_fallos' => (int) config('control.captcha.desde_fallos', 1),
            ],
            'inventario' => ['roles' => self::ROLES_INVENTARIO, 'conteos' => true],
            'correo' => ['activo' => true, 'remitente' => '', 'nombre' => '', 'secreto' => null],
        };
    }
}
