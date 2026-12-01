<?php

declare(strict_types=1);

namespace App\Http\Controllers\Catalogo;

use App\Http\Controllers\Controller;
use App\Http\Requests\Catalogo\ActualizarLibroRequest;
use App\Http\Requests\Catalogo\GuardarLibroRequest;
use App\Http\Requests\Catalogo\ListarLibrosRequest;
use App\Models\Autor;
use App\Models\CategoriaLibro;
use App\Models\ColeccionLibro;
use App\Models\Libro;
use App\Services\ServicioLibros;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class LibroController extends Controller
{
    public function __construct(private ServicioLibros $libros) {}

    // Lectura: listar() -> Lista paginada de obras con búsqueda y filtros opcionales
    public function listar(ListarLibrosRequest $request): View
    {
        $filters = $request->validated();

        $search = trim((string) ($filters['search'] ?? ''));
        $autorId = isset($filters['autor_id']) ? (int) $filters['autor_id'] : null;
        $categoriaId = isset($filters['categoria_libro_id']) ? (int) $filters['categoria_libro_id'] : null;
        $coleccionId = isset($filters['coleccion_libro_id']) ? (int) $filters['coleccion_libro_id'] : null;

        $libros = $this->libros->consultaFiltrada($search, $autorId, $categoriaId, $coleccionId)
            ->withCount('ejemplares')
            ->with(['autores'])
            ->orderBy('id', 'desc')
            ->paginate(15)
            ->withQueryString();

        $autores = Autor::hydrate(Cache::remember('catalogo.autores', 1800, fn (): array => Autor::orderBy('nombre')->get()->toArray()));
        $categorias = CategoriaLibro::hydrate(Cache::remember('catalogo.categorias', 1800, fn (): array => CategoriaLibro::orderBy('nombre')->get()->toArray()));
        $colecciones = ColeccionLibro::hydrate(Cache::remember('catalogo.colecciones', 1800, fn (): array => ColeccionLibro::orderBy('nombre')->get()->toArray()));

        return view('libros.listar', compact('libros', 'search', 'autores', 'categorias', 'colecciones', 'autorId', 'categoriaId', 'coleccionId'));
    }

    // Formulario de creación
    public function crear(): View
    {
        $autores = Autor::hydrate(Cache::remember('catalogo.autores', 1800, fn (): array => Autor::orderBy('nombre')->get()->toArray()));
        $categorias = CategoriaLibro::hydrate(Cache::remember('catalogo.categorias', 1800, fn (): array => CategoriaLibro::orderBy('nombre')->get()->toArray()));
        $colecciones = ColeccionLibro::hydrate(Cache::remember('catalogo.colecciones', 1800, fn (): array => ColeccionLibro::orderBy('nombre')->get()->toArray()));

        return view('libros.crear', compact('autores', 'categorias', 'colecciones'));
    }

    // Creación: guardar($datos) -> Guardar nueva obra con sus pivotes
    public function guardar(GuardarLibroRequest $request): RedirectResponse
    {
        $this->libros->crearLibro($request->validated());

        return redirect()->route('libros.listar')->with('success', 'Libro creado exitosamente.');
    }

    // Lectura: obtenerPorId($id) -> Detalle de la obra con sus ejemplares
    public function mostrar(Libro $libro): View
    {
        $libro->load(['autores', 'categorias', 'colecciones'])->loadCount('ejemplares');

        $ejemplares = $libro->ejemplares()->orderBy('id', 'desc')->paginate(10);

        return view('libros.mostrar', compact('libro', 'ejemplares'));
    }

    // Formulario de edición: getById($id)
    public function editar(Libro $libro): View
    {
        $libro->load(['autores', 'categorias', 'colecciones']);

        $autores = Autor::hydrate(Cache::remember('catalogo.autores', 1800, fn (): array => Autor::orderBy('nombre')->get()->toArray()));
        $categorias = CategoriaLibro::hydrate(Cache::remember('catalogo.categorias', 1800, fn (): array => CategoriaLibro::orderBy('nombre')->get()->toArray()));
        $colecciones = ColeccionLibro::hydrate(Cache::remember('catalogo.colecciones', 1800, fn (): array => ColeccionLibro::orderBy('nombre')->get()->toArray()));

        return view('libros.editar', compact('libro', 'autores', 'categorias', 'colecciones'));
    }

    // Actualización: actualizar($id, $datos) -> Actualizar obra con sus pivotes
    public function actualizar(ActualizarLibroRequest $request, Libro $libro): RedirectResponse
    {
        $this->libros->actualizarLibro($libro, $request->validated());

        return redirect()->route('libros.listar')->with('success', 'Libro actualizado correctamente.');
    }

    // Eliminación: eliminar($id) -> Eliminar obra (soft delete)
    public function eliminar(Libro $libro): RedirectResponse
    {
        $libro->delete();

        return redirect()->route('libros.listar')->with('success', 'Libro eliminado correctamente.');
    }

    /**
     * Compatibilidad: delega al servicio (lógica en ServicioLibros).
     *
     * @return Builder<Libro>
     */
    protected function consultaFiltrada(string $search, ?int $autorId = null, ?int $categoriaId = null, ?int $coleccionId = null): Builder
    {
        return $this->libros->consultaFiltrada($search, $autorId, $categoriaId, $coleccionId);
    }
}
