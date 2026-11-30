<?php

namespace App\Services;

use App\Models\ConfiguracionesSistema;
use Illuminate\Support\Facades\Storage;

class Marca
{
    private ?array $ajustes = null;

    public function datos(): array
    {
        return $this->ajustes ??= app(Ajustes::class)->valores();
    }

    public function archivo(): ?string
    {
        $ruta = ConfiguracionesSistema::obtener('marca.archivo');
        return is_string($ruta) && preg_match('~^marca/[a-f0-9-]+\.png$~', $ruta) ? $ruta : null;
    }

    public function visible(string $lugar): bool
    {
        return $this->datos()['mostrar_logo'] && ($this->datos()['logo_'.$lugar] ?? false);
    }

    public function original(): string
    {
        $ruta = $this->archivo();
        return ($ruta ? Storage::disk('local')->get($ruta) : null)
            ?? file_get_contents(resource_path('marca/control.png'));
    }

    public function imagen(): ?string
    {
        if (! ($original = imagecreatefromstring($this->original()))) {
            return null;
        }
        $ajustes = $this->datos();
        $lado = 360;
        $lienzo = imagecreatetruecolor($lado, $lado);
        imagealphablending($lienzo, false);
        imagesavealpha($lienzo, true);
        imagefill($lienzo, 0, 0, imagecolorallocatealpha($lienzo, 0, 0, 0, 127));
        $ancho = imagesx($original);
        $alto = imagesy($original);
        $encuadre = $ajustes['encuadre'] === 'rellenar' ? max($lado / $ancho, $lado / $alto) : min($lado / $ancho, $lado / $alto);
        $factor = $encuadre * $ajustes['zoom'] / 100;
        $nuevoAncho = max(1, (int) round($ancho * $factor));
        $nuevoAlto = max(1, (int) round($alto * $factor));
        imagecopyresampled($lienzo, $original,
            (int) round(($lado - $nuevoAncho) * $ajustes['horizontal'] / 100),
            (int) round(($lado - $nuevoAlto) * $ajustes['vertical'] / 100),
            0, 0, $nuevoAncho, $nuevoAlto, $ancho, $alto
        );
        ob_start();
        imagepng($lienzo);
        return ob_get_clean();
    }
}
