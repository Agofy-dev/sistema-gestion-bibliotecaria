<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ColeccionLibro;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;

class ServicioColecciones
{
    /**
     * Lista paginada de colecciones con la cantidad de libros asociados.
     */
    public function listar(string $search = '', int $porPagina = 15): LengthAwarePaginator
    {
        return $this->consultaFiltrada($search)
            ->withCount('libros')
            ->orderBy('id', 'desc')
            ->paginate($porPagina)
            ->withQueryString();
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    public function crear(array $datos): ColeccionLibro
    {
        $coleccion = ColeccionLibro::create($datos);

        Cache::forget('catalogo.colecciones');

        return $coleccion;
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    public function actualizar(ColeccionLibro $coleccion, array $datos): ColeccionLibro
    {
        $coleccion->update($datos);

        Cache::forget('catalogo.colecciones');

        return $coleccion;
    }

    public function eliminar(ColeccionLibro $coleccion): void
    {
        $coleccion->delete();

        Cache::forget('catalogo.colecciones');
    }

    /**
     * Consulta base con búsqueda insensible a mayúsculas idéntica en
     * PostgreSQL y SQLite (LIKE es sensible a mayúsculas en PostgreSQL).
     *
     * @return Builder<ColeccionLibro>
     */
    protected function consultaFiltrada(string $search): Builder
    {
        $query = ColeccionLibro::query();

        if ($search === '') {
            return $query;
        }

        $pattern = '%'.mb_strtolower(addcslashes($search, '%_\\'), 'UTF-8').'%';

        return $query->where(function (Builder $inner) use ($pattern): void {
            $inner->whereRaw("LOWER(nombre) LIKE ? ESCAPE '\\'", [$pattern])
                ->orWhereRaw("LOWER(tipo) LIKE ? ESCAPE '\\'", [$pattern])
                ->orWhereRaw("LOWER(editorial) LIKE ? ESCAPE '\\'", [$pattern]);
        });
    }
}
