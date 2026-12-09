<?php

declare(strict_types=1);

namespace App\Http\Controllers\Sanciones;

use App\Http\Controllers\Controller;
use App\Http\Requests\Sanciones\GuardarIncidenciaRequest;
use App\Http\Requests\Sanciones\ListarIncidenciasRequest;
use App\Models\Ejemplar;
use App\Models\Incidencia;
use App\Models\Lectura;
use App\Models\ReglaSancion;
use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Incidencias (RF-20, RN-10, RN-11).
 *
 * Acceden los roles con `gestionar_incidencias_sanciones` (Director y
 * Bibliotecario). Una incidencia no se elimina y no genera sanción por sí sola;
 * después se decide entre sancionar o cerrar con `SIN_SANCION`.
 */
class IncidenciaController extends Controller
{
    public function listar(ListarIncidenciasRequest $request): View
    {
        $filtros = $request->filtros();

        $incidencias = Incidencia::query()
            ->with(['lector', 'registradoPor', 'ejemplar.libro', 'sancion'])
            ->when($filtros['estado'] !== '', fn (Builder $query) => $query->where('estado', $filtros['estado']))
            ->when(
                $filtros['lector'] !== '',
                function (Builder $query) use ($filtros): void {
                    $patron = $this->patron($filtros['lector']);

                    $query->whereHas('lector', function (Builder $lector) use ($patron): void {
                        $lector->where(function (Builder $inner) use ($patron): void {
                            foreach (['primer_nombre', 'segundo_nombre', 'primer_apellido', 'segundo_apellido', 'cedula'] as $columna) {
                                $inner->orWhereRaw("LOWER({$columna}) LIKE ? ESCAPE '\\'", [$patron]);
                            }
                        });
                    });
                }
            )
            ->orderByDesc('ocurrida_en')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('incidencias.listar', compact('incidencias', 'filtros'));
    }

    public function crear(Request $request): View
    {
        return view('incidencias.crear', $this->datosFormulario($request));
    }

    /**
     * Formulario de corrección de una incidencia todavía pendiente.
     *
     * El historial no se reescribe: una vez sancionada o cerrada, la incidencia
     * ya no puede editarse.
     */
    public function editar(Request $request, Incidencia $incidencia): View|RedirectResponse
    {
        if (! $incidencia->estaPendiente()) {
            return redirect()
                ->route('incidencias.mostrar', $incidencia)
                ->with('error', 'Solo una incidencia pendiente puede editarse.');
        }

        return view('incidencias.editar', [
            ...$this->datosFormulario($request, $incidencia),
            'incidencia' => $incidencia,
        ]);
    }

    /**
     * Guarda la corrección de una incidencia pendiente.
     *
     * La comprobación y la escritura comparten transacción con bloqueo de la
     * fila: una sanción concurrente no puede colarse entre ambas.
     */
    public function actualizar(GuardarIncidenciaRequest $request, Incidencia $incidencia): RedirectResponse
    {
        $datos = $request->validated();
        /** @var Usuario $actor */
        $actor = $request->user();

        $actualizada = DB::transaction(function () use ($incidencia, $datos, $actor): ?Incidencia {
            /** @var Incidencia|null $bloqueada */
            $bloqueada = Incidencia::query()
                ->whereKey($incidencia->getKey())
                ->lockForUpdate()
                ->first();

            if ($bloqueada === null || ! $bloqueada->estaPendiente()) {
                return null;
            }

            $bloqueada->update([
                'lector_id' => $datos['lector_id'],
                'ocurrida_en' => $datos['ocurrida_en'],
                'descripcion' => $datos['descripcion'],
                'observaciones' => $datos['observaciones'] ?? null,
                'lectura_id' => $datos['lectura_id'] ?? null,
                'ejemplar_id' => $datos['ejemplar_id'] ?? null,
            ]);

            activity()
                ->performedOn($bloqueada)
                ->causedBy($actor)
                ->withProperties([
                    'lector_id' => $bloqueada->lector_id,
                    'ocurrida_en' => $bloqueada->ocurrida_en?->toIso8601String(),
                    'lectura_id' => $bloqueada->lectura_id,
                    'ejemplar_id' => $bloqueada->ejemplar_id,
                ])
                ->log('Incidencia actualizada (RN-11).');

            return $bloqueada;
        });

        if ($actualizada === null) {
            return redirect()
                ->route('incidencias.mostrar', $incidencia)
                ->with('error', 'Solo una incidencia pendiente puede editarse.');
        }

        return redirect()
            ->route('incidencias.mostrar', $actualizada)
            ->with('success', 'Incidencia actualizada.');
    }

