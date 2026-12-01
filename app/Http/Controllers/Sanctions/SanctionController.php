<?php

declare(strict_types=1);

namespace App\Http\Controllers\Sanctions;

use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Sanctions\CloseSanctionRequest;
use App\Http\Requests\Sanctions\IndexSanctionRequest;
use App\Http\Requests\Sanctions\StoreSanctionRequest;
use App\Models\Incident;
use App\Models\Sanction;
use App\Models\SanctionRule;
use App\Models\User;
use App\Services\SanctionService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Gestión de sanciones (RF-20).
 *
 * Solo el Director accede (`manage_incidents_sanctions`). La aplicación y el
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
            ->when($filters['status'] !== '', fn (Builder $query) => $query->where('status', $filters['status']))
            ->when($filters['measure'] !== '', fn (Builder $query) => $query->where('measure_snapshot', $filters['measure']))
            ->when(
                $filters['reader'] !== '',
                function (Builder $query) use ($filters): void {
                    $pattern = $this->pattern($filters['reader']);

                    $query->whereHas('incident.reader', function (Builder $reader) use ($pattern): void {
                        $reader->where(function (Builder $inner) use ($pattern): void {
                            foreach (['first_name', 'middle_name', 'first_surname', 'second_surname', 'identification_number'] as $column) {
                                $inner->orWhereRaw("LOWER({$column}) LIKE ? ESCAPE '\\'", [$pattern]);
                            }
                        });
                    });
                }
            )
            ->orderByDesc('applied_at')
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
            'incident.bookCopy.book',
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
        $incident = Incident::query()->findOrFail($data['incident_id']);
        /** @var SanctionRule $rule */
        $rule = SanctionRule::query()->findOrFail($data['sanction_rule_id']);
        /** @var User $director */
        $director = $request->user();

        try {
            $sanction = $this->sanctions->apply($incident, $rule, $director);
        } catch (BusinessRuleException $exception) {
            throw ValidationException::withMessages([
                $exception->field => $exception->getMessage(),
            ]);
        }

        return redirect()
            ->route('sanctions.show', $sanction)
            ->with('success', 'Sanción aplicada y registrada con su instantánea.');
    }

    public function close(CloseSanctionRequest $request, Sanction $sanction): RedirectResponse
    {
        $data = $request->validated();

        /** @var User $director */
        $director = $request->user();

        try {
            $this->sanctions->close($sanction, $director, $data['outcome']);
        } catch (BusinessRuleException $exception) {
            throw ValidationException::withMessages([
                $exception->field => $exception->getMessage(),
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
