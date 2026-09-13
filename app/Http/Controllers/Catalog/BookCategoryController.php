<?php

namespace App\Http\Controllers\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Requests\Catalog\StoreBookCategoryRequest;
use App\Http\Requests\Catalog\UpdateBookCategoryRequest;
use App\Models\BookCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\View\View;

class BookCategoryController extends Controller implements HasMiddleware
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
                    abort(403, 'No tiene permisos para acceder al Módulo de Categorías.');
                }

                return $next($request);
            },
        ];
    }

    // Read: getAll() -> Lista paginada de categorías con búsqueda opcional (?search=...)
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $categories = $this->filteredQuery($search)
            ->orderBy('id', 'desc')
            ->paginate(15)
            ->withQueryString();

        return view('book-categories.index', compact('categories', 'search'));
    }

    // Formulario de creación
    public function create(): View
    {
        return view('book-categories.create');
    }

    // Create: create($datos) -> Guardar nueva categoría
    public function store(StoreBookCategoryRequest $request): RedirectResponse
    {
        BookCategory::create($request->validated());

        return redirect()->route('book-categories.index')->with('success', 'Categoría creada exitosamente.');
    }

    // Read: getById($id) -> Detalle de la categoría
    public function show(BookCategory $book_category): View
    {
        return view('book-categories.show', ['category' => $book_category]);
    }

    // Formulario de edición: getById($id)
    public function edit(BookCategory $book_category): View
    {
        return view('book-categories.edit', ['category' => $book_category]);
    }

    // Update: update($id, $datos) -> Actualizar categoría
    public function update(UpdateBookCategoryRequest $request, BookCategory $book_category): RedirectResponse
    {
        $book_category->update($request->validated());

        return redirect()->route('book-categories.index')->with('success', 'Categoría actualizada correctamente.');
    }

    // Delete: delete($id) -> Eliminar categoría (soft delete)
    public function destroy(BookCategory $book_category): RedirectResponse
    {
        $book_category->delete();

        return redirect()->route('book-categories.index')->with('success', 'Categoría eliminada correctamente.');
    }

    /**
     * Construye la consulta base con filtro de búsqueda opcional.
     *
     * Usa LOWER() + LIKE escapando comodines para un comportamiento
     * insensible a mayúsculas idéntico en PostgreSQL y SQLite
     * (LIKE es sensible a mayúsculas en PostgreSQL).
     *
     * @return \Illuminate\Database\Eloquent\Builder<BookCategory>
     */
    protected function filteredQuery(string $search): \Illuminate\Database\Eloquent\Builder
    {
        $query = BookCategory::query();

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
