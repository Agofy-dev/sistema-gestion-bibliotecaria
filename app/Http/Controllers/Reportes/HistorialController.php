<?php

declare(strict_types=1);

namespace App\Http\Controllers\Reportes;

use App\Http\Controllers\Controller;
use App\Http\Requests\Reportes\ExportarHistorialRequest;
use App\Http\Requests\Reportes\ListarHistorialRequest;
use App\Models\Usuario;
use App\Services\Historial\ServicioHistorial;
use App\Services\Reportes\FormateadorExcel;
use App\Services\Reportes\FormateadorPdf;
use App\Services\Reportes\GeneradorReportes;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Spatie\Activitylog\Models\Activity;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * CU-19 · Consultar información histórica (solo Director).
 *
 * Pantalla de solo lectura: la fuente principal es `activity_log` y las
 * categorías de dominio consultan lecturas, inspecciones, incidencias,
 * sanciones y donaciones. La exportación reutiliza `GeneradorReportes`.
 */
final class HistorialController extends Controller
{
    public function __construct(
        private readonly ServicioHistorial $historial,
        private readonly GeneradorReportes $generador,
    ) {}

    public function listar(ListarHistorialRequest $request): View
    {
        $filtros = $request->validated();
        $categoria = $this->historial->categoria($filtros);

        return view('historial.listar', [
            'entradas' => $this->historial->paginar($filtros),
            'filtros' => $filtros + ['categoria' => $categoria],
            'categoria' => $categoria,
            'categorias' => ServicioHistorial::CATEGORIAS,
            'usuarios' => Usuario::query()
                ->orderBy('primer_apellido')
                ->orderBy('primer_nombre')
                ->get(),
            'eventos' => Activity::query()
                ->whereNotNull('event')
                ->distinct()
                ->orderBy('event')
                ->pluck('event'),
        ]);
    }

    public function exportar(ExportarHistorialRequest $request): BinaryFileResponse
    {
        $datos = $request->validated();

        $formateador = $datos['formato'] === 'pdf'
            ? new FormateadorPdf
            : new FormateadorExcel;

        $filtros = [
            'categoria' => $datos['categoria'] ?? ServicioHistorial::CATEGORIA_ACTIVIDAD,
            'desde' => $datos['desde'] ?? null,
            'hasta' => $datos['hasta'] ?? null,
            'usuario' => $datos['usuario'] ?? null,
            'evento' => $datos['evento'] ?? null,
            'entidad' => $datos['entidad'] ?? null,
        ];

        $ruta = $this->generador->generar(GeneradorReportes::TIPO_HISTORIAL, $filtros, $formateador);

        // RN-07: la exportación del histórico también queda auditada.
        activity()
            ->causedBy($request->user())
            ->useLog('historial')
            ->event('exportacion')
            ->withProperties([
                'categoria' => $filtros['categoria'],
                'formato' => $datos['formato'],
                'filtros' => array_filter($filtros, static fn ($valor): bool => $valor !== null && $valor !== ''),
            ])
            ->log('Historial exportado');

        $extension = $datos['formato'] === 'pdf' ? 'pdf' : 'xlsx';
        $tipoMime = $datos['formato'] === 'pdf'
            ? 'application/pdf'
            : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

        $nombreArchivo = sprintf(
            'historial-%s-%s.%s',
            $filtros['categoria'],
            Carbon::now()->format('Ymd-His'),
            $extension
        );

        return response()
            ->download($ruta, $nombreArchivo, ['Content-Type' => $tipoMime])
            ->deleteFileAfterSend(true);
    }
}
