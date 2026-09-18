<?php

declare(strict_types=1);

namespace App\Http\Controllers\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Requests\Catalog\IndexBookRequest;
use App\Http\Requests\Catalog\StoreBookRequest;
use App\Http\Requests\Catalog\UpdateBookRequest;
use App\Models\Author;
use App\Models\Book;
use App\Models\BookCategory;
use App\Models\BookCollection;
use App\Services\BookService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Support\Facades\Cache;

class BookController extends Controller
{
    public function __construct(private BookService $books)
    {
    }
    // Read: getAll() -> Lista paginada de libros con búsqueda y filtros opcionales
    public function index(IndexBookRequest $request): View
    {
        $filters = $request->validated();

        $search = trim((string) ($filters['search'] ?? ''));
        $authorId = isset($filters['author_id']) ? (int) $filters['author_id'] : null;
        $categoryId = isset($filters['category_id']) ? (int) $filters['category_id'] : null;
        $estado = $filters['estado'] ?? null;

        $books = $this->books->filteredQuery($search, $authorId, $categoryId, $estado)
            ->orderBy('id', 'desc')
            ->paginate(15)
            ->withQueryString();

        $authors = Author::hydrate(Cache::remember('catalog.authors', 1800, fn (): array => Author::orderBy('name')->get()->toArray()));
        $categories = BookCategory::hydrate(Cache::remember('catalog.categories', 1800, fn (): array => BookCategory::orderBy('name')->get()->toArray()));

        return view('books.index', compact('books', 'search', 'authors', 'categories', 'authorId', 'categoryId', 'estado'));
    }

    // Formulario de creación
    public function create(): View
    {
        $authors = Author::hydrate(Cache::remember('catalog.authors', 1800, fn (): array => Author::orderBy('name')->get()->toArray()));
        $categories = BookCategory::hydrate(Cache::remember('catalog.categories', 1800, fn (): array => BookCategory::orderBy('name')->get()->toArray()));
        $collections = BookCollection::hydrate(Cache::remember('catalog.collections', 1800, fn (): array => BookCollection::orderBy('name')->get()->toArray()));

        return view('books.create', compact('authors', 'categories', 'collections'));
    }

    // Create: create($datos) -> Guardar nuevo libro con sus pivotes
    public function store(StoreBookRequest $request): RedirectResponse
    {
        $this->books->createBook($request->validated());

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

        $authors = Author::hydrate(Cache::remember('catalog.authors', 1800, fn (): array => Author::orderBy('name')->get()->toArray()));
        $categories = BookCategory::hydrate(Cache::remember('catalog.categories', 1800, fn (): array => BookCategory::orderBy('name')->get()->toArray()));
        $collections = BookCollection::hydrate(Cache::remember('catalog.collections', 1800, fn (): array => BookCollection::orderBy('name')->get()->toArray()));

        return view('books.edit', compact('book', 'authors', 'categories', 'collections'));
    }

    // Update: update($id, $datos) -> Actualizar libro con sus pivotes
    public function update(UpdateBookRequest $request, Book $book): RedirectResponse
    {
        $this->books->updateBook($book, $request->validated());

        return redirect()->route('books.index')->with('success', 'Libro actualizado correctamente.');
    }

    // Delete: delete($id) -> Eliminar libro (soft delete)
    public function destroy(Book $book): RedirectResponse
    {
        $book->delete();

        return redirect()->route('books.index')->with('success', 'Libro eliminado correctamente.');
    }

    /**
     * Compatibilidad: delega al servicio (lógica en BookService).
     *
     * @return \Illuminate\Database\Eloquent\Builder<Book>
     */
    protected function filteredQuery(string $search, ?int $authorId = null, ?int $categoryId = null, ?string $estado = null): \Illuminate\Database\Eloquent\Builder
    {
        return $this->books->filteredQuery($search, $authorId, $categoryId, $estado);
    }
}
