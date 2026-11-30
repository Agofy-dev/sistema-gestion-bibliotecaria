<?php

declare(strict_types=1);

namespace App\Services\Reports;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Salida Excel (.xlsx) de los reportes (CU-18).
 *
 * Genera una hoja con la identidad institucional en la cabecera, la tabla de
 * datos, filtros aplicados y formato legible. El archivo se escribe en
 * `storage/app/reports/`; la capa web lo descarga y lo elimina.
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
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle($this->sheetTitle($datos['titulo']));

        $columnCount = max(1, count($datos['columnas']));
        $lastColumn = Coordinate::stringFromColumnIndex($columnCount);

        $sheet->mergeCells("A1:{$lastColumn}1");
        $sheet->setCellValue('A1', 'Biblioteca de la Casa Ramos Sucre');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14)->getColor()->setARGB('FF295458');
        $sheet->getRowDimension(1)->setRowHeight(22);

        $sheet->mergeCells("A2:{$lastColumn}2");
        $sheet->setCellValue('A2', $datos['titulo']);
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(16);

        $sheet->mergeCells("A3:{$lastColumn}3");
        $sheet->setCellValue('A3', $datos['descripcion']);
        $sheet->getStyle('A3')->getFont()->setItalic(true)->setSize(10)->getColor()->setARGB('FF295458');

        $metadata = 'Generado: '.$datos['generado_en'];

        foreach ($datos['filtros'] as $filtro) {
            $metadata .= ' · '.$filtro['etiqueta'].': '.$filtro['valor'];
        }

        $sheet->mergeCells("A4:{$lastColumn}4");
        $sheet->setCellValue('A4', $metadata);
        $sheet->getStyle('A4')->getFont()->setSize(9)->getColor()->setARGB('FF295458');

        $headerRow = 6;
        foreach ($datos['columnas'] as $index => $column) {
            $letter = Coordinate::stringFromColumnIndex($index + 1);
            $sheet->setCellValue($letter.$headerRow, $column['label']);
            $sheet->getColumnDimension($letter)->setWidth((float) ($column['width'] ?? 18));
        }

        $sheet->getStyle("A{$headerRow}:{$lastColumn}{$headerRow}")->applyFromArray([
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
        $sheet->getRowDimension($headerRow)->setRowHeight(28);

        $row = $headerRow + 1;

        foreach ($datos['filas'] as $fila) {
            foreach ($datos['columnas'] as $index => $column) {
                $letter = Coordinate::stringFromColumnIndex($index + 1);
                $value = $fila[$column['key']] ?? '—';
                $sheet->setCellValueExplicit(
                    $letter.$row,
                    mb_substr((string) $value, 0, 32000),
                    \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING
                );
            }

            $row++;
        }

        $lastRow = max($headerRow + 1, $row - 1);

        $sheet->getStyle("A{$headerRow}:{$lastColumn}{$lastRow}")->applyFromArray([
            'alignment' => [
                'vertical' => Alignment::VERTICAL_TOP,
                'wrapText' => true,
            ],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FFD9D0C6']],
            ],
        ]);

        if ($row > $headerRow + 1) {
            $sheet->setAutoFilter("A{$headerRow}:{$lastColumn}{$lastRow}");
        }

        $sheet->freezePane('A'.($headerRow + 1));
        $sheet->getStyle("A{$headerRow}:{$lastColumn}{$headerRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

        $path = ReportFile::path($datos['tipo'], 'xlsx');

        $writer = new Xlsx($spreadsheet);
        $writer->save($path);

        $spreadsheet->disconnectWorksheets();

        return $path;
    }

    private function sheetTitle(string $title): string
    {
        $clean = str_replace(['*', ':', '/', '\\', '?', '[', ']'], ' ', $title);

        return mb_substr(trim($clean), 0, 31) ?: 'Reporte';
    }
}
