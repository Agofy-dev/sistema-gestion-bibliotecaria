<?php

declare(strict_types=1);

namespace App\Services\Reportes;

use Dompdf\Dompdf;
use Dompdf\Options;

/**
 * Salida PDF de los reportes (CU-18).
 *
 * Construye un HTML autocontenido con la identidad institucional y lo convierte
 * con dompdf. El archivo se escribe en `storage/app/reportes/`; la capa web lo
 * descarga y lo elimina.
 */
final class FormateadorPdf implements FormateadorReporte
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
        $opciones = new Options;
        $opciones->set('defaultFont', 'DejaVu Sans');
        $opciones->set('isRemoteEnabled', false);
        $opciones->set('isHtml5ParserEnabled', true);

        $documento = new Dompdf($opciones);
        $documento->loadHtml($this->plantillaHtml($datos), 'UTF-8');
        $documento->setPaper('A4', count($datos['columnas']) > 6 ? 'landscape' : 'portrait');
        $documento->render();

        $ruta = ArchivoReporte::ruta($datos['tipo'], 'pdf');

        file_put_contents($ruta, $documento->output());

        return $ruta;
    }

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
    private function plantillaHtml(array $datos): string
    {
        $columnas = $datos['columnas'];
        $anchoTotal = max(1, array_sum(array_map(
            static fn (array $columna): int => (int) ($columna['width'] ?? 18),
            $columnas
        )));

        $grupoColumnas = '';
        foreach ($columnas as $columna) {
            $porcentaje = ((int) ($columna['width'] ?? 18)) / $anchoTotal * 100;
            $grupoColumnas .= sprintf('<col style="width: %.2f%%">', $porcentaje);
        }

        $encabezado = '';
        foreach ($columnas as $columna) {
            $encabezado .= '<th>'.$this->escapar($columna['label']).'</th>';
        }

        $cuerpo = '';
        foreach ($datos['filas'] as $fila) {
            $cuerpo .= '<tr>';
            foreach ($columnas as $columna) {
                $cuerpo .= '<td>'.$this->escapar((string) ($fila[$columna['key']] ?? '—')).'</td>';
            }
            $cuerpo .= '</tr>';
        }

        if ($cuerpo === '') {
            $cuerpo = '<tr><td class="empty" colspan="'.count($columnas).'">Sin registros para los filtros seleccionados.</td></tr>';
        }

        $filtros = '';
        foreach ($datos['filtros'] as $filtro) {
            $filtros .= sprintf(
                '<span class="chip"><strong>%s:</strong> %s</span>',
                $this->escapar($filtro['etiqueta']),
                $this->escapar($filtro['valor'])
            );
        }

        if ($filtros === '') {
            $filtros = '<span class="chip">Sin filtros aplicados: reporte completo.</span>';
        }

        return <<<HTML
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>{$this->escapar($datos['titulo'])}</title>
<style>
    @page { margin: 24px 28px 32px 28px; }
    * { box-sizing: border-box; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 9px; color: #0A0A0A; margin: 0; }
    .brand { border-bottom: 2px solid #295458; padding-bottom: 8px; margin-bottom: 14px; }
    .brand .institution { font-size: 13px; font-weight: bold; color: #295458; letter-spacing: .4px; }
    .brand .subtitle { font-size: 8px; color: #295458; margin-top: 2px; }
    h1 { font-size: 16px; margin: 0 0 4px; color: #0A0A0A; }
    .description { font-size: 9px; color: #295458; margin: 0 0 10px; }
    .meta { margin-bottom: 12px; }
    .chip { display: inline-block; border: 1px solid #D9D0C6; background: #FAF7EF; border-radius: 3px; padding: 3px 6px; margin: 0 4px 4px 0; font-size: 8px; }
    table { width: 100%; border-collapse: collapse; }
    thead { display: table-header-group; }
    th { background: #295458; color: #FAF7EF; text-align: left; padding: 5px 5px; font-size: 8px; border: 1px solid #295458; }
    td { border: 1px solid #D9D0C6; padding: 4px 5px; vertical-align: top; }
    tbody tr:nth-child(even) td { background: #FAF7EF; }
    .empty { text-align: center; padding: 18px; color: #295458; font-style: italic; }
    .footer { margin-top: 14px; border-top: 1px solid #D9D0C6; padding-top: 6px; font-size: 7px; color: #295458; }
</style>
</head>
<body>
    <div class="brand">
        <div class="institution">Biblioteca de la Casa Ramos Sucre</div>
        <div class="subtitle">Casa Ramos Sucre · Cumaná · Universidad de Oriente</div>
    </div>

    <h1>{$this->escapar($datos['titulo'])}</h1>
    <p class="description">{$this->escapar($datos['descripcion'])}</p>

    <div class="meta">
        <span class="chip"><strong>Generado:</strong> {$this->escapar($datos['generado_en'])}</span>
        {$filtros}
    </div>

    <table>
        <colgroup>{$grupoColumnas}</colgroup>
        <thead><tr>{$encabezado}</tr></thead>
        <tbody>{$cuerpo}</tbody>
    </table>

    <div class="footer">
        Documento generado por el Sistema de Gestión Bibliotecaria. Uso interno de la Dirección.
    </div>
</body>
</html>
HTML;
    }

    private function escapar(string $valor): string
    {
        return htmlspecialchars($valor, ENT_QUOTES, 'UTF-8');
    }
}
