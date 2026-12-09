<?php

declare(strict_types=1);

namespace App\Http\Controllers\Catalogo;

use App\Http\Controllers\Controller;
use App\Http\Requests\Catalogo\ListarLibrosRequest;
use App\Models\Autor;
use App\Models\CategoriaLibro;
use App\Models\ColeccionLibro;
use App\Models\Ejemplar;
use App\Models\Libro;
use App\Services\ServicioLibros;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

/**
 * CU-04/CU-05 · Catálogo y disponibilidad para el Lector (RN-08).
 *
 * Solo lectura: reutiliza `ServicioLibros` para la búsqueda y la disponibilidad
 * derivada. No expone acciones de administración ni datos internos del
 * ejemplar (código de barras, notas privadas).
 */
final class CatalogoController extends Controller
{
    public function listar(ListarLibrosRequest $request, ServicioLibros $servicioLibros): View
    {
        $data = $request->validated();
        $search = is_string($data['search'] ?? null) ? trim($data['search']) : '';
        $puedeVerDisponibilidad = $request->user()->tienePermiso('consultar_disponibilidad');

        $query = $servicioLibros
            ->consultaFiltrada(
                $search,
                $this->enteroONulo($data['autor_id'] ?? null),
                $this->enteroONulo($data['categoria_libro_id'] ?? null),
                $this->enteroONulo($data['coleccion_libro_id'] ?? null),
            )
            ->with([
                'autores',
                'categorias',
                'colecciones',
                'ejemplares' => fn ($ejemplares) => $ejemplares
                    ->select('id', 'libro_id', 'cota')
                    ->orderBy('id'),
            ])
            ->withCount('ejemplares');

        if ($puedeVerDisponibilidad) {
            $query->withCount([
                'ejemplares as ejemplares_disponibles_count' => fn (Builder $ejemplares): Builder => $ejemplares->disponibles(),
            ]);
        }

        return view('catalogo.listar', [
            'libros' => $query->orderBy('titulo')->paginate(12)->withQueryString(),
            'autores' => Autor::query()->orderBy('nombre')->get(),
            'categorias' => CategoriaLibro::query()->orderBy('nombre')->get(),
            'colecciones' => ColeccionLibro::query()->orderBy('nombre')->get(),
            'search' => $search,
            'autorId' => $this->enteroONulo($data['autor_id'] ?? null),
            'categoriaId' => $this->enteroONulo($data['categoria_libro_id'] ?? null),
            'coleccionId' => $this->enteroONulo($data['coleccion_libro_id'] ?? null),
            'puedeVerDisponibilidad' => $puedeVerDisponibilidad,
            'solicitar' => $request->boolean('solicitar'),
        ]);
    }

    public function mostrar(Libro $libro, ServicioLibros $servicioLibros): View
    {
        $libro->load(['autores', 'categorias', 'colecciones'])->loadCount('ejemplares');

        $puedeVerDisponibilidad = auth()->user()->tienePermiso('consultar_disponibilidad');
        $ejemplares = $puedeVerDisponibilidad ? $servicioLibros->ejemplaresConDisponibilidad($libro) : collect();
        $ejemplaresDisponibles = $puedeVerDisponibilidad
            ? $ejemplares->filter(fn (Ejemplar $ejemplar): bool => $ejemplar->estaDisponibleDesdeInstantanea())->count()
            : null;

        return view('catalogo.mostrar', [
            'libro' => $libro,
            'ejemplares' => $ejemplares,
            'ejemplaresDisponibles' => $ejemplaresDisponibles,
            'puedeVerDisponibilidad' => $puedeVerDisponibilidad,
            'puedeRestringir' => auth()->user()->tieneRol('director'),
            'puedeSolicitar' => auth()->user()->tienePermiso('leer_en_sala'),
        ]);
    }

    private function enteroONulo(mixed $value): ?int
    {
        return is_numeric($value) && (int) $value > 0 ? (int) $value : null;
    }
}
