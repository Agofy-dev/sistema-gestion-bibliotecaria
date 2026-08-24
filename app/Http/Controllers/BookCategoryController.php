<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookCategoryRequest;
use App\Http\Requests\UpdateBookCategoryRequest;
use App\Models\BookCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\View\View;

class BookCategoryController extends Controller implements HasMiddleware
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
                    abort(403, 'No tiene permisos para acceder al Módulo de Categorías.');
                }

                return $next($request);
            },
        ];
    }

    // Read: getAll() -> Lista de categorías bibliográficas
    public function index(): View
    {
        $categories = BookCategory::all();

        return view('book-categories.index', compact('categories'));
    }

    // Formulario de creación
    public function create(): View
    {
        return view('book-categories.create');
    }

    // Create: create($datos) -> Guardar nueva categoría
    public function store(StoreBookCategoryRequest $request): RedirectResponse
    {
        BookCategory::create($request->validated());

        return redirect()->route('book-categories.index')->with('success', 'Categoría creada exitosamente.');
    }

    // Formulario de edición: getById($id)
    public function edit(BookCategory $book_category): View
    {
        return view('book-categories.edit', ['category' => $book_category]);
    }

    // Update: update($id, $datos) -> Actualizar categoría
    public function update(UpdateBookCategoryRequest $request, BookCategory $book_category): RedirectResponse
    {
        $book_category->update($request->validated());

        return redirect()->route('book-categories.index')->with('success', 'Categoría actualizada correctamente.');
    }

    // Delete: delete($id) -> Eliminar categoría (soft delete)
    public function destroy(BookCategory $book_category): RedirectResponse
    {
        $book_category->delete();

        return redirect()->route('book-categories.index')->with('success', 'Categoría eliminada correctamente.');
    }
}