    /**
     * Datos compartidos por el alta y la edición de incidencias.
     *
     * @return array<string, mixed>
     */
    private function datosFormulario(Request $request, ?Incidencia $incidencia = null): array
    {
        $busquedaLector = trim((string) $request->query('busqueda_lector', ''));
        $busquedaLectura = trim((string) $request->query('busqueda_lectura', ''));
        $busquedaEjemplar = trim((string) $request->query('busqueda_ejemplar', ''));

        $rolLectorId = Rol::porClave('lector')?->id;

        $lectores = Usuario::query()
            ->when($rolLectorId !== null, fn (Builder $query) => $query->where('rol_id', $rolLectorId))
            ->where('estado', Usuario::ESTADO_ACTIVA)
            ->when($busquedaLector !== '', function (Builder $query) use ($busquedaLector): void {
                $this->aplicarBusquedaLector($query, $this->patron($busquedaLector));
            })
            ->orderBy('primer_apellido')
            ->orderBy('primer_nombre')
            ->limit(50)
            ->get();

        $lecturas = Lectura::query()
            ->with(['lector', 'ejemplar.libro'])
            ->when($busquedaLectura !== '', function (Builder $query) use ($busquedaLectura): void {
                $patron = $this->patron($busquedaLectura);

                $query->where(function (Builder $inner) use ($patron): void {
                    $inner->whereHas(
                        'lector',
                        fn (Builder $lector) => $this->aplicarBusquedaLector($lector, $patron)
                    )->orWhereHas('ejemplar.libro', function (Builder $libro) use ($patron): void {
                        $libro->whereRaw("LOWER(titulo) LIKE ? ESCAPE '\\'", [$patron]);
                    })->orWhereHas('ejemplar', function (Builder $ejemplar) use ($patron): void {
                        $ejemplar->whereRaw("LOWER(cota) LIKE ? ESCAPE '\\'", [$patron]);
                    });
                });
            })
            ->orderByDesc('iniciada_en')
            ->orderByDesc('id')
            ->limit(50)
            ->get();

        $ejemplares = Ejemplar::query()
            ->with('libro')
            ->when($busquedaEjemplar !== '', function (Builder $query) use ($busquedaEjemplar): void {
                $patron = $this->patron($busquedaEjemplar);

                $query->where(function (Builder $inner) use ($patron): void {
                    $inner->whereHas('libro', function (Builder $libro) use ($patron): void {
                        $libro->whereRaw("LOWER(titulo) LIKE ? ESCAPE '\\'", [$patron])
                            ->orWhereRaw("LOWER(isbn) LIKE ? ESCAPE '\\'", [$patron]);
                    })->orWhereRaw("LOWER(cota) LIKE ? ESCAPE '\\'", [$patron]);
                });
            })
            ->orderBy('id')
            ->limit(50)
            ->get();

        // Los límites de 50 ocultan valores antiguos: en edición hay que poder
        // conservar el lector, la lectura y el ejemplar ya vinculados.
        if ($incidencia !== null) {
            if (! $lectores->contains('id', $incidencia->lector_id)) {
                $lectorActual = Usuario::query()->find($incidencia->lector_id);

                if ($lectorActual !== null) {
                    $lectores->push($lectorActual);
                }
            }

            if ($incidencia->lectura_id !== null && ! $lecturas->contains('id', $incidencia->lectura_id)) {
                $lecturaActual = Lectura::query()->with(['lector', 'ejemplar.libro'])->find($incidencia->lectura_id);

                if ($lecturaActual !== null) {
                    $lecturas->push($lecturaActual);
                }
            }

            if ($incidencia->ejemplar_id !== null && ! $ejemplares->contains('id', $incidencia->ejemplar_id)) {
                $ejemplarActual = Ejemplar::query()->with('libro')->find($incidencia->ejemplar_id);

                if ($ejemplarActual !== null) {
                    $ejemplares->push($ejemplarActual);
                }
            }
        }

        return compact(
            'lectores',
            'lecturas',
            'ejemplares',
            'busquedaLector',
            'busquedaLectura',
            'busquedaEjemplar',
        );
    }

