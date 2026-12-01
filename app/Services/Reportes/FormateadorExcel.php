<?php

declare(strict_types=1);

namespace App\Services\Reportes;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Salida Excel (.xlsx) de los reportes (CU-18).
 *
 * Genera una hoja con la identidad institucional en la cabecera, la tabla de
 * datos, filtros aplicados y formato legible. El archivo se escribe en
 * `storage/app/reportes/`; la capa web lo descarga y lo elimina.
 */
final class FormateadorExcel implements FormateadorReporte
{
    /**
     * @param array{
     *     tipo: string,
     *     titulo: string,
     *     descripcion: string,
     *     generado_en: string,
     *     filtros: array<int, array{etiqueta: string, valor: string}>,
     *     columnas: array<int, array{key: string, label: string, width?: int}>,
     *     filas: array<int, array<string, string|int|float|null>>
     * } $datos
     */
    public function formatear(array $datos): string
    {
        $hojaCalculo = new Spreadsheet;
        $hoja = $hojaCalculo->getActiveSheet();
        $hoja->setTitle($this->tituloHoja($datos['titulo']));

        $numeroColumnas = max(1, count($datos['columnas']));
        $ultimaColumna = Coordinate::stringFromColumnIndex($numeroColumnas);

        $hoja->mergeCells("A1:{$ultimaColumna}1");
        $hoja->setCellValue('A1', 'Biblioteca de la Casa Ramos Sucre');
        $hoja->getStyle('A1')->getFont()->setBold(true)->setSize(14)->getColor()->setARGB('FF295458');
        $hoja->getRowDimension(1)->setRowHeight(22);

        $hoja->mergeCells("A2:{$ultimaColumna}2");
        $hoja->setCellValue('A2', $datos['titulo']);
        $hoja->getStyle('A2')->getFont()->setBold(true)->setSize(16);

        $hoja->mergeCells("A3:{$ultimaColumna}3");
        $hoja->setCellValue('A3', $datos['descripcion']);
        $hoja->getStyle('A3')->getFont()->setItalic(true)->setSize(10)->getColor()->setARGB('FF295458');

        $metadatos = 'Generado: '.$datos['generado_en'];

        foreach ($datos['filtros'] as $filtro) {
            $metadatos .= ' · '.$filtro['etiqueta'].': '.$filtro['valor'];
        }

        $hoja->mergeCells("A4:{$ultimaColumna}4");
        $hoja->setCellValue('A4', $metadatos);
        $hoja->getStyle('A4')->getFont()->setSize(9)->getColor()->setARGB('FF295458');

        $filaEncabezado = 6;
        foreach ($datos['columnas'] as $index => $columna) {
            $letra = Coordinate::stringFromColumnIndex($index + 1);
            $hoja->setCellValue($letra.$filaEncabezado, $columna['label']);
            $hoja->getColumnDimension($letra)->setWidth((float) ($columna['width'] ?? 18));
        }

        $hoja->getStyle("A{$filaEncabezado}:{$ultimaColumna}{$filaEncabezado}")->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => ['argb' => 'FFFAF7EF'],
                'size' => 10,
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['argb' => 'FF295458'],
            ],
            'alignment' => [
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FF295458']],
            ],
        ]);
        $hoja->getRowDimension($filaEncabezado)->setRowHeight(28);

        $filaActual = $filaEncabezado + 1;

        foreach ($datos['filas'] as $fila) {
            foreach ($datos['columnas'] as $index => $columna) {
                $letra = Coordinate::stringFromColumnIndex($index + 1);
                $valor = $fila[$columna['key']] ?? '—';
                $hoja->setCellValueExplicit(
                    $letra.$filaActual,
                    mb_substr((string) $valor, 0, 32000),
                    DataType::TYPE_STRING
                );
            }

            $filaActual++;
        }

        $ultimaFila = max($filaEncabezado + 1, $filaActual - 1);

        $hoja->getStyle("A{$filaEncabezado}:{$ultimaColumna}{$ultimaFila}")->applyFromArray([
            'alignment' => [
                'vertical' => Alignment::VERTICAL_TOP,
                'wrapText' => true,
            ],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FFD9D0C6']],
            ],
        ]);

        if ($filaActual > $filaEncabezado + 1) {
            $hoja->setAutoFilter("A{$filaEncabezado}:{$ultimaColumna}{$ultimaFila}");
        }

        $hoja->freezePane('A'.($filaEncabezado + 1));
        $hoja->getStyle("A{$filaEncabezado}:{$ultimaColumna}{$filaEncabezado}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

        $ruta = ArchivoReporte::ruta($datos['tipo'], 'xlsx');

        $escritor = new Xlsx($hojaCalculo);
        $escritor->save($ruta);

        $hojaCalculo->disconnectWorksheets();

        return $ruta;
    }

    private function tituloHoja(string $titulo): string
    {
        $limpio = str_replace(['*', ':', '/', '\\', '?', '[', ']'], ' ', $titulo);

        return mb_substr(trim($limpio), 0, 31) ?: 'Reporte';
    }
}
