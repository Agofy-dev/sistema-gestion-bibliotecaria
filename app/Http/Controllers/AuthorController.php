<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAuthorRequest;
use App\Http\Requests\UpdateAuthorRequest;
use App\Models\Author;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AuthorController extends Controller
{
    private function authorize(string $module, string $action): void
    {
        if (! auth()->user()->hasPermission($module, $action)) {
            abort(403, 'No tiene permisos para realizar esta acción.');
        }
    }

    // Read: getAll() -> Lista de autores
    public function index(): View
    {
        $this->authorize('authors', 'read');
        $authors = Author::all();

        return view('authors.index', compact('authors'));
    }

    // Formulario de creación
    public function create(): View
    {
        $this->authorize('authors', 'create');

        return view('authors.create');
    }

    // Create: create($datos) -> Guardar nuevo autor
    public function store(StoreAuthorRequest $request): RedirectResponse
    {
        $this->authorize('authors', 'create');
        $validated = $request->validated();

        Author::create($validated);

        return redirect()->route('authors.index')->with('success', 'Autor creado exitosamente.');
    }

    // Formulario de edición: getById($id)
    public function edit(Author $author): View
    {
        $this->authorize('authors', 'update');

        return view('authors.edit', compact('author'));
    }

    // Update: update($id, $datos) -> Actualizar autor
    public function update(UpdateAuthorRequest $request, Author $author): RedirectResponse
    {
        $this->authorize('authors', 'update');
        $validated = $request->validated();

        $author->update($validated);

        return redirect()->route('authors.index')->with('success', 'Autor actualizado correctamente.');
    }

    // Delete: delete($id) -> Eliminar autor (soft delete)
    public function destroy(Author $author): RedirectResponse
    {
        $this->authorize('authors', 'delete');
        $author->delete();

        return redirect()->route('authors.index')->with('success', 'Autor eliminado correctamente.');
    }
}
