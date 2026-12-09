<?php

declare(strict_types=1);

namespace App\Http\Controllers\Catalogo;

use App\Exceptions\ExcepcionReglaNegocio;
use App\Http\Controllers\Controller;
use App\Http\Requests\Catalogo\ActualizarEjemplarRequest;
use App\Http\Requests\Catalogo\ActualizarRestriccionEjemplarRequest;
use App\Http\Requests\Catalogo\GuardarEjemplarRequest;
use App\Http\Requests\Catalogo\ListarEjemplaresRequest;
use App\Models\Donacion;
use App\Models\Ejemplar;
use App\Models\Libro;
use App\Services\ServicioLibros;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class EjemplarController extends Controller
{
    public function __construct(private ServicioLibros $libros) {}

    public function listar(ListarEjemplaresRequest $request): View
    {
        $filters = $request->validated();

        $search = trim((string) ($filters['search'] ?? ''));
        $estadoOperativo = $filters['estado_operativo'] ?? null;
        $restringido = isset($filters['es_restringido']) ? $request->boolean('es_restringido') : null;

        $ejemplares = $this->libros->consultaEjemplares($search, $estadoOperativo, $restringido)
            ->with(['libro'])
            ->orderBy('id', 'desc')
            ->paginate(15)
            ->withQueryString();

        return view('ejemplares.listar', compact('ejemplares', 'search', 'estadoOperativo', 'restringido'));
    }

    public function crear(): View
    {
        $libros = Libro::orderBy('titulo')->get();
        $donaciones = Donacion::query()
            ->aceptadasBibliograficas()
            ->with('donante')
            ->orderByDesc('recibida_en')
            ->get();

        return view('ejemplares.crear', compact('libros', 'donaciones'));
    }

    public function guardar(GuardarEjemplarRequest $request): RedirectResponse
    {
        try {
            $this->libros->crearEjemplar($request->validated(), $request->user());
        } catch (ExcepcionReglaNegocio $exception) {
            throw ValidationException::withMessages([
                $exception->campo => $exception->getMessage(),
            ]);
        }

        return redirect()->route('ejemplares.listar')->with('success', 'Ejemplar creado exitosamente.');
    }

    public function mostrar(Ejemplar $ejemplar): View
    {
        $ejemplar->load(['libro', 'donacion.donante']);

        return view('ejemplares.mostrar', compact('ejemplar'));
    }

    public function editar(Ejemplar $ejemplar): View
    {
        $libros = Libro::orderBy('titulo')->get();
        $donaciones = Donacion::query()
            ->aceptadasBibliograficas()
            ->with('donante')
            ->orderByDesc('recibida_en')
            ->get();

        return view('ejemplares.editar', compact('ejemplar', 'libros', 'donaciones'));
    }

    public function actualizar(ActualizarEjemplarRequest $request, Ejemplar $ejemplar): RedirectResponse
    {
        try {
            $this->libros->actualizarEjemplar($ejemplar, $request->validated(), $request->user());
        } catch (ExcepcionReglaNegocio $exception) {
            throw ValidationException::withMessages([
                $exception->campo => $exception->getMessage(),
            ]);
        }

        return redirect()->route('ejemplares.listar')->with('success', 'Ejemplar actualizado correctamente.');
    }

    public function actualizarRestriccion(ActualizarRestriccionEjemplarRequest $request, Ejemplar $ejemplar): RedirectResponse
    {
        $this->libros->actualizarRestriccion(
            $ejemplar,
            $request->boolean('es_restringido'),
            $request->user()
        );

        return back()->with('success', 'Restricción del ejemplar actualizada.');
    }

    public function eliminar(Ejemplar $ejemplar): RedirectResponse
    {
        $this->libros->eliminarEjemplar($ejemplar);

        return redirect()->route('ejemplares.listar')->with('success', 'Ejemplar eliminado correctamente.');
    }
}
