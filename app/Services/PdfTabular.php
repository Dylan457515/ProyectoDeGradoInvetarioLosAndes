<?php

namespace App\Services;

use Dompdf\Canvas;
use Dompdf\Dompdf;

class PdfTabular
{
    private const MARGEN = 34;
    private const ESPACIO_CELDA = 5;
    private const TEXTO = [0.09, 0.17, 0.25];
    private const OSCURO = [0.09, 0.20, 0.30];
    private const SUAVE = [0.95, 0.97, 0.98];

    private Canvas $lienzo;
    private string $normal;
    private string $negrita;

    public function __construct(private Dompdf $pdf) {}

    public function dibujar(string $titulo, string $contexto, string $emitido, array $columnas,
        array $filas, ?string $total, array $identidad, ?string $logo): void
    {
        // Evita construir un árbol HTML y un mapa de celdas para todo el reporte.
        $this->pdf->loadHtml('<!doctype html><html lang="es"><head><title>'
            .htmlspecialchars($titulo, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'</title></head><body></body></html>', 'UTF-8');
        $this->pdf->render();
        $this->lienzo = $this->pdf->getCanvas();
        $this->normal = $this->pdf->getFontMetrics()->getFont('DejaVu Sans');
        $this->negrita = $this->pdf->getFontMetrics()->getFont('DejaVu Sans', 'bold');

        $ancho = $this->lienzo->get_width() - 2 * self::MARGEN;
        $peso = array_sum(array_column($columnas, 2));
        $anchos = array_map(fn ($columna) => $ancho * $columna[2] / $peso, $columnas);
        $tipos = array_column($columnas, 1);
        $pie = $this->lineas($identidad['pie'] ?? '', $ancho, $this->normal, 8);
        $limite = $this->lienzo->get_height() - 43 - count($pie) * 11;
        $resumen = count($filas).' registros'.($total ? ' · '.$total : '');
        $cabecera = fn () => $this->cabecera($titulo, $contexto, $emitido, $resumen, $identidad, $logo, $ancho, $columnas, $anchos);
        $y = $cabecera();

        foreach ($filas as $indice => $fila) {
            $celdas = [];
            foreach ($fila as $i => $valor) {
                $texto = match ($tipos[$i]) {
                    'fecha' => $valor->format('d/m/Y H:i'),
                    'dinero' => number_format($valor, 2),
                    'costo' => number_format($valor, 4),
                    default => (string) $valor,
                };
                $celdas[] = $this->lineas($texto, $anchos[$i] - 2 * self::ESPACIO_CELDA, $this->normal, 7.5);
            }
            $altura = $this->alturaFila($celdas);
            if ($y + $altura > $limite) {
                $this->lienzo->new_page();
                $y = $cabecera();
            }
            if ($indice % 2 === 1) {
                $this->lienzo->filled_rectangle(self::MARGEN, $y, $ancho, $altura, self::SUAVE);
            }
            $this->fila($y, $celdas, $anchos, $tipos, $this->normal, 7.5, self::TEXTO);
            $y += $altura;
            $this->lienzo->line(self::MARGEN, $y, self::MARGEN + $ancho, $y, [0.83, 0.88, 0.92], 0.35);
        }

        foreach ($pie as $i => $linea) {
            $this->lienzo->text(self::MARGEN, $y + 9 + $i * 11, $linea, $this->normal, 8, self::OSCURO);
        }
    }

    private function cabecera(string $titulo, string $contexto, string $emitido, string $resumen,
        array $identidad, ?string $logo, float $ancho, array $columnas, array $anchos): float
    {
        $color = array_map(fn ($valor) => hexdec($valor) / 255, str_split(ltrim($identidad['color'], '#'), 2));
        $this->lienzo->filled_rectangle(self::MARGEN, 28, $ancho, 4, $color);
        if ($logo) {
            $this->lienzo->image('data:image/png;base64,'.base64_encode($logo), self::MARGEN + $ancho - 46, 41, 46, 46);
        }
        $contacto = implode(' | ', array_filter([
            $identidad['nit'] ? 'NIT '.$identidad['nit'] : '', $identidad['direccion'], $identidad['telefono'],
        ]));
        $anchoTexto = $ancho - ($logo ? 60 : 0);
        $y = 40;
        foreach ([
            [$titulo, $this->negrita, 17], [$identidad['empresa'], $this->negrita, 10],
            [$contacto, $this->normal, 8], ['Emitido el '.$emitido.' · '.$contexto, $this->normal, 8],
            [$resumen, $this->negrita, 8],
        ] as [$texto, $fuente, $tamano]) {
            foreach ($this->lineas($texto, $anchoTexto, $fuente, $tamano) as $linea) {
                $this->lienzo->text(self::MARGEN, $y, $linea, $fuente, $tamano, self::TEXTO);
                $y += $tamano + 3;
            }
        }
        $y = max($y + 5, 95);
        $encabezados = [];
        foreach ($columnas as $i => $columna) {
            $encabezados[] = $this->lineas($columna[0], $anchos[$i] - 2 * self::ESPACIO_CELDA, $this->negrita, 8);
        }
        $altura = $this->alturaFila($encabezados);
        $this->lienzo->filled_rectangle(self::MARGEN, $y, $ancho, $altura, self::OSCURO);
        $this->fila($y, $encabezados, $anchos, array_column($columnas, 1), $this->negrita, 8, [1, 1, 1]);

        return $y + $altura;
    }

    private function alturaFila(array $celdas): int
    {
        return max(1, max(array_map('count', $celdas))) * 11 + 6;
    }

    private function fila(float $y, array $celdas, array $anchos, array $tipos, string $fuente, float $tamano, array $color): void
    {
        $x = self::MARGEN;
        foreach ($celdas as $i => $lineas) {
            foreach ($lineas as $j => $texto) {
                $inicio = in_array($tipos[$i], ['entero', 'dinero', 'costo'], true)
                    ? $x + $anchos[$i] - self::ESPACIO_CELDA - $this->lienzo->get_text_width($texto, $fuente, $tamano)
                    : $x + self::ESPACIO_CELDA;
                $this->lienzo->text($inicio, $y + 3 + $j * 11, $texto, $fuente, $tamano, $color);
            }
            $x += $anchos[$i];
        }
    }

    private function lineas(string $texto, float $ancho, string $fuente, float $tamano): array
    {
        $palabras = preg_split('/\s+/u', trim($texto), -1, PREG_SPLIT_NO_EMPTY);
        $lineas = [];
        $linea = '';
        foreach ($palabras as $palabra) {
            $siguiente = $linea === '' ? $palabra : $linea.' '.$palabra;
            if ($this->lienzo->get_text_width($siguiente, $fuente, $tamano) <= $ancho) {
                $linea = $siguiente;
                continue;
            }
            if ($linea !== '') {
                $lineas[] = $linea;
            }
            if ($this->lienzo->get_text_width($palabra, $fuente, $tamano) <= $ancho) {
                $linea = $palabra;
                continue;
            }

            $linea = '';
            foreach (mb_str_split($palabra) as $letra) {
                if ($linea !== '' && $this->lienzo->get_text_width($linea.$letra, $fuente, $tamano) > $ancho) {
                    $lineas[] = $linea;
                    $linea = '';
                }
                $linea .= $letra;
            }
        }
        if ($linea !== '') {
            $lineas[] = $linea;
        }

        return $lineas;
    }
}
