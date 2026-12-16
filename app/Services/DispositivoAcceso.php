<?php

namespace App\Services;

use Illuminate\Support\Str;

class DispositivoAcceso
{
    public static function resumen(?string $agente): string
    {
        $agente = strtolower($agente ?? '');
        $sistema = match (true) {
            str_contains($agente, 'windows phone') => 'Windows Phone',
            str_contains($agente, 'android') => 'Android',
            Str::contains($agente, ['iphone', 'ipod']) => 'iOS',
            str_contains($agente, 'ipad') => 'iPadOS',
            str_contains($agente, 'windows nt') => 'Windows',
            str_contains($agente, 'cros ') => 'ChromeOS',
            str_contains($agente, 'macintosh') => 'macOS',
            str_contains($agente, 'linux') => 'Linux',
            default => null,
        };
        $tipo = match ($sistema) {
            'iOS', 'Windows Phone' => 'Celular',
            'iPadOS' => 'Tableta',
            'Android' => str_contains($agente, 'mobile') ? 'Celular' : 'Tableta',
            'Windows', 'ChromeOS', 'macOS', 'Linux' => 'Computadora',
            default => null,
        };
        $navegador = match (true) {
            Str::contains($agente, ['edg/', 'edga/', 'edgios/', 'edge/']) => 'Edge',
            Str::contains($agente, ['opr/', 'opios/', 'opera']) => 'Opera',
            str_contains($agente, 'samsungbrowser/') => 'Samsung Internet',
            Str::contains($agente, ['firefox/', 'fxios/']) => 'Firefox',
            Str::contains($agente, ['chrome/', 'crios/']) => 'Chrome',
            str_contains($agente, 'safari/') => 'Safari',
            default => null,
        };

        return implode(' · ', array_filter([$tipo, $sistema, $navegador])) ?: 'Sin información de dispositivo';
    }
}
