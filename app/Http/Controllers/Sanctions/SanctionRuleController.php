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
            ->when($filters['gravedad'] !== '', fn (Builder $query) => $query->where('gravedad', $filters['gravedad']))
            ->when($filters['tipo_medida'] !== '', fn (Builder $query) => $query->where('tipo_medida', $filters['tipo_medida']))
            ->when(
                $filters['estado'] === 'activa',
                fn (Builder $query) => $query->where('activa', true)
            )
            ->when(
                $filters['estado'] === 'inactiva',
                fn (Builder $query) => $query->where('activa', false)
            )
            ->orderByDesc('activa')
            ->orderBy('gravedad')
            ->orderBy('conducta')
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
                'conducta' => $data['conducta'],
                'gravedad' => $data['gravedad'],
                'tipo_medida' => $data['tipo_medida'],
                'dias_duracion' => $data['dias_duracion'],
                'activa' => true,
            ]);

            $rule->permissions()->sync($data['permissions']);

            activity()
                ->performedOn($rule)
                ->causedBy(request()->user())
                ->withProperties([
                    'conducta' => $rule->conducta,
                    'gravedad' => $rule->gravedad,
                    'tipo_medida' => $rule->tipo_medida,
                    'dias_duracion' => $rule->dias_duracion,
                    'permissions' => $rule->permissions()->pluck('codigo')->all(),
                ])
                ->log('Regla de sanción creada por el Director (RF-21).');

            return $rule;
        });

        return redirect()
            ->route('sanction-rules.index')
            ->with('success', "Regla «{$rule->conducta}» registrada.");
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
                'conducta' => $sanctionRule->conducta,
                'gravedad' => $sanctionRule->gravedad,
                'tipo_medida' => $sanctionRule->tipo_medida,
                'dias_duracion' => $sanctionRule->dias_duracion,
                'activa' => $sanctionRule->activa,
                'permissions' => $sanctionRule->permissions->pluck('codigo')->all(),
            ];

            $sanctionRule->update([
                'conducta' => $data['conducta'],
                'gravedad' => $data['gravedad'],
                'tipo_medida' => $data['tipo_medida'],
                'dias_duracion' => $data['dias_duracion'],
                'activa' => $data['activa'],
            ]);

            $sanctionRule->permissions()->sync($data['permissions']);

            $sanctionRule->refresh()->load('permissions');

            activity()
                ->performedOn($sanctionRule)
                ->causedBy(request()->user())
                ->withProperties([
                    'old' => $before,
                    'new' => [
                        'conducta' => $sanctionRule->conducta,
                        'gravedad' => $sanctionRule->gravedad,
                        'tipo_medida' => $sanctionRule->tipo_medida,
                        'dias_duracion' => $sanctionRule->dias_duracion,
                        'activa' => $sanctionRule->activa,
                        'permissions' => $sanctionRule->permissions->pluck('codigo')->all(),
                    ],
                ])
                ->log('Regla de sanción actualizada por el Director (RF-21).');
        });

        return redirect()
            ->route('sanction-rules.index')
            ->with('success', "Regla «{$sanctionRule->conducta}» actualizada.");
    }

    /**
     * @return \Illuminate\Database\Eloquent\Collection<int, Permission>
     */
    private function lectorPermissions(): \Illuminate\Database\Eloquent\Collection
    {
        return Permission::query()
            ->whereIn('codigo', Permission::LECTOR_PERMISSIONS)
            ->orderBy('codigo')
            ->get();
    }
}
