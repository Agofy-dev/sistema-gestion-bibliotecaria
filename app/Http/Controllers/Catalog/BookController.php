<?php

declare(strict_types=1);

namespace App\Http\Controllers\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Requests\Catalog\StoreBookRequest;
use App\Http\Requests\Catalog\UpdateBookRequest;
use App\Models\Author;
use App\Models\Book;
use App\Models\BookCategory;
use App\Models\BookCollection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Illuminate\Database\Eloquent\Builder;

class BookController extends Controller
{
    // Read: getAll() -> Lista paginada de libros con búsqueda y filtros opcionales
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'author_id' => ['nullable', 'integer', Rule::exists('authors', 'id')->whereNull('deleted_at')],
            'category_id' => ['nullable', 'integer', Rule::exists('book_categories', 'id')->whereNull('deleted_at')],
            'estado' => ['nullable', 'string', Rule::in([Book::STATUS_DISPONIBLE, Book::STATUS_PRESTADO, Book::STATUS_RESERVADO, Book::STATUS_INACTIVO])],
        ]);

        $search = trim((string) ($filters['search'] ?? ''));
        $authorId = isset($filters['author_id']) ? (int) $filters['author_id'] : null;
        $categoryId = isset($filters['category_id']) ? (int) $filters['category_id'] : null;
        $estado = $filters['estado'] ?? null;

        $books = $this->filteredQuery($search, $authorId, $categoryId, $estado)
            ->with(['authors', 'categories', 'collection'])
            ->withCount('copies')
            ->orderBy('id', 'desc')
            ->paginate(15)
            ->withQueryString();

        $authors = Author::orderBy('name')->get();
        $categories = BookCategory::orderBy('name')->get();

        return view('books.index', compact('books', 'search', 'authors', 'categories', 'authorId', 'categoryId', 'estado'));
    }

    // Formulario de creación
    public function create(): View
    {
        $authors = Author::orderBy('name')->get();
        $categories = BookCategory::orderBy('name')->get();
        $collections = BookCollection::orderBy('name')->get();

        return view('books.create', compact('authors', 'categories', 'collections'));
    }

    // Create: create($datos) -> Guardar nuevo libro con sus pivotes
    public function store(StoreBookRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated): void {
            $book = Book::create(Arr::except($validated, ['authors', 'categories']));
            $book->authors()->sync($validated['authors'] ?? []);
            $book->categories()->sync($validated['categories'] ?? []);
        });

        return redirect()->route('books.index')->with('success', 'Libro creado exitosamente.');
    }

    // Read: getById($id) -> Detalle del libro con sus ejemplares
    public function show(Book $book): View
    {
        $book->load(['authors', 'categories', 'collection'])->loadCount('copies');

        $copies = $book->copies()->with(['bookCase'])->orderBy('id', 'desc')->paginate(10);

        return view('books.show', compact('book', 'copies'));
    }

    // Formulario de edición: getById($id)
    public function edit(Book $book): View
    {
        $book->load(['authors', 'categories']);

        $authors = Author::orderBy('name')->get();
        $categories = BookCategory::orderBy('name')->get();
        $collections = BookCollection::orderBy('name')->get();

        return view('books.edit', compact('book', 'authors', 'categories', 'collections'));
    }

    // Update: update($id, $datos) -> Actualizar libro con sus pivotes
    public function update(UpdateBookRequest $request, Book $book): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($book, $validated): void {
            $book->update(Arr::except($validated, ['authors', 'categories']));
            $book->authors()->sync($validated['authors'] ?? []);
            $book->categories()->sync($validated['categories'] ?? []);
        });

        return redirect()->route('books.index')->with('success', 'Libro actualizado correctamente.');
    }

    // Delete: delete($id) -> Eliminar libro (soft delete)
    public function destroy(Book $book): RedirectResponse
    {
        $book->delete();

        return redirect()->route('books.index')->with('success', 'Libro eliminado correctamente.');
    }

    /**
     * Construye la consulta base con búsqueda y filtros opcionales.
     *
     * La búsqueda usa LOWER() + LIKE escapando comodines para un comportamiento
     * insensible a mayúsculas idéntico en PostgreSQL y SQLite
     * (LIKE es sensible a mayúsculas en PostgreSQL).
     * Los filtros se combinan con AND: búsqueda Y autor Y categoría Y estado.
     *
     * @return \Illuminate\Database\Eloquent\Builder<Book>
     */
    protected function filteredQuery(string $search, ?int $authorId = null, ?int $categoryId = null, ?string $estado = null): \Illuminate\Database\Eloquent\Builder
    {
        $query = Book::query();

        if ($search !== '') {
            $pattern = '%'.mb_strtolower(addcslashes($search, '%_\\'), 'UTF-8').'%';

            $query->where(function (Builder $inner) use ($pattern): void {
                $inner->whereRaw("LOWER(titulo) LIKE ? ESCAPE '\\'", [$pattern])
                    ->orWhereRaw("LOWER(isbn) LIKE ? ESCAPE '\\'", [$pattern]);
            });
        }

        if ($authorId !== null) {
            $query->whereHas('authors', fn (Builder $authors) => $authors->whereKey($authorId));
        }

        if ($categoryId !== null) {
            $query->whereHas('categories', fn (Builder $categories) => $categories->whereKey($categoryId));
        }

        if ($estado !== null && $estado !== '') {
            $query->where('estado', $estado);
        }

        return $query;
    }
}
