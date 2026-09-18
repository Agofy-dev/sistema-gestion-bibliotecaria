<?php

declare(strict_types=1);

namespace App\Http\Controllers\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Requests\Catalog\StoreAuthorRequest;
use App\Http\Requests\Catalog\UpdateAuthorRequest;
use App\Models\Author;
use Illuminate\Http\RedirectResponse;
use App\Http\Requests\Catalog\IndexAuthorRequest;
use Illuminate\View\View;
use Illuminate\Support\Facades\Cache;
use Illuminate\Database\Eloquent\Builder;

class AuthorController extends Controller
{
    // Read: getAll() -> Lista paginada de autores con búsqueda opcional (?search=...)
    public function index(IndexAuthorRequest $request): View
    {
        $search = trim((string) $request->validated('search') ?? '');

        $authors = $this->filteredQuery($search)
            ->orderBy('id', 'desc')
            ->paginate(15)
            ->withQueryString();

        return view('authors.index', compact('authors', 'search'));
    }

    // Formulario de creación
    public function create(): View
    {
        return view('authors.create');
    }

    // Create: create($datos) -> Guardar nuevo autor
    public function store(StoreAuthorRequest $request): RedirectResponse
    {
        Author::create($request->validated());

        Cache::forget('catalog.authors');

        return redirect()->route('authors.index')->with('success', 'Autor creado exitosamente.');
    }

    // Read: getById($id) -> Detalle del autor
    public function show(Author $author): View
    {
        return view('authors.show', compact('author'));
    }

    // Formulario de edición: getById($id)
    public function edit(Author $author): View
    {
        return view('authors.edit', compact('author'));
    }

    // Update: update($id, $datos) -> Actualizar autor
    public function update(UpdateAuthorRequest $request, Author $author): RedirectResponse
    {
        $author->update($request->validated());

        Cache::forget('catalog.authors');

        return redirect()->route('authors.index')->with('success', 'Autor actualizado correctamente.');
    }

    // Delete: delete($id) -> Eliminar autor (soft delete)
    public function destroy(Author $author): RedirectResponse
    {
        $author->delete();

        Cache::forget('catalog.authors');

        return redirect()->route('authors.index')->with('success', 'Autor eliminado correctamente.');
    }

    /**
     * Construye la consulta base con filtro de búsqueda opcional.
     *
     * Usa LOWER() + LIKE escapando comodines para un comportamiento
     * insensible a mayúsculas idéntico en PostgreSQL y SQLite
     * (LIKE es sensible a mayúsculas en PostgreSQL).
     *
     * @return \Illuminate\Database\Eloquent\Builder<Author>
     */
    protected function filteredQuery(string $search): \Illuminate\Database\Eloquent\Builder
    {
        $query = Author::query();

        if ($search === '') {
            return $query;
        }

        $pattern = '%'.mb_strtolower(addcslashes($search, '%_\\'), 'UTF-8').'%';

        return $query->where(function (Builder $inner) use ($pattern): void {
            $inner->whereRaw("LOWER(name) LIKE ? ESCAPE '\\'", [$pattern])
                ->orWhereRaw("LOWER(code) LIKE ? ESCAPE '\\'", [$pattern]);
        });
    }
}
