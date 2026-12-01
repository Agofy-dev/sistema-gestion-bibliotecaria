<?php

declare(strict_types=1);

namespace App\Http\Controllers\Sanctions;

use App\Http\Controllers\Controller;
use App\Http\Requests\Sanctions\IndexIncidentRequest;
use App\Http\Requests\Sanctions\StoreIncidentRequest;
use App\Models\Ejemplar;
use App\Models\Incident;
use App\Models\Lectura;
use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Incidencias (RF-20, RN-10, RN-11).
 *
 * Solo el Director accede: las rutas exigen `gestionar_incidencias_sanciones`. Una
 * incidencia no se elimina y no genera sanción por sí sola; el Director decide
 * después entre sancionar o cerrar con `SIN_SANCION`.
 */
class IncidentController extends Controller
{
    public function index(IndexIncidentRequest $request): View
    {
        $filters = $request->filters();

        $incidents = Incident::query()
            ->with(['reader', 'registeredBy', 'ejemplar.libro', 'sanction'])
            ->when($filters['estado'] !== '', fn (Builder $query) => $query->where('estado', $filters['estado']))
            ->when(
                $filters['reader'] !== '',
                function (Builder $query) use ($filters): void {
                    $pattern = $this->pattern($filters['reader']);

                    $query->whereHas('reader', function (Builder $reader) use ($pattern): void {
                        $reader->where(function (Builder $inner) use ($pattern): void {
                            foreach (['primer_nombre', 'segundo_nombre', 'primer_apellido', 'segundo_apellido', 'cedula'] as $column) {
                                $inner->orWhereRaw("LOWER({$column}) LIKE ? ESCAPE '\\'", [$pattern]);
                            }
                        });
                    });
                }
            )
            ->orderByDesc('ocurrida_en')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('incidents.index', compact('incidents', 'filters'));
    }

    public function create(): View
    {
        $lectorRoleId = Rol::porClave('lector')?->id;

        $readers = Usuario::query()
            ->when($lectorRoleId !== null, fn (Builder $query) => $query->where('rol_id', $lectorRoleId))
            ->where('estado', Usuario::ESTADO_ACTIVA)
            ->orderBy('primer_apellido')
            ->orderBy('primer_nombre')
            ->limit(200)
            ->get();

        $readings = Lectura::query()
            ->with(['lector', 'ejemplar.libro'])
            ->orderByDesc('iniciada_en')
            ->orderByDesc('id')
            ->limit(200)
            ->get();

        $ejemplares = Ejemplar::query()
            ->with('libro')
            ->orderBy('id')
            ->limit(200)
            ->get();

        return view('incidents.create', compact('readers', 'readings', 'ejemplares'));
    }

    public function store(StoreIncidentRequest $request): RedirectResponse
    {
        $data = $request->validated();

        /** @var Usuario $director */
        $director = $request->user();

        $incident = DB::transaction(function () use ($data, $director): Incident {
            $incident = Incident::create([
                'lector_id' => $data['lector_id'],
                'registrado_por_id' => $director->id,
                'ocurrida_en' => $data['ocurrida_en'],
                'descripcion' => $data['descripcion'],
                'observaciones' => $data['observaciones'] ?? null,
                'lectura_id' => $data['lectura_id'] ?? null,
                'ejemplar_id' => $data['ejemplar_id'] ?? null,
                'estado' => Incident::STATUS_PENDIENTE,
            ]);

            activity()
                ->performedOn($incident)
                ->causedBy($director)
                ->withProperties([
                    'lector_id' => $incident->lector_id,
                    'ocurrida_en' => $incident->ocurrida_en?->toIso8601String(),
                    'lectura_id' => $incident->lectura_id,
                    'ejemplar_id' => $incident->ejemplar_id,
                ])
                ->log('Incidencia registrada por el Director (RN-11).');

            return $incident;
        });

        return redirect()
            ->route('incidents.show', $incident)
            ->with('success', 'Incidencia registrada. El Director puede sancionarla o cerrarla sin sanción.');
    }

    public function show(Incident $incident): View
    {
        $incident->load([
            'reader',
            'registeredBy',
            'lectura.ejemplar.libro',
            'ejemplar.libro',
            'sanction.rule',
            'sanction.decidedBy',
            'sanction.permissions',
        ]);

        $sanctionRules = $incident->isPending()
            ? \App\Models\SanctionRule::query()->active()->orderBy('gravedad')->orderBy('conducta')->get()
            : collect();

        return view('incidents.show', compact('incident', 'sanctionRules'));
    }

    /**
     * Cierra la evaluación sin sanción (RN-11).
     */
    public function dismiss(Incident $incident): RedirectResponse
    {
        if (! $incident->isPending()) {
            return redirect()
                ->route('incidents.show', $incident)
                ->with('error', 'Solo una incidencia pendiente puede cerrarse sin sanción.');
        }

        if ($incident->sanction()->exists()) {
            return redirect()
                ->route('incidents.show', $incident)
                ->with('error', 'La incidencia ya tiene una sanción asociada.');
        }

        $incident->update(['estado' => Incident::STATUS_SIN_SANCION]);

        activity()
            ->performedOn($incident)
            ->causedBy(request()->user())
            ->log('Incidencia cerrada sin sanción por el Director (RN-11).');

        return redirect()
            ->route('incidents.show', $incident)
            ->with('success', 'Incidencia cerrada sin sanción.');
    }

    private function pattern(string $term): string
    {
        return '%'.mb_strtolower(addcslashes(trim($term), '%_\\'), 'UTF-8').'%';
    }
}
