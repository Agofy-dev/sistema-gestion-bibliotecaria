<?php

declare(strict_types=1);

namespace App\Http\Controllers\Sanctions;

use App\Http\Controllers\Controller;
use App\Http\Requests\Sanctions\IndexSanctionRuleRequest;
use App\Http\Requests\Sanctions\StoreSanctionRuleRequest;
use App\Http\Requests\Sanctions\UpdateSanctionRuleRequest;
use App\Models\Permission;
use App\Models\SanctionRule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Administración de reglas de sanción (RF-21).
 *
 * Solo el Director accede (`manage_sanction_rules`). Una regla con sanciones no
 * se elimina: se desactiva para que no pueda aplicarse a nuevas sanciones. Los
 * permisos restringidos se limitan a los cinco de nivel Lector.
 */
class SanctionRuleController extends Controller
{
    public function index(IndexSanctionRuleRequest $request): View
    {
        $filters = $request->filters();

        $rules = SanctionRule::query()
            ->with('permissions')
            ->withCount('sanctions')
            ->when($filters['severity'] !== '', fn (Builder $query) => $query->where('severity', $filters['severity']))
            ->when($filters['measure'] !== '', fn (Builder $query) => $query->where('measure_type', $filters['measure']))
            ->when(
                $filters['state'] === 'activa',
                fn (Builder $query) => $query->where('is_active', true)
            )
            ->when(
                $filters['state'] === 'inactiva',
                fn (Builder $query) => $query->where('is_active', false)
            )
            ->orderByDesc('is_active')
            ->orderBy('severity')
            ->orderBy('conduct')
            ->paginate(15)
            ->withQueryString();

        return view('sanction-rules.index', compact('rules', 'filters'));
    }

    public function create(): View
    {
        $lectorPermissions = $this->lectorPermissions();

        return view('sanction-rules.create', compact('lectorPermissions'));
    }

    public function store(StoreSanctionRuleRequest $request): RedirectResponse
    {
        $data = $request->payload();

        $rule = DB::transaction(function () use ($data): SanctionRule {
            $rule = SanctionRule::create([
                'conduct' => $data['conduct'],
                'severity' => $data['severity'],
                'measure_type' => $data['measure_type'],
                'duration_days' => $data['duration_days'],
                'is_active' => true,
            ]);

            $rule->permissions()->sync($data['permissions']);

            activity()
                ->performedOn($rule)
                ->causedBy(request()->user())
                ->withProperties([
                    'conduct' => $rule->conduct,
                    'severity' => $rule->severity,
                    'measure_type' => $rule->measure_type,
                    'duration_days' => $rule->duration_days,
                    'permissions' => $rule->permissions()->pluck('name')->all(),
                ])
                ->log('Regla de sanción creada por el Director (RF-21).');

            return $rule;
        });

        return redirect()
            ->route('sanction-rules.index')
            ->with('success', "Regla «{$rule->conduct}» registrada.");
    }

    public function edit(SanctionRule $sanctionRule): View
    {
        $sanctionRule->load('permissions');

        $lectorPermissions = $this->lectorPermissions();

        return view('sanction-rules.edit', compact('sanctionRule', 'lectorPermissions'));
    }

    public function update(UpdateSanctionRuleRequest $request, SanctionRule $sanctionRule): RedirectResponse
    {
        $data = $request->payload();

        DB::transaction(function () use ($data, $sanctionRule): void {
            $sanctionRule->loadMissing('permissions');

            $before = [
                'conduct' => $sanctionRule->conduct,
                'severity' => $sanctionRule->severity,
                'measure_type' => $sanctionRule->measure_type,
                'duration_days' => $sanctionRule->duration_days,
                'is_active' => $sanctionRule->is_active,
                'permissions' => $sanctionRule->permissions->pluck('name')->all(),
            ];

            $sanctionRule->update([
                'conduct' => $data['conduct'],
                'severity' => $data['severity'],
                'measure_type' => $data['measure_type'],
                'duration_days' => $data['duration_days'],
                'is_active' => $data['is_active'],
            ]);

            $sanctionRule->permissions()->sync($data['permissions']);

            $sanctionRule->refresh()->load('permissions');

            activity()
                ->performedOn($sanctionRule)
                ->causedBy(request()->user())
                ->withProperties([
                    'old' => $before,
                    'new' => [
                        'conduct' => $sanctionRule->conduct,
                        'severity' => $sanctionRule->severity,
                        'measure_type' => $sanctionRule->measure_type,
                        'duration_days' => $sanctionRule->duration_days,
                        'is_active' => $sanctionRule->is_active,
                        'permissions' => $sanctionRule->permissions->pluck('name')->all(),
                    ],
                ])
                ->log('Regla de sanción actualizada por el Director (RF-21).');
        });

        return redirect()
            ->route('sanction-rules.index')
            ->with('success', "Regla «{$sanctionRule->conduct}» actualizada.");
    }

    /**
     * @return \Illuminate\Database\Eloquent\Collection<int, Permission>
     */
    private function lectorPermissions(): \Illuminate\Database\Eloquent\Collection
    {
        return Permission::query()
            ->whereIn('name', Permission::LECTOR_PERMISSIONS)
            ->orderBy('name')
            ->get();
    }
}
