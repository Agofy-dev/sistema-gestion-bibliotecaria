<?php

declare(strict_types=1);

namespace App\Http\Controllers\Sanctions;

use App\Http\Controllers\Controller;
use App\Http\Requests\Sanctions\IndexIncidentRequest;
use App\Http\Requests\Sanctions\StoreIncidentRequest;
use App\Models\BookCopy;
use App\Models\Incident;
use App\Models\Reading;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Incidencias (RF-20, RN-10, RN-11).
 *
 * Solo el Director accede: las rutas exigen `manage_incidents_sanctions`. Una
 * incidencia no se elimina y no genera sanción por sí sola; el Director decide
 * después entre sancionar o cerrar con `SIN_SANCION`.
 */
class IncidentController extends Controller
{
    public function index(IndexIncidentRequest $request): View
    {
        $filters = $request->filters();

        $incidents = Incident::query()
            ->with(['reader', 'registeredBy', 'bookCopy.book', 'sanction'])
            ->when($filters['status'] !== '', fn (Builder $query) => $query->where('status', $filters['status']))
            ->when(
                $filters['reader'] !== '',
                function (Builder $query) use ($filters): void {
                    $pattern = $this->pattern($filters['reader']);

                    $query->whereHas('reader', function (Builder $reader) use ($pattern): void {
                        $reader->where(function (Builder $inner) use ($pattern): void {
                            foreach (['first_name', 'middle_name', 'first_surname', 'second_surname', 'identification_number'] as $column) {
                                $inner->orWhereRaw("LOWER({$column}) LIKE ? ESCAPE '\\'", [$pattern]);
                            }
                        });
                    });
                }
            )
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('incidents.index', compact('incidents', 'filters'));
    }

    public function create(): View
    {
        $lectorRoleId = Role::byKey('lector')?->id;

        $readers = User::query()
            ->when($lectorRoleId !== null, fn (Builder $query) => $query->where('role_id', $lectorRoleId))
            ->where('status', User::STATUS_ACTIVA)
            ->orderBy('first_surname')
            ->orderBy('first_name')
            ->limit(200)
            ->get();

        $readings = Reading::query()
            ->with(['reader', 'bookCopy.book'])
            ->orderByDesc('started_at')
            ->orderByDesc('id')
            ->limit(200)
            ->get();

        $copies = BookCopy::query()
            ->with('book')
            ->orderBy('id')
            ->limit(200)
            ->get();

        return view('incidents.create', compact('readers', 'readings', 'copies'));
    }

    public function store(StoreIncidentRequest $request): RedirectResponse
    {
        $data = $request->validated();

        /** @var User $director */
        $director = $request->user();

        $incident = DB::transaction(function () use ($data, $director): Incident {
            $incident = Incident::create([
                'reader_user_id' => $data['reader_user_id'],
                'registered_by_user_id' => $director->id,
                'occurred_at' => $data['occurred_at'],
                'description' => $data['description'],
                'observations' => $data['observations'] ?? null,
                'reading_id' => $data['reading_id'] ?? null,
                'book_copy_id' => $data['book_copy_id'] ?? null,
                'status' => Incident::STATUS_PENDIENTE,
            ]);

            activity()
                ->performedOn($incident)
                ->causedBy($director)
                ->withProperties([
                    'reader_user_id' => $incident->reader_user_id,
                    'occurred_at' => $incident->occurred_at?->toIso8601String(),
                    'reading_id' => $incident->reading_id,
                    'book_copy_id' => $incident->book_copy_id,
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
            'reading.bookCopy.book',
            'bookCopy.book',
            'sanction.rule',
            'sanction.decidedBy',
            'sanction.permissions',
        ]);

        $sanctionRules = $incident->isPending()
            ? \App\Models\SanctionRule::query()->active()->orderBy('severity')->orderBy('conduct')->get()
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

        $incident->update(['status' => Incident::STATUS_SIN_SANCION]);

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
