<?php

declare(strict_types=1);

namespace App\Http\Controllers\Circulacion;

use App\Exceptions\ExcepcionReglaNegocio;
use App\Http\Controllers\Controller;
use App\Http\Requests\Circulacion\FinalizarLecturaRequest;
use App\Http\Requests\Circulacion\GuardarLecturaRequest;
use App\Http\Requests\Circulacion\ListarLecturasRequest;
use App\Models\Ejemplar;
use App\Models\Lectura;
use App\Models\Permiso;
use App\Models\Sanction;
use App\Models\Usuario;
use App\Services\ServicioLecturas;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LecturaController extends Controller
{
    public function __construct(private ServicioLecturas $lecturas)
    {
    }

    public function listar(ListarLecturasRequest $request): View
    {
        $filtros = $request->validated();

        $lecturas = Lectura::query()
            ->with(['lector', 'ejemplar.libro', 'registradoPor'])
            ->when(($filtros['estado'] ?? null) === 'activa', fn (Builder $query) => $query->activas())
            ->when(($filtros['estado'] ?? null) === 'finalizada', fn (Builder $query) => $query->finalizadas())
            ->when(
                filled($filtros['search'] ?? null),
                function (Builder $query) use ($filtros): void {
                    $patron = $this->patron((string) $filtros['search']);

                    $query->where(function (Builder $inner) use ($patron): void {
                        $this->aplicarBusquedaLector($inner, $patron);

                        $inner->orWhereHas('ejemplar.libro', function (Builder $libro) use ($patron): void {
                            $libro->whereRaw("LOWER(titulo) LIKE ? ESCAPE '\\'", [$patron]);
                        })->orWhereHas('ejemplar', function (Builder $ejemplar) use ($patron): void {
                            $ejemplar->whereRaw("LOWER(codigo_barras) LIKE ? ESCAPE '\\'", [$patron]);
                        });
                    });
                }
            )
            ->when(
                filled($filtros['lector'] ?? null),
                fn (Builder $query) => $query->whereHas(
                    'lector',
                    fn (Builder $lector) => $this->aplicarBusquedaLector($lector, $this->patron((string) $filtros['lector']))
                )
            )
            ->when(
                filled($filtros['obra'] ?? null),
                fn (Builder $query) => $query->whereHas(
                    'ejemplar.libro',
                    fn (Builder $libro) => $libro->whereRaw(
                        "LOWER(titulo) LIKE ? ESCAPE '\\'",
                        [$this->patron((string) $filtros['obra'])]
                    )
                )
            )
            ->orderByDesc('iniciada_en')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('lecturas.listar', compact('lecturas', 'filtros'));
    }

    public function crear(Request $request): View
    {
        $busquedaLector = trim((string) $request->query('busqueda_lector', ''));
        $busquedaEjemplar = trim((string) $request->query('busqueda_ejemplar', ''));

        $lectores = Usuario::query()
            ->where('estado', Usuario::ESTADO_ACTIVA)
            ->when($busquedaLector !== '', function (Builder $query) use ($busquedaLector): void {
                $this->aplicarBusquedaLector($query, $this->patron($busquedaLector));
            })
            ->orderBy('primer_apellido')
            ->orderBy('primer_nombre')
            ->limit(50)
            ->get();

        $ejemplares = Ejemplar::query()
            ->disponibles()
            ->with('libro')
            ->when($busquedaEjemplar !== '', function (Builder $query) use ($busquedaEjemplar): void {
                $patron = $this->patron($busquedaEjemplar);

                $query->where(function (Builder $inner) use ($patron): void {
                    $inner->whereHas('libro', function (Builder $libro) use ($patron): void {
                        $libro->whereRaw("LOWER(titulo) LIKE ? ESCAPE '\\'", [$patron])
                            ->orWhereRaw("LOWER(isbn) LIKE ? ESCAPE '\\'", [$patron]);
                    })->orWhereRaw("LOWER(codigo_barras) LIKE ? ESCAPE '\\'", [$patron]);
                });
            })
            ->orderBy('id')
            ->limit(50)
            ->get();

        $lectoresRestringidos = Permiso::query()
            ->join('sancion_permiso', 'sancion_permiso.permiso_id', '=', 'permisos.id')
            ->join('sanciones', 'sanciones.id', '=', 'sancion_permiso.sancion_id')
            ->join('incidencias', 'incidencias.id', '=', 'sanciones.incidencia_id')
            ->whereIn('incidencias.lector_id', $lectores->pluck('id'))
            ->where('permisos.codigo', 'leer_en_sala')
            ->where('sanciones.estado', Sanction::STATUS_VIGENTE)
            ->distinct()
            ->pluck('incidencias.lector_id')
            ->all();

        return view('lecturas.crear', compact('lectores', 'ejemplares', 'busquedaLector', 'busquedaEjemplar', 'lectoresRestringidos'));
    }

    public function guardar(GuardarLecturaRequest $request): RedirectResponse
    {
        $datos = $request->validated();

        /** @var Usuario $lector */
        $lector = Usuario::findOrFail($datos['lector_id']);
        /** @var Ejemplar $ejemplar */
        $ejemplar = Ejemplar::findOrFail($datos['ejemplar_id']);
        /** @var Usuario $actor */
        $actor = $request->user();

        try {
            $lectura = $this->lecturas->registrar($lector, $ejemplar, $actor);
        } catch (ExcepcionReglaNegocio $exception) {
            throw ValidationException::withMessages([
                $exception->campo => $exception->getMessage(),
            ]);
        }

        return redirect()
            ->route('lecturas.mostrar', $lectura)
            ->with('success', 'Lectura en sala registrada exitosamente.');
    }

    public function mostrar(Lectura $lectura): View
    {
        $lectura->load([
            'lector',
            'registradoPor',
            'ejemplar.libro',
            'inspecciones' => fn ($query) => $query->with('inspeccionadoPor')->orderByDesc('inspeccionada_en')->orderByDesc('id'),
        ]);

        $inspeccionValida = $lectura->inspeccionValida();

        return view('lecturas.mostrar', compact('lectura', 'inspeccionValida'));
    }

    public function finalizar(FinalizarLecturaRequest $request, Lectura $lectura): RedirectResponse
    {
        /** @var Usuario $actor */
        $actor = $request->user();

        try {
            $this->lecturas->finalizar($lectura, $actor, $request->validated());
        } catch (ExcepcionReglaNegocio $exception) {
            throw ValidationException::withMessages([
                $exception->campo => $exception->getMessage(),
            ]);
        }

        return redirect()
            ->route('lecturas.mostrar', $lectura)
            ->with('success', 'Lectura finalizada con su inspección física.');
    }

    private function patron(string $termino): string
    {
        return '%'.mb_strtolower(addcslashes(trim($termino), '%_\\'), 'UTF-8').'%';
    }

    /**
     * Búsqueda por nombre completo o cédula.
     *
     * @param Builder<Usuario> $query
     */
    private function aplicarBusquedaLector(Builder $query, string $patron): void
    {
        $query->where(function (Builder $inner) use ($patron): void {
            foreach (['primer_nombre', 'segundo_nombre', 'primer_apellido', 'segundo_apellido', 'cedula'] as $column) {
                $inner->orWhereRaw("LOWER({$column}) LIKE ? ESCAPE '\\'", [$patron]);
            }
        });
    }
}
