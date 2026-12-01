<?php

declare(strict_types=1);

namespace App\Http\Controllers\Sanctions;

use App\Exceptions\ExcepcionReglaNegocio;
use App\Http\Controllers\Controller;
use App\Http\Requests\Sanctions\CloseSanctionRequest;
use App\Http\Requests\Sanctions\IndexSanctionRequest;
use App\Http\Requests\Sanctions\StoreSanctionRequest;
use App\Models\Incident;
use App\Models\Sanction;
use App\Models\SanctionRule;
use App\Models\Usuario;
use App\Services\SanctionService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Gestión de sanciones (RF-20).
 *
 * Solo el Director accede (`gestionar_incidencias_sanciones`). La aplicación y el
 * cierre delegarán siempre en `SanctionService`; el controlador orquesta.
 */
class SanctionController extends Controller
{
    public function __construct(private SanctionService $sanctions)
    {
    }

    public function index(IndexSanctionRequest $request): View
    {
        $filters = $request->filters();

        $sanctions = Sanction::query()
            ->with(['incident.reader', 'rule', 'decidedBy', 'permissions'])
            ->when($filters['estado'] !== '', fn (Builder $query) => $query->where('estado', $filters['estado']))
            ->when($filters['medida'] !== '', fn (Builder $query) => $query->where('medida_instantanea', $filters['medida']))
            ->when(
                $filters['reader'] !== '',
                function (Builder $query) use ($filters): void {
                    $pattern = $this->pattern($filters['reader']);

                    $query->whereHas('incident.reader', function (Builder $reader) use ($pattern): void {
                        $reader->where(function (Builder $inner) use ($pattern): void {
                            foreach (['primer_nombre', 'segundo_nombre', 'primer_apellido', 'segundo_apellido', 'cedula'] as $column) {
                                $inner->orWhereRaw("LOWER({$column}) LIKE ? ESCAPE '\\'", [$pattern]);
                            }
                        });
                    });
                }
            )
            ->orderByDesc('aplicada_en')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('sanctions.index', compact('sanctions', 'filters'));
    }

    public function show(Sanction $sanction): View
    {
        $sanction->load([
            'incident.reader',
            'incident.registeredBy',
            'incident.ejemplar.libro',
            'rule',
            'decidedBy',
            'closedBy',
            'permissions',
        ]);

        return view('sanctions.show', compact('sanction'));
    }

    public function store(StoreSanctionRequest $request): RedirectResponse
    {
        $data = $request->validated();

        /** @var Incident $incident */
        $incident = Incident::query()->findOrFail($data['incidencia_id']);
        /** @var SanctionRule $rule */
        $rule = SanctionRule::query()->findOrFail($data['regla_sancion_id']);
        /** @var Usuario $director */
        $director = $request->user();

        try {
            $sanction = $this->sanctions->apply($incident, $rule, $director);
        } catch (ExcepcionReglaNegocio $exception) {
            throw ValidationException::withMessages([
                $exception->campo => $exception->getMessage(),
            ]);
        }

        return redirect()
            ->route('sanctions.show', $sanction)
            ->with('success', 'Sanción aplicada y registrada con su instantánea.');
    }

    public function close(CloseSanctionRequest $request, Sanction $sanction): RedirectResponse
    {
        $data = $request->validated();

        /** @var Usuario $director */
        $director = $request->user();

        try {
            $this->sanctions->close($sanction, $director, $data['outcome']);
        } catch (ExcepcionReglaNegocio $exception) {
            throw ValidationException::withMessages([
                $exception->campo => $exception->getMessage(),
            ]);
        }

        return redirect()
            ->route('sanctions.show', $sanction)
            ->with('success', 'Sanción cerrada correctamente.');
    }

    private function pattern(string $term): string
    {
        return '%'.mb_strtolower(addcslashes(trim($term), '%_\\'), 'UTF-8').'%';
    }
}
