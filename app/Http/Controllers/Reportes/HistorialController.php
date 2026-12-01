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
            'entries' => $this->historial->paginate($filtros),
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
        $data = $request->validated();

        $formateador = $data['formato'] === 'pdf'
            ? new FormateadorPdf
            : new FormateadorExcel;

        $filtros = [
            'categoria' => $data['categoria'] ?? ServicioHistorial::CATEGORIA_ACTIVITY,
            'desde' => $data['desde'] ?? null,
            'hasta' => $data['hasta'] ?? null,
            'usuario' => $data['usuario'] ?? null,
            'evento' => $data['evento'] ?? null,
            'entidad' => $data['entidad'] ?? null,
        ];

        $path = $this->generador->generar(GeneradorReportes::TIPO_HISTORY, $filtros, $formateador);

        // RN-07: la exportación del histórico también queda auditada.
        activity()
            ->causedBy($request->user())
            ->useLog('history')
            ->event('export')
            ->withProperties([
                'categoria' => $filtros['categoria'],
                'formato' => $data['formato'],
                'filtros' => array_filter($filtros, static fn ($value): bool => $value !== null && $value !== ''),
            ])
            ->log('Historial exportado');

        $extension = $data['formato'] === 'pdf' ? 'pdf' : 'xlsx';
        $mime = $data['formato'] === 'pdf'
            ? 'application/pdf'
            : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

        $filename = sprintf(
            'historial-%s-%s.%s',
            $filtros['categoria'],
            Carbon::now()->format('Ymd-His'),
            $extension
        );

        return response()
            ->download($path, $filename, ['Content-Type' => $mime])
            ->deleteFileAfterSend(true);
    }
}
