<?php

declare(strict_types=1);

namespace App\Http\Controllers\Circulation;

use App\Exceptions\ExcepcionReglaNegocio;
use App\Http\Controllers\Controller;
use App\Http\Requests\Circulation\FinalizeReadingRequest;
use App\Http\Requests\Circulation\IndexReadingRequest;
use App\Http\Requests\Circulation\StoreReadingRequest;
use App\Models\Ejemplar;
use App\Models\Lectura;
use App\Models\Usuario;
use App\Services\ReadingService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ReadingController extends Controller
{
    public function __construct(private ReadingService $readings)
    {
    }

    public function index(IndexReadingRequest $request): View
    {
        $filters = $request->validated();

        $readings = Lectura::query()
            ->with(['lector', 'ejemplar.libro', 'registradoPor'])
            ->when(($filters['estado'] ?? null) === 'activa', fn (Builder $query) => $query->activas())
            ->when(($filters['estado'] ?? null) === 'finalizada', fn (Builder $query) => $query->finalizadas())
            ->when(
                filled($filters['search'] ?? null),
                function (Builder $query) use ($filters): void {
                    $pattern = $this->pattern((string) $filters['search']);

                    $query->where(function (Builder $inner) use ($pattern): void {
                        $this->applyReaderSearch($inner, $pattern);

                        $inner->orWhereHas('ejemplar.libro', function (Builder $libro) use ($pattern): void {
                            $libro->whereRaw("LOWER(titulo) LIKE ? ESCAPE '\\'", [$pattern]);
                        })->orWhereHas('ejemplar', function (Builder $ejemplar) use ($pattern): void {
                            $ejemplar->whereRaw("LOWER(codigo_barras) LIKE ? ESCAPE '\\'", [$pattern]);
                        });
                    });
                }
            )
            ->when(
                filled($filters['reader'] ?? null),
                fn (Builder $query) => $query->whereHas(
                    'lector',
                    fn (Builder $lector) => $this->applyReaderSearch($lector, $this->pattern((string) $filters['reader']))
                )
            )
            ->when(
                filled($filters['book'] ?? null),
                fn (Builder $query) => $query->whereHas(
                    'ejemplar.libro',
                    fn (Builder $libro) => $libro->whereRaw(
                        "LOWER(titulo) LIKE ? ESCAPE '\\'",
                        [$this->pattern((string) $filters['book'])]
                    )
                )
            )
            ->orderByDesc('iniciada_en')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('readings.index', compact('readings', 'filters'));
    }

    public function create(Request $request): View
    {
        $readerSearch = trim((string) $request->query('reader_search', ''));
        $busquedaEjemplar = trim((string) $request->query('copy_search', ''));

        $readers = Usuario::query()
            ->where('estado', Usuario::ESTADO_ACTIVA)
            ->when($readerSearch !== '', function (Builder $query) use ($readerSearch): void {
                $this->applyReaderSearch($query, $this->pattern($readerSearch));
            })
            ->orderBy('primer_apellido')
            ->orderBy('primer_nombre')
            ->limit(50)
            ->get();

        $ejemplares = Ejemplar::query()
            ->disponibles()
            ->with('libro')
            ->when($busquedaEjemplar !== '', function (Builder $query) use ($busquedaEjemplar): void {
                $pattern = $this->pattern($busquedaEjemplar);

                $query->where(function (Builder $inner) use ($pattern): void {
                    $inner->whereHas('libro', function (Builder $libro) use ($pattern): void {
                        $libro->whereRaw("LOWER(titulo) LIKE ? ESCAPE '\\'", [$pattern])
                            ->orWhereRaw("LOWER(isbn) LIKE ? ESCAPE '\\'", [$pattern]);
                    })->orWhereRaw("LOWER(codigo_barras) LIKE ? ESCAPE '\\'", [$pattern]);
                });
            })
            ->orderBy('id')
            ->limit(50)
            ->get();

        $restrictedReaderIds = \App\Models\Permiso::query()
            ->join('sancion_permiso', 'sancion_permiso.permiso_id', '=', 'permisos.id')
            ->join('sanciones', 'sanciones.id', '=', 'sancion_permiso.sancion_id')
            ->join('incidencias', 'incidencias.id', '=', 'sanciones.incidencia_id')
            ->whereIn('incidencias.lector_id', $readers->pluck('id'))
            ->where('permisos.codigo', 'leer_en_sala')
            ->where('sanciones.estado', \App\Models\Sanction::STATUS_VIGENTE)
            ->distinct()
            ->pluck('incidencias.lector_id')
            ->all();

        return view('readings.create', compact('readers', 'ejemplares', 'readerSearch', 'busquedaEjemplar', 'restrictedReaderIds'));
    }

    public function store(StoreReadingRequest $request): RedirectResponse
    {
        $data = $request->validated();

        /** @var Usuario $reader */
        $reader = Usuario::findOrFail($data['lector_id']);
        /** @var Ejemplar $ejemplar */
        $ejemplar = Ejemplar::findOrFail($data['ejemplar_id']);
        /** @var Usuario $actor */
        $actor = $request->user();

        try {
            $reading = $this->readings->register($reader, $ejemplar, $actor);
        } catch (ExcepcionReglaNegocio $exception) {
            throw ValidationException::withMessages([
                $exception->campo => $exception->getMessage(),
            ]);
        }

        return redirect()
            ->route('readings.show', $reading)
            ->with('success', 'Lectura en sala registrada exitosamente.');
    }

    public function show(Lectura $reading): View
    {
        $reading->load([
            'lector',
            'registradoPor',
            'ejemplar.libro',
            'inspecciones' => fn ($query) => $query->with('inspeccionadoPor')->orderByDesc('inspeccionada_en')->orderByDesc('id'),
        ]);

        $validInspection = $reading->inspeccionValida();

        return view('readings.show', compact('reading', 'validInspection'));
    }

    public function finalize(FinalizeReadingRequest $request, Lectura $reading): RedirectResponse
    {
        /** @var Usuario $actor */
        $actor = $request->user();

        try {
            $this->readings->finalize($reading, $actor, $request->validated());
        } catch (ExcepcionReglaNegocio $exception) {
            throw ValidationException::withMessages([
                $exception->campo => $exception->getMessage(),
            ]);
        }

        return redirect()
            ->route('readings.show', $reading)
            ->with('success', 'Lectura finalizada con su inspección física.');
    }

    private function pattern(string $term): string
    {
        return '%'.mb_strtolower(addcslashes(trim($term), '%_\\'), 'UTF-8').'%';
    }

    /**
     * Búsqueda por nombre completo o cédula.
     *
     * @param Builder<Usuario> $query
     */
    private function applyReaderSearch(Builder $query, string $pattern): void
    {
        $query->where(function (Builder $inner) use ($pattern): void {
            foreach (['primer_nombre', 'segundo_nombre', 'primer_apellido', 'segundo_apellido', 'cedula'] as $column) {
                $inner->orWhereRaw("LOWER({$column}) LIKE ? ESCAPE '\\'", [$pattern]);
            }
        });
    }
}
