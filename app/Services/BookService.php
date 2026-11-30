<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Inspection;
use App\Models\Reading;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Query\Builder as QueryBuilder;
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
                $inner->whereRaw("LOWER(codigo_barras) LIKE ? ESCAPE '\\'", [$pattern])
                    ->orWhereHas('book', function (Builder $bookQuery) use ($pattern): void {
                        $bookQuery->whereRaw("LOWER(titulo) LIKE ? ESCAPE '\\'", [$pattern]);
                    });
            });
        }

        if ($operationalStatus !== null && $operationalStatus !== '') {
            $query->where('estado_operativo', $operationalStatus);
        }

        if ($restricted !== null) {
            $query->where('es_restringido', $restricted);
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

    /**
     * Ejemplares de una obra con disponibilidad resuelta en la misma consulta.
     *
     * Evita el N+1 del catálogo del Lector: la lectura activa y el resultado de
     * la última inspección válida viajan como subconsultas correlacionadas.
     *
     * @return Collection<int, BookCopy>
     */
    public function copiesWithAvailability(Book $book): Collection
    {
        $activeReading = Reading::query()
            ->select('id')
            ->whereColumn('lecturas.ejemplar_id', 'ejemplares.id')
            ->whereNull('finalizada_en')
            ->limit(1);

        $lastInspection = Inspection::query()
            ->from('inspecciones as i')
            ->select('i.resultado')
            ->join('lecturas as r', 'r.id', '=', 'i.lectura_id')
            ->whereColumn('r.ejemplar_id', 'ejemplares.id')
            ->whereNotExists(function (QueryBuilder $correction): void {
                $correction->select(DB::raw('1'))
                    ->from('inspecciones as c')
                    ->whereColumn('c.corrige_inspeccion_id', 'i.id');
            })
            ->orderByDesc('i.inspeccionada_en')
            ->orderByDesc('i.id')
            ->limit(1);

        return BookCopy::query()
            ->where('libro_id', $book->getKey())
            ->addSelect([
                'lectura_activa_id' => $activeReading,
                'ultimo_resultado_inspeccion' => $lastInspection,
            ])
            ->orderBy('id')
            ->get();
    }

    public function assertCopyAvailable(BookCopy $copy): void
    {
        if ($copy->hasActiveReading()) {
            abort(422, 'No se puede modificar un ejemplar con una lectura en sala activa.');
        }
    }
}
