<?php

declare(strict_types=1);

namespace App\Http\Controllers\Catalogo;

use App\Http\Controllers\Controller;
use App\Http\Requests\Catalogo\ActualizarAutorRequest;
use App\Http\Requests\Catalogo\GuardarAutorRequest;
use App\Http\Requests\Catalogo\ListarAutoresRequest;
use App\Models\Autor;
use App\Services\ServicioAutores;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AutorController extends Controller
{
    public function __construct(private readonly ServicioAutores $servicio) {}

    // Lectura: listar() -> Lista paginada de autores con búsqueda opcional (?search=...)
    public function listar(ListarAutoresRequest $request): View
    {
        $search = trim((string) $request->validated('search') ?? '');

        $autores = $this->servicio->listar($search);

        return view('autores.listar', compact('autores', 'search'));
    }

    // Formulario de creación
    public function crear(): View
    {
        return view('autores.crear');
    }

    // Creación: guardar($datos) -> Guardar nuevo autor
    public function guardar(GuardarAutorRequest $request): RedirectResponse
    {
        $this->servicio->crear($request->validated());

        return redirect()->route('autores.listar')->with('success', 'Autor creado exitosamente.');
    }

    // Lectura: obtenerPorId($id) -> Detalle del autor
    public function mostrar(Autor $autor): View
    {
        return view('autores.mostrar', compact('autor'));
    }

    // Formulario de edición: getById($id)
    public function editar(Autor $autor): View
    {
        return view('autores.editar', compact('autor'));
    }

    // Actualización: actualizar($id, $datos) -> Actualizar autor
    public function actualizar(ActualizarAutorRequest $request, Autor $autor): RedirectResponse
    {
        $this->servicio->actualizar($autor, $request->validated());

        return redirect()->route('autores.listar')->with('success', 'Autor actualizado correctamente.');
    }

    // Eliminación: eliminar($id) -> Eliminar autor (soft delete)
    public function eliminar(Autor $autor): RedirectResponse
    {
        $this->servicio->eliminar($autor);

        return redirect()->route('autores.listar')->with('success', 'Autor eliminado correctamente.');
    }
}
