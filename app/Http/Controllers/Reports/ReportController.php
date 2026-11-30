<?php

declare(strict_types=1);

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Http\Requests\Reports\ExportReportRequest;
use App\Services\Reports\FormateadorExcel;
use App\Services\Reports\FormateadorPdf;
use App\Services\Reports\GeneradorReportes;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * CU-18 · Gestionar reportes (solo Director, `manage_reports`).
 *
 * El controlador solo orquesta: recibe filtros validados, delega en
 * `GeneradorReportes` y devuelve el archivo generado. El archivo se elimina
 * después de enviarlo y nunca se sirve desde `public/`.
 */
final class ReportController extends Controller
{
    public function __construct(private readonly GeneradorReportes $generador)
    {
    }

    public function index(Request $request): View
    {
        $tipos = $this->generador->tipos();
        $tipo = $this->queryString($request, 'tipo') ?? GeneradorReportes::TIPO_READINGS;

        if (! array_key_exists($tipo, $tipos)) {
            $tipo = GeneradorReportes::TIPO_READINGS;
        }

        $estados = [];

        foreach (array_keys($tipos) as $key) {
            $estados[$key] = $this->generador->estados($key);
        }

        return view('reports.index', [
            'tipos' => $tipos,
            'tipoSeleccionado' => $tipo,
            'estados' => $estados,
            'filtros' => [
                'desde' => $this->queryString($request, 'desde'),
                'hasta' => $this->queryString($request, 'hasta'),
                'estado' => $this->queryString($request, 'estado'),
                'entidad' => $this->queryString($request, 'entidad'),
            ],
        ]);
    }

    /**
     * Lee un filtro de la URL sin aceptar arreglos ni valores vacíos.
     */
    private function queryString(Request $request, string $key): ?string
    {
        $value = $request->query($key);

        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        return trim($value);
    }

    public function export(ExportReportRequest $request): BinaryFileResponse
    {
        $data = $request->validated();

        $formateador = $data['formato'] === 'pdf'
            ? new FormateadorPdf()
            : new FormateadorExcel();

        $filtros = [
            'desde' => $data['desde'] ?? null,
            'hasta' => $data['hasta'] ?? null,
            'estado' => $data['estado'] ?? null,
            'entidad' => $data['entidad'] ?? null,
        ];

        $path = $this->generador->generar($data['tipo'], $filtros, $formateador);

        // RN-07 / CU-18: toda exportación queda atribuida a su causante.
        activity()
            ->causedBy($request->user())
            ->useLog('reports')
            ->event('export')
            ->withProperties([
                'tipo' => $data['tipo'],
                'formato' => $data['formato'],
                'filtros' => array_filter($filtros, static fn ($value): bool => $value !== null && $value !== ''),
            ])
            ->log('Reporte exportado');

        $extension = $data['formato'] === 'pdf' ? 'pdf' : 'xlsx';
        $mime = $data['formato'] === 'pdf'
            ? 'application/pdf'
            : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

        $filename = sprintf(
            'reporte-%s-%s.%s',
            $data['tipo'],
            Carbon::now()->format('Ymd-His'),
            $extension
        );

        return response()
            ->download($path, $filename, ['Content-Type' => $mime])
            ->deleteFileAfterSend(true);
    }
}
