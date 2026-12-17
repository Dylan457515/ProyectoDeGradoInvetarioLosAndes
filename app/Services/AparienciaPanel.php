<?php

namespace App\Services;

class AparienciaPanel
{
    public const PREDETERMINADO = 'blanco';
    public const PERSONALIZADO = 'personalizado';
    public const COLOR = '/^#[0-9a-fA-F]{6}$/D';

    public const TEMAS = [
        'blanco' => ['Blanco Clásico', ['#ffffff', '#111827', '#e5e7eb'], ['#ffffff', '#374151', '#6b7280', '#e5e7eb'], ['#f3f4f6', '#111827', '#2563eb'], ['#1d4ed8', '#ffffff', '#d1d5db']],
        'azul' => ['Azul Corporativo', ['#1e40af', '#ffffff', '#1e3a8a'], ['#1e3a8a', '#dbeafe', '#93c5fd', '#1e40af'], ['#2563eb', '#ffffff', '#ffffff'], ['#1e40af', '#ffffff', '#d1d5db']],
        'slate' => ['Oscuro Slate', ['#0f172a', '#f8fafc', '#1e293b'], ['#1e293b', '#cbd5e1', '#94a3b8', '#334155'], ['#334155', '#ffffff', '#38bdf8'], ['#2563eb', '#ffffff', '#d1d5db']],
        'azul_blanco' => ['Bicolor Azul / Blanco', ['#1d4ed8', '#ffffff', '#1e40af'], ['#ffffff', '#374151', '#6b7280', '#e5e7eb'], ['#eff6ff', '#1d4ed8', '#1d4ed8'], ['#1d4ed8', '#eff6ff', '#bfdbfe']],
        'oscuro_blanco' => ['Bicolor Oscuro / Blanco', ['#ffffff', '#111827', '#e5e7eb'], ['#111827', '#d1d5db', '#9ca3af', '#1f2937'], ['#1f2937', '#ffffff', '#60a5fa'], ['#1d4ed8', '#ffffff', '#d1d5db']],
        'esmeralda' => ['Verde Esmeralda', ['#065f46', '#ffffff', '#064e3b'], ['#064e3b', '#d1fae5', '#6ee7b7', '#065f46'], ['#047857', '#ffffff', '#ffffff'], ['#047857', '#ffffff', '#a7f3d0']],
    ];

    public static function css(array $ajustes): string
    {
        $declaraciones = [];
        foreach (self::variables($ajustes) as $nombre => $valor) {
            $declaraciones[] = "--panel-{$nombre}:{$valor}";
        }

        return '.panel-tema{'.implode(';', $declaraciones).'}';
    }

    public static function variables(array $ajustes): array
    {
        $tema = $ajustes['tema_panel'] ?? self::PREDETERMINADO;
        [, $superior, $lateral, $activo, $botones] = $tema === self::PERSONALIZADO
            ? self::personalizado($ajustes)
            : (self::TEMAS[$tema] ?? self::TEMAS[self::PREDETERMINADO]);

        return array_combine([
            'top-fondo', 'top-texto', 'top-borde', 'lateral-fondo', 'lateral-texto', 'lateral-icono', 'lateral-borde',
            'activo-fondo', 'activo-texto', 'activo-icono', 'boton', 'boton-secundario', 'boton-borde',
        ], [...$superior, ...$lateral, ...$activo, ...$botones]) + [
            'boton-hover' => self::mezclar($botones[0], '#000000', 0.16),
        ];
    }

    private static function personalizado(array $ajustes): array
    {
        $superior = self::color($ajustes['panel_superior'] ?? null);
        $lateral = self::color($ajustes['panel_lateral'] ?? null);
        $textoSuperior = self::texto($superior);
        $textoLateral = self::texto($lateral);
        $activo = self::mezclar($lateral, $textoLateral, 0.16);
        $textoActivo = self::texto($activo);
        $acento = self::tieneColor($superior) ? $superior : (self::tieneColor($lateral) ? $lateral : '#1d4ed8');
        while (self::luminancia($acento) > 0.18) {
            $acento = self::mezclar($acento, '#000000', 0.15);
        }

        return [null,
            [$superior, $textoSuperior, self::mezclar($superior, $textoSuperior, 0.14)],
            [$lateral, $textoLateral, $textoLateral, self::mezclar($lateral, $textoLateral, 0.14)],
            [$activo, $textoActivo, $textoActivo],
            [$acento, '#ffffff', '#d1d5db'],
        ];
    }

    private static function color(mixed $valor): string
    {
        return is_string($valor) && preg_match(self::COLOR, $valor) ? strtolower($valor) : '#ffffff';
    }

    private static function texto(string $color): string
    {
        $luz = self::luminancia($color);
        return $luz >= 0.22 ? '#111827' : ($luz > 0.18 ? '#000000' : '#ffffff');
    }

    private static function tieneColor(string $color): bool
    {
        $canales = self::rgb($color);
        return max($canales) - min($canales) > 20;
    }

    private static function luminancia(string $color): float
    {
        [$r, $g, $b] = array_map(function ($canal) {
            $n = $canal / 255;
            return $n <= 0.04045 ? $n / 12.92 : (($n + 0.055) / 1.055) ** 2.4;
        }, self::rgb($color));

        return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
    }

    private static function mezclar(string $base, string $mezcla, float $proporcion): string
    {
        $resultado = array_map(fn ($a, $b) => (int) round($a * (1 - $proporcion) + $b * $proporcion),
            self::rgb($base), self::rgb($mezcla));

        return sprintf('#%02x%02x%02x', ...$resultado);
    }

    private static function rgb(string $color): array
    {
        return array_map(hexdec(...), str_split(substr($color, 1), 2));
    }
}
