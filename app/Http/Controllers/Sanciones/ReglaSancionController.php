<?php

declare(strict_types=1);

namespace App\Http\Controllers\Sanciones;

use App\Http\Controllers\Controller;
use App\Http\Requests\Sanciones\ActualizarReglaSancionRequest;
use App\Http\Requests\Sanciones\GuardarReglaSancionRequest;
use App\Http\Requests\Sanciones\ListarReglasSancionRequest;
use App\Models\Permiso;
use App\Models\ReglaSancion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Administración de reglas de sanción (RF-21).
 *
 * Solo el Director accede (`administrar_reglas_sancion`). Una regla con sanciones no
 * se elimina: se desactiva para que no pueda aplicarse a nuevas sanciones. Los
 * permisos restringidos se limitan a los cinco de nivel Lector.
 */
class ReglaSancionController extends Controller
{
    public function listar(ListarReglasSancionRequest $request): View
    {
        $filtros = $request->filtros();

        $reglas = ReglaSancion::query()
            ->with('permisos')
            ->withCount('sanciones')
            ->when($filtros['gravedad'] !== '', fn (Builder $query) => $query->where('gravedad', $filtros['gravedad']))
            ->when($filtros['tipo_medida'] !== '', fn (Builder $query) => $query->where('tipo_medida', $filtros['tipo_medida']))
            ->when(
                $filtros['estado'] === 'activa',
                fn (Builder $query) => $query->where('activa', true)
            )
            ->when(
                $filtros['estado'] === 'inactiva',
                fn (Builder $query) => $query->where('activa', false)
            )
            ->orderByDesc('activa')
            ->orderBy('gravedad')
            ->orderBy('conducta')
            ->paginate(15)
            ->withQueryString();

        return view('reglas-sancion.listar', compact('reglas', 'filtros'));
    }

    public function crear(): View
    {
        $permisosLector = $this->permisosLector();

        return view('reglas-sancion.crear', compact('permisosLector'));
    }

    public function guardar(GuardarReglaSancionRequest $request): RedirectResponse
    {
        $datos = $request->datos();

        $regla = DB::transaction(function () use ($datos): ReglaSancion {
            $regla = ReglaSancion::create([
                'conducta' => $datos['conducta'],
                'gravedad' => $datos['gravedad'],
                'tipo_medida' => $datos['tipo_medida'],
                'dias_duracion' => $datos['dias_duracion'],
                'activa' => true,
            ]);

            $regla->permisos()->sync($datos['permisos']);

            activity()
                ->performedOn($regla)
                ->causedBy(request()->user())
                ->withProperties([
                    'conducta' => $regla->conducta,
                    'gravedad' => $regla->gravedad,
                    'tipo_medida' => $regla->tipo_medida,
                    'dias_duracion' => $regla->dias_duracion,
                    'permisos' => $regla->permisos()->pluck('codigo')->all(),
                ])
                ->log('Regla de sanción creada por el Director (RF-21).');

            return $regla;
        });

        return redirect()
            ->route('reglas-sancion.listar')
            ->with('success', "Regla «{$regla->conducta}» registrada.");
    }

    public function editar(ReglaSancion $regla): View
    {
        $regla->load('permisos');

        $permisosLector = $this->permisosLector();

        return view('reglas-sancion.editar', compact('regla', 'permisosLector'));
    }

    public function actualizar(ActualizarReglaSancionRequest $request, ReglaSancion $regla): RedirectResponse
    {
        $datos = $request->datos();

        DB::transaction(function () use ($datos, $regla): void {
            $regla->loadMissing('permisos');

            $antes = [
                'conducta' => $regla->conducta,
                'gravedad' => $regla->gravedad,
                'tipo_medida' => $regla->tipo_medida,
                'dias_duracion' => $regla->dias_duracion,
                'activa' => $regla->activa,
                'permisos' => $regla->permisos->pluck('codigo')->all(),
            ];

            $regla->update([
                'conducta' => $datos['conducta'],
                'gravedad' => $datos['gravedad'],
                'tipo_medida' => $datos['tipo_medida'],
                'dias_duracion' => $datos['dias_duracion'],
                'activa' => $datos['activa'],
            ]);

            $regla->permisos()->sync($datos['permisos']);

            $regla->refresh()->load('permisos');

            activity()
                ->performedOn($regla)
                ->causedBy(request()->user())
                ->withProperties([
                    'old' => $antes,
                    'new' => [
                        'conducta' => $regla->conducta,
                        'gravedad' => $regla->gravedad,
                        'tipo_medida' => $regla->tipo_medida,
                        'dias_duracion' => $regla->dias_duracion,
                        'activa' => $regla->activa,
                        'permisos' => $regla->permisos->pluck('codigo')->all(),
                    ],
                ])
                ->log('Regla de sanción actualizada por el Director (RF-21).');
        });

        return redirect()
            ->route('reglas-sancion.listar')
            ->with('success', "Regla «{$regla->conducta}» actualizada.");
    }

    /**
     * @return \Illuminate\Database\Eloquent\Collection<int, Permiso>
     */
    private function permisosLector(): \Illuminate\Database\Eloquent\Collection
    {
        return Permiso::query()
            ->whereIn('codigo', Permiso::PERMISOS_LECTOR)
            ->orderBy('codigo')
            ->get();
    }
}
