<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookCollectionRequest;
use App\Http\Requests\UpdateBookCollectionRequest;
use App\Models\BookCollection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\View\View;

class BookCollectionController extends Controller implements HasMiddleware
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
                    abort(403, 'No tiene permisos para acceder al Módulo de Colecciones.');
                }

                return $next($request);
            },
        ];
    }

    // Read: getAll() -> Lista de colecciones bibliográficas
    public function index(): View
    {
        $collections = BookCollection::all();

        return view('book-collections.index', compact('collections'));
    }

    // Formulario de creación
    public function create(): View
    {
        return view('book-collections.create');
    }

    // Create: create($datos) -> Guardar nueva colección
    public function store(StoreBookCollectionRequest $request): RedirectResponse
    {
        BookCollection::create($request->validated());

        return redirect()->route('book-collections.index')->with('success', 'Colección creada exitosamente.');
    }

    // Formulario de edición: getById($id)
    public function edit(BookCollection $book_collection): View
    {
        return view('book-collections.edit', ['collection' => $book_collection]);
    }

    // Update: update($id, $datos) -> Actualizar colección
    public function update(UpdateBookCollectionRequest $request, BookCollection $book_collection): RedirectResponse
    {
        $book_collection->update($request->validated());

        return redirect()->route('book-collections.index')->with('success', 'Colección actualizada correctamente.');
    }

    // Delete: delete($id) -> Eliminar colección (soft delete)
    public function destroy(BookCollection $book_collection): RedirectResponse
    {
        $book_collection->delete();

        return redirect()->route('book-collections.index')->with('success', 'Colección eliminada correctamente.');
    }
}
