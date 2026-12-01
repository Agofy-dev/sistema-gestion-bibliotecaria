<?php

declare(strict_types=1);

namespace App\Http\Controllers\Reportes;

use App\Http\Controllers\Controller;
use App\Http\Requests\Reportes\ExportarReporteRequest;
use App\Services\Reportes\FormateadorExcel;
use App\Services\Reportes\FormateadorPdf;
use App\Services\Reportes\GeneradorReportes;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * CU-18 · Gestionar reportes (solo Director, `gestionar_reportes`).
 *
 * El controlador solo orquesta: recibe filtros validados, delega en
 * `GeneradorReportes` y devuelve el archivo generado. El archivo se elimina
 * después de enviarlo y nunca se sirve desde `public/`.
 */
final class ReporteController extends Controller
{
    public function __construct(private readonly GeneradorReportes $generador) {}

    public function listar(Request $request): View
    {
        $tipos = $this->generador->tipos();
        $tipo = $this->filtroUrl($request, 'tipo') ?? GeneradorReportes::TIPO_LECTURAS;

        if (! array_key_exists($tipo, $tipos)) {
            $tipo = GeneradorReportes::TIPO_LECTURAS;
        }

        $estados = [];

        foreach (array_keys($tipos) as $clave) {
            $estados[$clave] = $this->generador->estados($clave);
        }

        return view('reportes.listar', [
            'tipos' => $tipos,
            'tipoSeleccionado' => $tipo,
            'estados' => $estados,
            'filtros' => [
                'desde' => $this->filtroUrl($request, 'desde'),
                'hasta' => $this->filtroUrl($request, 'hasta'),
                'estado' => $this->filtroUrl($request, 'estado'),
                'entidad' => $this->filtroUrl($request, 'entidad'),
            ],
        ]);
    }

    /**
     * Lee un filtro de la URL sin aceptar arreglos ni valores vacíos.
     */
    private function filtroUrl(Request $request, string $clave): ?string
    {
        $valor = $request->query($clave);

        if (! is_string($valor) || trim($valor) === '') {
            return null;
        }

        return trim($valor);
    }

    public function exportar(ExportarReporteRequest $request): BinaryFileResponse
    {
        $datos = $request->validated();

        $formateador = $datos['formato'] === 'pdf'
            ? new FormateadorPdf
            : new FormateadorExcel;

        $filtros = [
            'desde' => $datos['desde'] ?? null,
            'hasta' => $datos['hasta'] ?? null,
            'estado' => $datos['estado'] ?? null,
            'entidad' => $datos['entidad'] ?? null,
        ];

        $ruta = $this->generador->generar($datos['tipo'], $filtros, $formateador);

        // RN-07 / CU-18: toda exportación queda atribuida a su causante.
        activity()
            ->causedBy($request->user())
            ->useLog('reportes')
            ->event('exportacion')
            ->withProperties([
                'tipo' => $datos['tipo'],
                'formato' => $datos['formato'],
                'filtros' => array_filter($filtros, static fn ($valor): bool => $valor !== null && $valor !== ''),
            ])
            ->log('Reporte exportado');

        $extension = $datos['formato'] === 'pdf' ? 'pdf' : 'xlsx';
        $tipoMime = $datos['formato'] === 'pdf'
            ? 'application/pdf'
            : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

        $nombreArchivo = sprintf(
            'reporte-%s-%s.%s',
            $datos['tipo'],
            Carbon::now()->format('Ymd-His'),
            $extension
        );

        return response()
            ->download($ruta, $nombreArchivo, ['Content-Type' => $tipoMime])
            ->deleteFileAfterSend(true);
    }
}
