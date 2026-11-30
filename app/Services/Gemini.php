<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class Gemini
{
    public const MODELO = '/\Agemini-[a-z0-9.-]{1,80}\z/';

    public function generar(string $clave, string $modelo, string $mensaje, ?string $instruccion = null): Response
    {
        $datos = [
            'contents' => [['parts' => [['text' => $mensaje]]]],
            'generationConfig' => ['maxOutputTokens' => 110, 'thinkingConfig' => ['thinkingLevel' => 'MINIMAL']],
        ];
        if ($instruccion !== null) {
            $datos['systemInstruction'] = ['parts' => [['text' => $instruccion]]];
        }

        return Http::withHeaders(['x-goog-api-key' => $clave])
            ->withoutRedirecting()->connectTimeout(2)->timeout(6)
            ->post("https://generativelanguage.googleapis.com/v1beta/models/{$modelo}:generateContent", $datos);
    }

    public function texto(Response $respuesta): ?string
    {
        foreach ((array) $respuesta->json('candidates.0.content.parts', []) as $parte) {
            if (empty($parte['thought']) && is_string($parte['text'] ?? null) && trim($parte['text']) !== '') {
                return $parte['text'];
            }
        }

        return null;
    }

    public function probar(string $clave, mixed $modelo): array
    {
        if (!is_string($modelo) || !preg_match(self::MODELO, $modelo)) {
            return ['ok' => false, 'mensaje' => 'Revisa el nombre del modelo guardado.'];
        }

        try {
            $respuesta = $this->generar($clave, $modelo, 'Responde únicamente con la palabra OK.');
        } catch (ConnectionException) {
            return ['ok' => false, 'mensaje' => 'El servidor no pudo conectarse a Gemini. Inténtalo de nuevo.'];
        }

        if ($respuesta->successful() && $this->texto($respuesta) !== null) {
            return ['ok' => true, 'mensaje' => "Conexión correcta. El modelo {$modelo} respondió con la clave configurada."];
        }

        return ['ok' => false, 'mensaje' => $this->problema($respuesta)];
    }

    public function problema(Response $respuesta): string
    {
        $motivos = array_column((array) $respuesta->json('error.details', []), 'reason');

        return match (true) {
            in_array('API_KEY_INVALID', $motivos, true) || $respuesta->status() === 401
                => 'Google rechazó la clave. Reemplázala en Ajustes y vuelve a probar.',
            $respuesta->status() === 403
                => 'Google denegó el acceso. Revisa los permisos y las restricciones de la clave.',
            $respuesta->status() === 404
                => 'El modelo guardado no está disponible para esta clave. Revisa el nombre o selecciona otro modelo.',
            in_array($respuesta->status(), [402, 429], true)
                => 'Gemini indicó un límite de cuota o facturación. Revisa tu proyecto en Google AI Studio.',
            $respuesta->successful()
                => 'Gemini aceptó la solicitud, pero el modelo no devolvió texto.',
            $respuesta->clientError()
                => 'Gemini rechazó la solicitud. Revisa la clave y la compatibilidad del modelo guardado.',
            default => 'Gemini no está disponible en este momento. Inténtalo de nuevo.',
        };
    }
}
