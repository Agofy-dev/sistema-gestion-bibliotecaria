<?php

namespace App\Http\Controllers\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Requests\Catalog\StoreBookCollectionRequest;
use App\Http\Requests\Catalog\UpdateBookCollectionRequest;
use App\Models\BookCollection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\View\View;

class BookCollectionController extends Controller implements HasMiddleware
{
    /**
     * Middleware de protección usando el estándar moderno de Laravel (HasMiddleware).
     * Restringe el acceso completo al módulo si el usuario tiene rol de 'lector'.
     */
    public static function middleware(): array
    {
        return [
            function ($request, $next) {
                $user = auth()->user();

                if (! $user || $user->hasRole('lector')) {
                    abort(403, 'No tiene permisos para acceder al Módulo de Colecciones.');
                }

                return $next($request);
            },
        ];
    }

    // Read: getAll() -> Lista paginada de colecciones con búsqueda opcional (?search=...)
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $collections = $this->filteredQuery($search)
            ->withCount('books')
            ->orderBy('id', 'desc')
            ->paginate(15)
            ->withQueryString();

        return view('book-collections.index', compact('collections', 'search'));
    }

    // Formulario de creación
    public function create(): View
    {
        return view('book-collections.create');
    }

    // Create: create($datos) -> Guardar nueva colección
    public function store(StoreBookCollectionRequest $request): RedirectResponse
    {
        BookCollection::create($request->validated());

        return redirect()->route('book-collections.index')->with('success', 'Colección creada exitosamente.');
    }

    // Read: getById($id) -> Detalle de la colección con sus libros asociados
    public function show(BookCollection $book_collection): View
    {
        $book_collection->loadCount('books');

        $books = $book_collection->books()->orderBy('id', 'desc')->paginate(10);

        return view('book-collections.show', ['collection' => $book_collection, 'books' => $books]);
    }

    // Formulario de edición: getById($id)
    public function edit(BookCollection $book_collection): View
    {
        return view('book-collections.edit', ['collection' => $book_collection]);
    }

    // Update: update($id, $datos) -> Actualizar colección
    public function update(UpdateBookCollectionRequest $request, BookCollection $book_collection): RedirectResponse
    {
        $book_collection->update($request->validated());

        return redirect()->route('book-collections.index')->with('success', 'Colección actualizada correctamente.');
    }

    // Delete: delete($id) -> Eliminar colección (soft delete)
    public function destroy(BookCollection $book_collection): RedirectResponse
    {
        $book_collection->delete();

        return redirect()->route('book-collections.index')->with('success', 'Colección eliminada correctamente.');
    }

    /**
     * Construye la consulta base con filtro de búsqueda opcional.
     *
     * Usa LOWER() + LIKE escapando comodines para un comportamiento
     * insensible a mayúsculas idéntico en PostgreSQL y SQLite
     * (LIKE es sensible a mayúsculas en PostgreSQL).
     *
     * @return \Illuminate\Database\Eloquent\Builder<BookCollection>
     */
    protected function filteredQuery(string $search): \Illuminate\Database\Eloquent\Builder
    {
        $query = BookCollection::query();

        if ($search === '') {
            return $query;
        }

        $pattern = '%'.mb_strtolower(addcslashes($search, '%_\\'), 'UTF-8').'%';

        return $query->where(function ($inner) use ($pattern) {
            $inner->whereRaw("LOWER(name) LIKE ? ESCAPE '\\'", [$pattern])
                ->orWhereRaw("LOWER(code) LIKE ? ESCAPE '\\'", [$pattern]);
        });
    }
}
