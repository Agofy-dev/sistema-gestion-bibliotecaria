<?php

declare(strict_types=1);

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Http\Requests\Reports\ExportHistoryRequest;
use App\Http\Requests\Reports\IndexHistoryRequest;
use App\Models\Usuario;
use App\Services\History\HistoryService;
use App\Services\Reports\FormateadorExcel;
use App\Services\Reports\FormateadorPdf;
use App\Services\Reports\GeneradorReportes;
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
final class HistoryController extends Controller
{
    public function __construct(
        private readonly HistoryService $historial,
        private readonly GeneradorReportes $generador,
    ) {}

    public function index(IndexHistoryRequest $request): View
    {
        $filtros = $request->validated();
        $categoria = $this->historial->categoria($filtros);

        return view('history.index', [
            'entries' => $this->historial->paginate($filtros),
            'filtros' => $filtros + ['categoria' => $categoria],
            'categoria' => $categoria,
            'categorias' => HistoryService::CATEGORIAS,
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

    public function export(ExportHistoryRequest $request): BinaryFileResponse
    {
        $data = $request->validated();

        $formateador = $data['formato'] === 'pdf'
            ? new FormateadorPdf
            : new FormateadorExcel;

        $filtros = [
            'categoria' => $data['categoria'] ?? HistoryService::CATEGORIA_ACTIVITY,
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
