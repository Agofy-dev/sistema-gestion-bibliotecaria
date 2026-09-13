<?php

namespace App\Http\Controllers\PhysicalInventory;

use App\Http\Controllers\Controller;
use App\Http\Requests\PhysicalInventory\StoreBookCaseRequest;
use App\Http\Requests\PhysicalInventory\UpdateBookCaseRequest;
use App\Models\BookCase;
use App\Models\Location;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\View\View;

class BookCaseController extends Controller implements HasMiddleware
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
                    abort(403, 'No tiene permisos para acceder al Módulo de Estantes.');
                }

                return $next($request);
            },
        ];
    }

    // Read: getAll() -> Lista paginada de estantes con búsqueda opcional (?search=...)
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $cases = $this->filteredQuery($search)
            ->with(['location'])
            ->orderBy('id', 'desc')
            ->paginate(15)
            ->withQueryString();

        return view('book-cases.index', compact('cases', 'search'));
    }

    // Formulario de creación
    public function create(): View
    {
        $locations = Location::orderBy('name')->get();

        return view('book-cases.create', compact('locations'));
    }

    // Create: create($datos) -> Guardar nuevo estante
    public function store(StoreBookCaseRequest $request): RedirectResponse
    {
        BookCase::create($request->validated());

        return redirect()->route('book-cases.index')->with('success', 'Estante creado exitosamente.');
    }

    // Read: getById($id) -> Detalle del estante (la ubicación se carga con withTrashed desde el modelo)
    public function show(BookCase $book_case): View
    {
        $book_case->loadMissing(['location']);

        return view('book-cases.show', ['case' => $book_case]);
    }

    // Formulario de edición: getById($id)
    public function edit(BookCase $book_case): View
    {
        $book_case->loadMissing(['location']);

        $locations = Location::orderBy('name')->get();

        // Si la ubicación actual fue dada de baja lógica, incluirla para no perder el valor seleccionado.
        if ($book_case->location !== null && $book_case->location->trashed() && ! $locations->contains('id', $book_case->location->id)) {
            $locations->prepend($book_case->location);
        }

        return view('book-cases.edit', ['case' => $book_case, 'locations' => $locations]);
    }

    // Update: update($id, $datos) -> Actualizar estante
    public function update(UpdateBookCaseRequest $request, BookCase $book_case): RedirectResponse
    {
        $book_case->update($request->validated());

        return redirect()->route('book-cases.index')->with('success', 'Estante actualizado correctamente.');
    }

    // Delete: delete($id) -> Eliminar estante (soft delete)
    public function destroy(BookCase $book_case): RedirectResponse
    {
        $book_case->delete();

        return redirect()->route('book-cases.index')->with('success', 'Estante eliminado correctamente.');
    }

    /**
     * Construye la consulta base con filtro de búsqueda opcional.
     *
     * Usa LOWER() + LIKE escapando comodines para un comportamiento
     * insensible a mayúsculas idéntico en PostgreSQL y SQLite
     * (LIKE es sensible a mayúsculas en PostgreSQL).
     *
     * @return \Illuminate\Database\Eloquent\Builder<BookCase>
     */
    protected function filteredQuery(string $search): \Illuminate\Database\Eloquent\Builder
    {
        $query = BookCase::query();

        if ($search === '') {
            return $query;
        }

        $pattern = '%'.mb_strtolower(addcslashes($search, '%_\\'), 'UTF-8').'%';

        return $query->where(function ($inner) use ($pattern) {
            $inner->whereRaw("LOWER(name) LIKE ? ESCAPE '\\'", [$pattern])
                ->orWhereRaw("LOWER(code) LIKE ? ESCAPE '\\'", [$pattern])
                ->orWhereRaw("LOWER(type) LIKE ? ESCAPE '\\'", [$pattern]);
        });
    }
}
