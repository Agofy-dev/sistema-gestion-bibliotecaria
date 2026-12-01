<?php

declare(strict_types=1);

namespace App\Http\Controllers\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Requests\Catalog\IndexBookRequest;
use App\Models\Author;
use App\Models\Book;
use App\Models\BookCategory;
use App\Models\BookCollection;
use App\Models\BookCopy;
use App\Services\BookService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

/**
 * CU-04/CU-05 · Catálogo y disponibilidad para el Lector (RN-08).
 *
 * Solo lectura: reutiliza `BookService` para la búsqueda y la disponibilidad
 * derivada. No expone acciones de administración ni datos internos del
 * ejemplar (código de barras, notas privadas).
 */
final class CatalogController extends Controller
{
    public function index(IndexBookRequest $request, BookService $bookService): View
    {
        $data = $request->validated();
        $search = is_string($data['search'] ?? null) ? trim($data['search']) : '';
        $canSeeAvailability = $request->user()->tienePermiso('consultar_disponibilidad');

        $query = $bookService
            ->filteredQuery(
                $search,
                $this->intOrNull($data['autor_id'] ?? null),
                $this->intOrNull($data['categoria_libro_id'] ?? null),
                $this->intOrNull($data['coleccion_libro_id'] ?? null),
            )
            ->with(['authors', 'categories', 'collections'])
            ->withCount('copies');

        if ($canSeeAvailability) {
            $query->withCount([
                'copies as available_copies_count' => fn (Builder $copies): Builder => $copies->available(),
            ]);
        }

        return view('catalog.index', [
            'books' => $query->orderBy('titulo')->paginate(12)->withQueryString(),
            'authors' => Author::query()->orderBy('nombre')->get(),
            'categories' => BookCategory::query()->orderBy('nombre')->get(),
            'collections' => BookCollection::query()->orderBy('nombre')->get(),
            'search' => $search,
            'authorId' => $this->intOrNull($data['autor_id'] ?? null),
            'categoryId' => $this->intOrNull($data['categoria_libro_id'] ?? null),
            'collectionId' => $this->intOrNull($data['coleccion_libro_id'] ?? null),
            'canSeeAvailability' => $canSeeAvailability,
        ]);
    }

    public function show(Book $book, BookService $bookService): View
    {
        $book->load(['authors', 'categories', 'collections'])->loadCount('copies');

        $canSeeAvailability = auth()->user()->tienePermiso('consultar_disponibilidad');
        $copies = $canSeeAvailability ? $bookService->copiesWithAvailability($book) : collect();
        $availableCount = $canSeeAvailability
            ? $copies->filter(fn (BookCopy $copy): bool => $copy->isAvailableFromSnapshot())->count()
            : null;

        return view('catalog.show', [
            'book' => $book,
            'copies' => $copies,
            'availableCount' => $availableCount,
            'canSeeAvailability' => $canSeeAvailability,
        ]);
    }

    private function intOrNull(mixed $value): ?int
    {
        return is_numeric($value) && (int) $value > 0 ? (int) $value : null;
    }
}
