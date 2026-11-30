<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Reports;

use App\Services\Reports\FormateadorExcel;
use App\Services\Reports\FormateadorPdf;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

/**
 * F6-T1 · PDF y Excel válidos a partir de los datos normalizados.
 */
class FormateadoresTest extends TestCase
{
    /**
     * @return array<string, mixed>
     */
    private function datos(): array
    {
        return [
            'tipo' => 'readings',
            'titulo' => 'Reporte de lecturas en sala',
            'descripcion' => 'Lecturas registradas, con su lector, ejemplar y estado actual.',
            'generado_en' => '30/11/2026 10:00',
            'filtros' => [
                ['etiqueta' => 'Desde', 'valor' => '01/11/2026'],
                ['etiqueta' => 'Estado', 'valor' => 'En sala'],
            ],
            'columnas' => [
                ['key' => 'id', 'label' => 'ID', 'width' => 8],
                ['key' => 'lector', 'label' => 'Lector', 'width' => 30],
                ['key' => 'obra', 'label' => 'Obra', 'width' => 40],
                ['key' => 'inicio', 'label' => 'Inicio', 'width' => 18],
                ['key' => 'estado', 'label' => 'Estado', 'width' => 14],
                ['key' => 'registrada_por', 'label' => 'Registrada por', 'width' => 28],
                ['key' => 'fin', 'label' => 'Fin', 'width' => 18],
            ],
            'filas' => [
                [
                    'id' => 1,
                    'lector' => 'Ana Pérez',
                    'obra' => 'Las formas del fuego',
                    'inicio' => '30/11/2026 08:15',
                    'fin' => '—',
                    'estado' => 'En sala',
                    'registrada_por' => 'Luis Gómez',
                ],
                [
                    'id' => 2,
                    'lector' => 'José Ramón',
                    'obra' => 'Cumaná y su historia',
                    'inicio' => '29/11/2026 09:00',
                    'fin' => '29/11/2026 11:30',
                    'estado' => 'Finalizada',
                    'registrada_por' => 'Luis Gómez',
                ],
            ],
        ];
    }

    public function test_genera_un_pdf_valido(): void
    {
        $path = (new FormateadorPdf())->formatear($this->datos());

        try {
            $this->assertFileExists($path);
            $this->assertGreaterThan(1000, filesize($path));
            $this->assertSame('%PDF', substr((string) file_get_contents($path, length: 4), 0, 4));
        } finally {
            @unlink($path);
        }
    }

    public function test_genera_un_excel_valido_con_la_tabla(): void
    {
        $path = (new FormateadorExcel())->formatear($this->datos());

        try {
            $this->assertFileExists($path);
            $this->assertGreaterThan(1000, filesize($path));
            $this->assertSame('PK', substr((string) file_get_contents($path, length: 2), 0, 2));

            $spreadsheet = IOFactory::load($path);
            $sheet = $spreadsheet->getActiveSheet();

            $this->assertSame('Reporte de lecturas en sala', $sheet->getCell('A2')->getValue());
            $this->assertSame('ID', $sheet->getCell('A6')->getValue());
            $this->assertSame('Lector', $sheet->getCell('B6')->getValue());
            $this->assertSame('Ana Pérez', $sheet->getCell('B7')->getValue());
            $this->assertSame('José Ramón', $sheet->getCell('B8')->getValue());

            $spreadsheet->disconnectWorksheets();
        } finally {
            @unlink($path);
        }
    }
}
