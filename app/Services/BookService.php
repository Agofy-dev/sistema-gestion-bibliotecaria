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
    public function filteredQuery(
        string $search,
        ?int $authorId = null,
        ?int $categoryId = null,
        ?int $collectionId = null
    ): Builder {
        $query = Book::query();

        if ($search !== '') {
            $pattern = '%'.mb_strtolower(addcslashes($search, '%_\\'), 'UTF-8').'%';

            $query->where(function (Builder $inner) use ($pattern): void {
                $inner->whereRaw("LOWER(title) LIKE ? ESCAPE '\\'", [$pattern])
                    ->orWhereRaw("LOWER(isbn) LIKE ? ESCAPE '\\'", [$pattern]);
            });
        }

        if ($authorId !== null) {
            $query->whereHas('authors', fn (Builder $authors) => $authors->whereKey($authorId));
        }

        if ($categoryId !== null) {
            $query->whereHas('categories', fn (Builder $categories) => $categories->whereKey($categoryId));
        }

        if ($collectionId !== null) {
            $query->whereHas('collections', fn (Builder $collections) => $collections->whereKey($collectionId));
        }

        return $query;
    }

    public function filteredCopies(string $search, ?string $operationalStatus = null, ?bool $restricted = null): Builder
    {
        $query = BookCopy::query();

        if ($search !== '') {
            $pattern = '%'.mb_strtolower(addcslashes($search, '%_\\'), 'UTF-8').'%';

            $query->where(function (Builder $inner) use ($pattern): void {
                $inner->whereRaw("LOWER(barcode) LIKE ? ESCAPE '\\'", [$pattern])
                    ->orWhereHas('book', function (Builder $bookQuery) use ($pattern): void {
                        $bookQuery->whereRaw("LOWER(title) LIKE ? ESCAPE '\\'", [$pattern]);
                    });
            });
        }

        if ($operationalStatus !== null && $operationalStatus !== '') {
            $query->where('operational_status', $operationalStatus);
        }

        if ($restricted !== null) {
            $query->where('is_restricted', $restricted);
        }

        return $query;
    }

    /**
     * @param array<string, mixed> $validated
     */
    public function createBook(array $validated): Book
    {
        return DB::transaction(function () use ($validated): mixed {
            $book = Book::create(Arr::except($validated, ['authors', 'categories', 'collections']));
            $book->authors()->sync($validated['authors'] ?? []);
            $book->categories()->sync($validated['categories'] ?? []);
            $book->collections()->sync($validated['collections'] ?? []);

            return $book;
        });
    }

    /**
     * @param array<string, mixed> $validated
     */
    public function updateBook(Book $book, array $validated): Book
    {
        return DB::transaction(function () use ($book, $validated): mixed {
            $book->update(Arr::except($validated, ['authors', 'categories', 'collections']));
            $book->authors()->sync($validated['authors'] ?? []);
            $book->categories()->sync($validated['categories'] ?? []);
            $book->collections()->sync($validated['collections'] ?? []);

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
