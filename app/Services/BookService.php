<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\TransactionDetail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class BookService
{
    public function filteredQuery(string $search, ?int $authorId = null, ?int $categoryId = null, ?string $estado = null): Builder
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

    public function filteredCopies(string $search): Builder
    {
        $query = BookCopy::query();

        if ($search === '') {
            return $query;
        }

        $pattern = '%'.mb_strtolower(addcslashes($search, '%_\\'), 'UTF-8').'%';

        return $query->where(function (Builder $inner) use ($pattern): void {
            $inner->whereRaw("LOWER(barcode) LIKE ? ESCAPE '\\'", [$pattern])
                ->orWhereRaw("LOWER(cota) LIKE ? ESCAPE '\\'", [$pattern])
                ->orWhereHas('book', function (Builder $bookQuery) use ($pattern): void {
                    $bookQuery->whereRaw("LOWER(titulo) LIKE ? ESCAPE '\\'", [$pattern]);
                });
        });
    }

    /**
     * @param array<string, mixed> $validated
     */
    public function createBook(array $validated): Book
    {
        return DB::transaction(function () use ($validated): mixed {
            $book = Book::create(Arr::except($validated, ['authors', 'categories']));
            $book->authors()->sync($validated['authors'] ?? []);
            $book->categories()->sync($validated['categories'] ?? []);

            return $book;
        });
    }

    /**
     * @param array<string, mixed> $validated
     */
    public function updateBook(Book $book, array $validated): Book
    {
        return DB::transaction(function () use ($book, $validated): mixed {
            $book->update(Arr::except($validated, ['authors', 'categories']));
            $book->authors()->sync($validated['authors'] ?? []);
            $book->categories()->sync($validated['categories'] ?? []);

            return $book->refresh();
        });
    }

    public function assertCopyAvailable(BookCopy $copy): void
    {
        $hasActiveLoan = $copy->transactionDetails()
            ->where('status', TransactionDetail::STATUS_PRESTADO)
            ->whereHas('transaction', function (Builder $q): void {
                $q->whereIn('status', ['activa', 'vencida']);
            })
            ->exists();

        if ($hasActiveLoan) {
            abort(422, 'No se puede modificar un ejemplar con préstamo activo.');
        }
    }
}
