<?php

declare(strict_types=1);

namespace App\Services\Reportes;

/**
 * Contrato de salida de un reporte (diagrama de clases).
 *
 * El formateador recibe los datos ya consultados por `GeneradorReportes` y
 * devuelve la ruta absoluta del archivo generado. No conoce HTTP ni el
 * controlador: el envío al navegador es responsabilidad de la capa web.
 */
interface FormateadorReporte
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
     * @return string Ruta absoluta del archivo generado
     */
    public function formatear(array $datos): string;
}