    public function guardar(GuardarIncidenciaRequest $request): RedirectResponse
    {
        $datos = $request->validated();

        /** @var Usuario $actor */
        $actor = $request->user();

        $incidencia = DB::transaction(function () use ($datos, $actor): Incidencia {
            $incidencia = Incidencia::create([
                'lector_id' => $datos['lector_id'],
                'registrado_por_id' => $actor->id,
                'ocurrida_en' => $datos['ocurrida_en'],
                'descripcion' => $datos['descripcion'],
                'observaciones' => $datos['observaciones'] ?? null,
                'lectura_id' => $datos['lectura_id'] ?? null,
                'ejemplar_id' => $datos['ejemplar_id'] ?? null,
                'estado' => Incidencia::ESTADO_PENDIENTE,
            ]);

            activity()
                ->performedOn($incidencia)
                ->causedBy($actor)
                ->withProperties([
                    'lector_id' => $incidencia->lector_id,
                    'ocurrida_en' => $incidencia->ocurrida_en?->toIso8601String(),
                    'lectura_id' => $incidencia->lectura_id,
                    'ejemplar_id' => $incidencia->ejemplar_id,
                ])
                ->log('Incidencia registrada (RN-11).');

            return $incidencia;
        });

        return redirect()
            ->route('incidencias.mostrar', $incidencia)
            ->with('success', 'Incidencia registrada. El personal autorizado puede sancionarla o cerrarla sin sanción.');
    }

    public function mostrar(Incidencia $incidencia): View
    {
        $incidencia->load([
            'lector',
            'registradoPor',
            'lectura.ejemplar.libro',
            'ejemplar.libro',
            'sancion.reglaSancion',
            'sancion.decididoPor',
            'sancion.permisos',
        ]);

        $reglasSancion = $incidencia->estaPendiente()
            ? ReglaSancion::query()->activas()->orderBy('gravedad')->orderBy('conducta')->get()
            : collect();

        return view('incidencias.mostrar', compact('incidencia', 'reglasSancion'));
    }

    /**
     * Cierra la evaluación sin sanción (RN-11).
     */
    public function descartar(Incidencia $incidencia): RedirectResponse
    {
        if (! $incidencia->estaPendiente()) {
            return redirect()
                ->route('incidencias.mostrar', $incidencia)
                ->with('error', 'Solo una incidencia pendiente puede cerrarse sin sanción.');
        }

        if ($incidencia->sancion()->exists()) {
            return redirect()
                ->route('incidencias.mostrar', $incidencia)
                ->with('error', 'La incidencia ya tiene una sanción asociada.');
        }

        $incidencia->update(['estado' => Incidencia::ESTADO_SIN_SANCION]);

        activity()
            ->performedOn($incidencia)
            ->causedBy(request()->user())
            ->log('Incidencia cerrada sin sanción (RN-11).');

        return redirect()
            ->route('incidencias.mostrar', $incidencia)
            ->with('success', 'Incidencia cerrada sin sanción.');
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
            foreach (['primer_nombre', 'segundo_nombre', 'primer_apellido', 'segundo_apellido', 'cedula'] as $columna) {
                $inner->orWhereRaw("LOWER({$columna}) LIKE ? ESCAPE '\\'", [$patron]);
            }
        });
    }
}
