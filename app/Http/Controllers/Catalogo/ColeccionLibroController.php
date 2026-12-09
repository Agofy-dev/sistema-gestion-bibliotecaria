<?php

declare(strict_types=1);

namespace App\Http\Controllers\Catalogo;

use App\Http\Controllers\Controller;
use App\Http\Requests\Catalogo\ActualizarColeccionLibroRequest;
use App\Http\Requests\Catalogo\GuardarColeccionLibroRequest;
use App\Http\Requests\Catalogo\ListarColeccionesLibroRequest;
use App\Models\ColeccionLibro;
use App\Services\ServicioColecciones;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ColeccionLibroController extends Controller
{
    public function __construct(private readonly ServicioColecciones $servicio) {}

    // Lectura: listar() -> Lista paginada de colecciones con búsqueda opcional (?search=...)
    public function listar(ListarColeccionesLibroRequest $request): View
    {
        $search = trim((string) $request->validated('search') ?? '');

        $colecciones = $this->servicio->listar($search);

        return view('colecciones-libro.listar', compact('colecciones', 'search'));
    }

    // Formulario de creación
    public function crear(): View
    {
        return view('colecciones-libro.crear');
    }

    // Creación: guardar($datos) -> Guardar nueva colección
    public function guardar(GuardarColeccionLibroRequest $request): RedirectResponse
    {
        $this->servicio->crear($request->validated());

        return redirect()->route('colecciones-libro.listar')->with('success', 'Colección creada exitosamente.');
    }

    // Lectura: obtenerPorId($id) -> Detalle de la colección con sus libros asociados
    public function mostrar(ColeccionLibro $coleccion): View
    {
        $coleccion->loadCount('libros');

        $libros = $coleccion->libros()->orderBy('id', 'desc')->paginate(10);

        return view('colecciones-libro.mostrar', compact('coleccion', 'libros'));
    }

    // Formulario de edición: getById($id)
    public function editar(ColeccionLibro $coleccion): View
    {
        return view('colecciones-libro.editar', compact('coleccion'));
    }

    // Actualización: actualizar($id, $datos) -> Actualizar colección
    public function actualizar(ActualizarColeccionLibroRequest $request, ColeccionLibro $coleccion): RedirectResponse
    {
        $this->servicio->actualizar($coleccion, $request->validated());

        return redirect()->route('colecciones-libro.listar')->with('success', 'Colección actualizada correctamente.');
    }

    // Eliminación: eliminar($id) -> Eliminar colección (soft delete)
    public function eliminar(ColeccionLibro $coleccion): RedirectResponse
    {
        $this->servicio->eliminar($coleccion);

        return redirect()->route('colecciones-libro.listar')->with('success', 'Colección eliminada correctamente.');
    }
}
