<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Autor;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;

class ServicioAutores
{
    /**
     * Lista paginada de autores con búsqueda opcional por nombre, apellido
     * o nacionalidad.
     */
    public function listar(string $search = '', int $porPagina = 15): LengthAwarePaginator
    {
        return $this->consultaFiltrada($search)
            ->orderBy('id', 'desc')
            ->paginate($porPagina)
            ->withQueryString();
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    public function crear(array $datos): Autor
    {
        $autor = Autor::create($datos);

        Cache::forget('catalogo.autores');

        return $autor;
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    public function actualizar(Autor $autor, array $datos): Autor
    {
        $autor->update($datos);

        Cache::forget('catalogo.autores');

        return $autor;
    }

    public function eliminar(Autor $autor): void
    {
        $autor->delete();

        Cache::forget('catalogo.autores');
    }

    /**
     * Consulta base con búsqueda insensible a mayúsculas idéntica en
     * PostgreSQL y SQLite (LIKE es sensible a mayúsculas en PostgreSQL).
     *
     * @return Builder<Autor>
     */
    protected function consultaFiltrada(string $search): Builder
    {
        $query = Autor::query();

        if ($search === '') {
            return $query;
        }

        $pattern = '%'.mb_strtolower(addcslashes($search, '%_\\'), 'UTF-8').'%';

        return $query->where(function (Builder $inner) use ($pattern): void {
            $inner->whereRaw("LOWER(nombre) LIKE ? ESCAPE '\\'", [$pattern])
                ->orWhereRaw("LOWER(apellido) LIKE ? ESCAPE '\\'", [$pattern])
                ->orWhereRaw("LOWER(nacionalidad) LIKE ? ESCAPE '\\'", [$pattern]);
        });
    }
}
