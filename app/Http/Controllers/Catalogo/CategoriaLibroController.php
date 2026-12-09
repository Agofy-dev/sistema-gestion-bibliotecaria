<?php

declare(strict_types=1);

namespace App\Http\Controllers\Catalogo;

use App\Http\Controllers\Controller;
use App\Http\Requests\Catalogo\ActualizarCategoriaLibroRequest;
use App\Http\Requests\Catalogo\GuardarCategoriaLibroRequest;
use App\Http\Requests\Catalogo\ListarCategoriasLibroRequest;
use App\Models\CategoriaLibro;
use App\Support\CategoriasSugeridas;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class CategoriaLibroController extends Controller
{
    // Lectura: listar() -> Lista paginada de categorías con búsqueda opcional (?search=...)
    public function listar(ListarCategoriasLibroRequest $request): View
    {
        $search = trim((string) $request->validated('search') ?? '');

        $categorias = $this->consultaFiltrada($search)
            ->orderBy('id', 'desc')
            ->paginate(15)
            ->withQueryString();

        return view('categorias-libro.listar', compact('categorias', 'search'));
    }

    // Formulario de creación
    public function crear(): View
    {
        $sugerencias = CategoriasSugeridas::paraFormulario(
            CategoriaLibro::withTrashed()->pluck('nombre')
        );

        return view('categorias-libro.crear', compact('sugerencias'));
    }

    // Creación: guardar($datos) -> Guardar nueva categoría
    public function guardar(GuardarCategoriaLibroRequest $request): RedirectResponse
    {
        CategoriaLibro::create($request->validated());

        Cache::forget('catalogo.categorias');

        return redirect()->route('categorias-libro.listar')->with('success', 'Categoría creada exitosamente.');
    }

    // Lectura: obtenerPorId($id) -> Detalle de la categoría
    public function mostrar(CategoriaLibro $categoria): View
    {
        return view('categorias-libro.mostrar', compact('categoria'));
    }

    // Formulario de edición: getById($id)
    public function editar(CategoriaLibro $categoria): View
    {
        return view('categorias-libro.editar', compact('categoria'));
    }

    // Actualización: actualizar($id, $datos) -> Actualizar categoría
    public function actualizar(ActualizarCategoriaLibroRequest $request, CategoriaLibro $categoria): RedirectResponse
    {
        $categoria->update($request->validated());

        Cache::forget('catalogo.categorias');

        return redirect()->route('categorias-libro.listar')->with('success', 'Categoría actualizada correctamente.');
    }

    // Eliminación: eliminar($id) -> Eliminar categoría (soft delete)
    public function eliminar(CategoriaLibro $categoria): RedirectResponse
    {
        $categoria->delete();

        Cache::forget('catalogo.categorias');

        return redirect()->route('categorias-libro.listar')->with('success', 'Categoría eliminada correctamente.');
    }

    /**
     * Construye la consulta base con filtro de búsqueda opcional.
     *
     * Usa LOWER() + LIKE escapando comodines para un comportamiento
     * insensible a mayúsculas idéntico en PostgreSQL y SQLite
     * (LIKE es sensible a mayúsculas en PostgreSQL).
     *
     * @return Builder<CategoriaLibro>
     */
    protected function consultaFiltrada(string $search): Builder
    {
        $query = CategoriaLibro::query();

        if ($search === '') {
            return $query;
        }

        $pattern = '%'.mb_strtolower(addcslashes($search, '%_\\'), 'UTF-8').'%';

        return $query->where(function (Builder $inner) use ($pattern): void {
            $inner->whereRaw("LOWER(nombre) LIKE ? ESCAPE '\\'", [$pattern]);
        });
    }
}
