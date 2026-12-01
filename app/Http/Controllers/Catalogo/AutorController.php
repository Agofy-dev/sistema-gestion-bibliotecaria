<?php

declare(strict_types=1);

namespace App\Http\Controllers\Catalogo;

use App\Http\Controllers\Controller;
use App\Http\Requests\Catalogo\ActualizarAutorRequest;
use App\Http\Requests\Catalogo\GuardarAutorRequest;
use App\Http\Requests\Catalogo\ListarAutoresRequest;
use App\Models\Autor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class AutorController extends Controller
{
    // Lectura: listar() -> Lista paginada de autores con búsqueda opcional (?search=...)
    public function listar(ListarAutoresRequest $request): View
    {
        $search = trim((string) $request->validated('search') ?? '');

        $autores = $this->consultaFiltrada($search)
            ->orderBy('id', 'desc')
            ->paginate(15)
            ->withQueryString();

        return view('autores.listar', compact('autores', 'search'));
    }

    // Formulario de creación
    public function crear(): View
    {
        return view('autores.crear');
    }

    // Creación: guardar($datos) -> Guardar nuevo autor
    public function guardar(GuardarAutorRequest $request): RedirectResponse
    {
        Autor::create($request->validated());

        Cache::forget('catalogo.autores');

        return redirect()->route('autores.listar')->with('success', 'Autor creado exitosamente.');
    }

    // Lectura: obtenerPorId($id) -> Detalle del autor
    public function mostrar(Autor $autor): View
    {
        return view('autores.mostrar', compact('autor'));
    }

    // Formulario de edición: getById($id)
    public function editar(Autor $autor): View
    {
        return view('autores.editar', compact('autor'));
    }

    // Actualización: actualizar($id, $datos) -> Actualizar autor
    public function actualizar(ActualizarAutorRequest $request, Autor $autor): RedirectResponse
    {
        $autor->update($request->validated());

        Cache::forget('catalogo.autores');

        return redirect()->route('autores.listar')->with('success', 'Autor actualizado correctamente.');
    }

    // Eliminación: eliminar($id) -> Eliminar autor (soft delete)
    public function eliminar(Autor $autor): RedirectResponse
    {
        $autor->delete();

        Cache::forget('catalogo.autores');

        return redirect()->route('autores.listar')->with('success', 'Autor eliminado correctamente.');
    }

    /**
     * Construye la consulta base con filtro de búsqueda opcional.
     *
     * Usa LOWER() + LIKE escapando comodines para un comportamiento
     * insensible a mayúsculas idéntico en PostgreSQL y SQLite
     * (LIKE es sensible a mayúsculas en PostgreSQL).
     *
     * @return Builder<Autor>
     */
    protected function consultaFiltrada(string $search): Builder
    {
        $query = Autor::query();

        if ($search === '') {
            return $query;
        }

        $pattern = '%'.mb_strtolower(addcslashes($search, '%_\\'), 'UTF-8').'%';

        return $query->where(function (Builder $inner) use ($pattern): void {
            $inner->whereRaw("LOWER(nombre) LIKE ? ESCAPE '\\'", [$pattern]);
        });
    }
}
