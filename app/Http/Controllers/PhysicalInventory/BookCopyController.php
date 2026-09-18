<?php

declare(strict_types=1);

namespace App\Http\Controllers\PhysicalInventory;

use App\Http\Controllers\Controller;
use App\Http\Requests\PhysicalInventory\StoreBookCopyRequest;
use App\Http\Requests\PhysicalInventory\UpdateBookCopyRequest;
use App\Models\Book;
use App\Models\BookCase;
use App\Models\BookCopy;
use App\Services\BookService;
use Illuminate\Http\RedirectResponse;
use App\Http\Requests\PhysicalInventory\IndexBookCopyRequest;
use Illuminate\View\View;
use Illuminate\Database\Eloquent\Builder;

class BookCopyController extends Controller
{
    public function __construct(private BookService $books)
    {
    }

    public function index(IndexBookCopyRequest $request): View
    {
        $search = trim((string) $request->validated('search') ?? '');

        $copies = $this->books->filteredCopies($search)
            ->with(['book', 'bookCase'])
            ->orderBy('id', 'desc')
            ->paginate(15)
            ->withQueryString();

        return view('book-copies.index', compact('copies', 'search'));
    }

    public function create(): View
    {
        $books = Book::orderBy('titulo')->get();
        $cases = BookCase::orderBy('name')->get();

        return view('book-copies.create', compact('books', 'cases'));
    }

    public function store(StoreBookCopyRequest $request): RedirectResponse
    {
        BookCopy::create($request->validated());

        return redirect()->route('book-copies.index')->with('success', 'Ejemplar creado exitosamente.');
    }

    public function show(BookCopy $book_copy): View
    {
        $book_copy->load(['book', 'bookCase']);

        return view('book-copies.show', ['copy' => $book_copy]);
    }

    public function edit(BookCopy $book_copy): View
    {
        $books = Book::orderBy('titulo')->get();
        $cases = BookCase::orderBy('name')->get();

        return view('book-copies.edit', ['copy' => $book_copy, 'books' => $books, 'cases' => $cases]);
    }

    public function update(UpdateBookCopyRequest $request, BookCopy $book_copy): RedirectResponse
    {
        $this->books->assertCopyAvailable($book_copy);

        $book_copy->update($request->validated());

        return redirect()->route('book-copies.index')->with('success', 'Ejemplar actualizado correctamente.');
    }

    public function destroy(BookCopy $book_copy): RedirectResponse
    {
        $this->books->assertCopyAvailable($book_copy);

        $book_copy->delete();

        return redirect()->route('book-copies.index')->with('success', 'Ejemplar eliminado correctamente.');
    }

    protected function filteredQuery(string $search): \Illuminate\Database\Eloquent\Builder
    {
        return $this->books->filteredCopies($search);
    }

    protected function assertNotOnLoan(BookCopy $copy): void
    {
        $this->books->assertCopyAvailable($copy);
    }
}
