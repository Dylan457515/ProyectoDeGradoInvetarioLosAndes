<?php

namespace App\Services;

use DateTimeInterface;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\MemoryDrawing;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ArchivoReporte
{
    public function __construct(private Marca $marca) {}

    public function entregar(string $formato, string $titulo, string $contexto, array $columnas, array $filas, ?string $total = null)
    {
        ini_set('memory_limit', '384M');
        $identidad = $this->marca->datos();
        $logo = $this->marca->visible('reportes') ? $this->marca->imagen() : null;
        $nombre = Str::slug($titulo).'-'.now()->format('Y-m-d');
        $emitido = now()->format('d/m/Y H:i');
        $horizontal = count($columnas) >= 7;
        if ($formato === 'xlsx') {
            return $this->excel($nombre, $titulo, $contexto, $emitido, $columnas, $filas, $total, $identidad, $logo);
        }

        $paraImprimir = $formato === 'imprimir';
        $vista = view('admin.reportes.documento',
            compact('titulo', 'contexto', 'columnas', 'filas', 'total', 'logo', 'identidad', 'emitido', 'horizontal', 'paraImprimir'));
        if ($paraImprimir) {
            return $vista;
        }

        $pdf = new Dompdf(new Options([
            'isRemoteEnabled' => false, 'defaultFont' => 'DejaVu Sans', 'defaultMediaType' => 'print',
        ]));
        $pdf->setPaper($identidad['papel'], $horizontal ? 'landscape' : 'portrait');
        if (count($filas) > 400) {
            (new PdfTabular($pdf))->dibujar($titulo, $contexto, $emitido, $columnas, $filas, $total, $identidad, $logo);
        } else {
            $pdf->loadHtml($vista->render(), 'UTF-8');
            $pdf->render();
        }

        $lienzo = $pdf->getCanvas();
        $lienzo->page_text(34, $lienzo->get_height() - 27, 'Página {PAGE_NUM} de {PAGE_COUNT}',
            $pdf->getFontMetrics()->getFont('DejaVu Sans'), 8, [0.27, 0.33, 0.42]);
        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$nombre.'.pdf"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function excel(string $nombre, string $titulo, string $contexto, string $emitido, array $columnas,
        array $filas, ?string $total, array $identidad, ?string $logo)
    {
        $libro = new Spreadsheet();
        $libro->getProperties()->setCreator($identidad['empresa'])->setTitle($titulo);
        $hoja = $libro->getActiveSheet();
        $hoja->setTitle('Reporte')->setShowGridlines(false);
        $ultima = Coordinate::stringFromColumnIndex(count($columnas));
        $hoja->getPageSetup()->setPaperSize($identidad['papel'] === 'letter' ? PageSetup::PAPERSIZE_LETTER : PageSetup::PAPERSIZE_A4)
            ->setOrientation(count($columnas) >= 7 ? PageSetup::ORIENTATION_LANDSCAPE : PageSetup::ORIENTATION_PORTRAIT)
            ->setFitToWidth(1)->setFitToHeight(0)->setRowsToRepeatAtTopByStartAndEnd(6, 6);
        $hoja->setCellValueExplicit('A1', $titulo, DataType::TYPE_STRING);
        $hoja->setCellValueExplicit('A2', $identidad['empresa'].' | '.$emitido, DataType::TYPE_STRING);
        $hoja->setCellValueExplicit('A3', $contexto, DataType::TYPE_STRING);
        $hoja->setCellValueExplicit('A4', count($filas).' registros'.($total ? ' | '.$total : ''), DataType::TYPE_STRING);
        $hoja->getStyle('A1')->getFont()->setSize(18)->setBold(true)->getColor()->setRGB('16324B');
        $hoja->getRowDimension(1)->setRowHeight(30);
        $hoja->fromArray(array_column($columnas, 0), null, 'A6');
        $hoja->getStyle("A6:{$ultima}6")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '17324D']],
        ]);
        $hoja->getRowDimension(6)->setRowHeight(22);
        foreach ($columnas as $i => [, $tipo, $ancho]) {
            $columna = Coordinate::stringFromColumnIndex($i + 1);
            $hoja->getColumnDimension($columna)->setWidth($ancho);
            foreach ($filas as $fila => $valores) {
                $celda = $columna.($fila + 7);
                $valor = $valores[$i];
                if ($valor instanceof DateTimeInterface) {
                    $hoja->setCellValue($celda, Date::PHPToExcel($valor));
                } elseif ($tipo === 'texto') {
                    $hoja->setCellValueExplicit($celda, (string) $valor, DataType::TYPE_STRING);
                } else {
                    $hoja->setCellValue($celda, $valor);
                }
            }
            $formato = match ($tipo) {
                'fecha' => 'dd/mm/yyyy hh:mm', 'costo' => '"Bs. "#,##0.0000',
                'dinero' => '"Bs. "#,##0.00', 'entero' => '#,##0', default => null,
            };
            if ($formato && $filas) {
                $hoja->getStyle("{$columna}7:{$columna}".(count($filas) + 6))->getNumberFormat()->setFormatCode($formato);
            }
        }
        $hoja->setAutoFilter("A6:{$ultima}".max(7, count($filas) + 6));
        $hoja->freezePane('A7');
        if ($logo) {
            $imagen = imagecreatefromstring($logo);
            imagesavealpha($imagen, true);
            $dibujo = new MemoryDrawing();
            $dibujo->setImageResource($imagen);
            $dibujo->setRenderingFunction(MemoryDrawing::RENDERING_PNG);
            $dibujo->setMimeType(MemoryDrawing::MIMETYPE_PNG);
            $dibujo->setHeight(42);
            $dibujo->setCoordinates($ultima.'1');
            $dibujo->setOffsetX(8);
            $dibujo->setWorksheet($hoja);
        }
        return response()->streamDownload(function () use ($libro) {
            (new Xlsx($libro))->save('php://output');
            $libro->disconnectWorksheets();
        }, $nombre.'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
