<?php

declare(strict_types=1);

namespace App\Http\Controllers\Catalogo;

use App\Http\Controllers\Controller;
use App\Http\Requests\Catalogo\ActualizarColeccionLibroRequest;
use App\Http\Requests\Catalogo\GuardarColeccionLibroRequest;
use App\Http\Requests\Catalogo\ListarColeccionesLibroRequest;
use App\Models\ColeccionLibro;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class ColeccionLibroController extends Controller
{
    // Lectura: listar() -> Lista paginada de colecciones con búsqueda opcional (?search=...)
    public function listar(ListarColeccionesLibroRequest $request): View
    {
        $search = trim((string) $request->validated('search') ?? '');

        $colecciones = $this->consultaFiltrada($search)
            ->withCount('libros')
            ->orderBy('id', 'desc')
            ->paginate(15)
            ->withQueryString();

        return view('colecciones-libro.listar', compact('colecciones', 'search'));
    }

    // Formulario de creación
    public function crear(): View
    {
        return view('colecciones-libro.crear');
    }

    // Creación: guardar($datos) -> Guardar nueva colección
    public function guardar(GuardarColeccionLibroRequest $request): RedirectResponse
    {
        ColeccionLibro::create($request->validated());

        Cache::forget('catalogo.colecciones');

        return redirect()->route('colecciones-libro.listar')->with('success', 'Colección creada exitosamente.');
    }

    // Lectura: obtenerPorId($id) -> Detalle de la colección con sus libros asociados
    public function mostrar(ColeccionLibro $coleccion): View
    {
        $coleccion->loadCount('libros');

        $libros = $coleccion->libros()->orderBy('id', 'desc')->paginate(10);

        return view('colecciones-libro.mostrar', compact('coleccion', 'libros'));
    }

    // Formulario de edición: getById($id)
    public function editar(ColeccionLibro $coleccion): View
    {
        return view('colecciones-libro.editar', compact('coleccion'));
    }

    // Actualización: actualizar($id, $datos) -> Actualizar colección
    public function actualizar(ActualizarColeccionLibroRequest $request, ColeccionLibro $coleccion): RedirectResponse
    {
        $coleccion->update($request->validated());

        Cache::forget('catalogo.colecciones');

        return redirect()->route('colecciones-libro.listar')->with('success', 'Colección actualizada correctamente.');
    }

    // Eliminación: eliminar($id) -> Eliminar colección (soft delete)
    public function eliminar(ColeccionLibro $coleccion): RedirectResponse
    {
        $coleccion->delete();

        Cache::forget('catalogo.colecciones');

        return redirect()->route('colecciones-libro.listar')->with('success', 'Colección eliminada correctamente.');
    }

    /**
     * Construye la consulta base con filtro de búsqueda opcional.
     *
     * Usa LOWER() + LIKE escapando comodines para un comportamiento
     * insensible a mayúsculas idéntico en PostgreSQL y SQLite
     * (LIKE es sensible a mayúsculas en PostgreSQL).
     *
     * @return Builder<ColeccionLibro>
     */
    protected function consultaFiltrada(string $search): Builder
    {
        $query = ColeccionLibro::query();

        if ($search === '') {
            return $query;
        }

        $pattern = '%'.mb_strtolower(addcslashes($search, '%_\\'), 'UTF-8').'%';

        return $query->where(function (Builder $inner) use ($pattern): void {
            $inner->whereRaw("LOWER(nombre) LIKE ? ESCAPE '\\'", [$pattern]);
        });
    }
}
