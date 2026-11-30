<?php

declare(strict_types=1);

namespace App\Http\Controllers\PhysicalInventory;

use App\Http\Controllers\Controller;
use App\Http\Requests\PhysicalInventory\IndexBookCopyRequest;
use App\Http\Requests\PhysicalInventory\StoreBookCopyRequest;
use App\Http\Requests\PhysicalInventory\UpdateBookCopyRequest;
use App\Models\Book;
use App\Models\BookCopy;
use App\Services\BookService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class BookCopyController extends Controller
{
    public function __construct(private BookService $books)
    {
    }

    public function index(IndexBookCopyRequest $request): View
    {
        $filters = $request->validated();

        $search = trim((string) ($filters['search'] ?? ''));
        $operationalStatus = $filters['operational_status'] ?? null;
        $restricted = isset($filters['is_restricted']) ? $request->boolean('is_restricted') : null;

        $copies = $this->books->filteredCopies($search, $operationalStatus, $restricted)
            ->with(['book'])
            ->orderBy('id', 'desc')
            ->paginate(15)
            ->withQueryString();

        return view('book-copies.index', compact('copies', 'search', 'operationalStatus', 'restricted'));
    }

    public function create(): View
    {
        $books = Book::orderBy('title')->get();

        return view('book-copies.create', compact('books'));
    }

    public function store(StoreBookCopyRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['is_restricted'] = $request->boolean('is_restricted');

        BookCopy::create($data);

        return redirect()->route('book-copies.index')->with('success', 'Ejemplar creado exitosamente.');
    }

    public function show(BookCopy $book_copy): View
    {
        $book_copy->load(['book']);

        return view('book-copies.show', ['copy' => $book_copy]);
    }

    public function edit(BookCopy $book_copy): View
    {
        $books = Book::orderBy('title')->get();

        return view('book-copies.edit', ['copy' => $book_copy, 'books' => $books]);
    }

    public function update(UpdateBookCopyRequest $request, BookCopy $book_copy): RedirectResponse
    {
        $this->books->assertCopyAvailable($book_copy);

        $data = $request->validated();
        $data['is_restricted'] = $request->boolean('is_restricted');

        $book_copy->update($data);

        return redirect()->route('book-copies.index')->with('success', 'Ejemplar actualizado correctamente.');
    }

    public function destroy(BookCopy $book_copy): RedirectResponse
    {
        $this->books->assertCopyAvailable($book_copy);

        $book_copy->delete();

        return redirect()->route('book-copies.index')->with('success', 'Ejemplar eliminado correctamente.');
    }
}
