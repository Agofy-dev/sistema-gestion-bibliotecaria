<?php

namespace App\Http\Controllers;

use App\Models\Author;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\View\View;

class AuthorController extends Controller implements HasMiddleware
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

                if (!$user || $user->hasRole('lector')) {
                    abort(403, 'No tiene permisos para acceder al Módulo de Autores.');
                }

                return $next($request);
            }
        ];
    }

    // Read: getAll() -> Lista de autores
    public function index(): View
    {
        $authors = Author::all();

        return view('authors.index', compact('authors'));
    }

    // Formulario de creación
    public function create(): View
    {
        return view('authors.create');
    }

    // Create: create($datos) -> Guardar nuevo autor
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:255',
            'status' => 'sometimes|boolean',
        ]);

        Author::create($validated);

        return redirect()->route('authors.index')->with('success', 'Autor creado exitosamente.');
    }

    // Formulario de edición: getById($id)
    public function edit(Author $author): View
    {
        return view('authors.edit', compact('author'));
    }

    // Update: update($id, $datos) -> Actualizar autor
    public function update(Request $request, Author $author): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:255',
            'status' => 'sometimes|boolean',
        ]);

        $author->update($validated);

        return redirect()->route('authors.index')->with('success', 'Autor actualizado correctamente.');
    }

    // Delete: delete($id) -> Eliminar autor (soft delete)
    public function destroy(Author $author): RedirectResponse
    {
        $author->delete();

        return redirect()->route('authors.index')->with('success', 'Autor eliminado correctamente.');
    }
}