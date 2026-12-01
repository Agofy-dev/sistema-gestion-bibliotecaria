<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Ejemplar;
use App\Models\Inspection;
use App\Models\Libro;
use App\Models\Reading;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class ServicioLibros
{
    public function consultaFiltrada(
        string $search,
        ?int $autorId = null,
        ?int $categoriaId = null,
        ?int $coleccionId = null
    ): Builder {
        $query = Libro::query();

        if ($search !== '') {
            $pattern = '%'.mb_strtolower(addcslashes($search, '%_\\'), 'UTF-8').'%';

            $query->where(function (Builder $inner) use ($pattern): void {
                $inner->whereRaw("LOWER(titulo) LIKE ? ESCAPE '\\'", [$pattern])
                    ->orWhereRaw("LOWER(isbn) LIKE ? ESCAPE '\\'", [$pattern]);
            });
        }

        if ($autorId !== null) {
            $query->whereHas('autores', fn (Builder $autores) => $autores->whereKey($autorId));
        }

        if ($categoriaId !== null) {
            $query->whereHas('categorias', fn (Builder $categorias) => $categorias->whereKey($categoriaId));
        }

        if ($coleccionId !== null) {
            $query->whereHas('colecciones', fn (Builder $colecciones) => $colecciones->whereKey($coleccionId));
        }

        return $query;
    }

    public function consultaEjemplares(string $search, ?string $estadoOperativo = null, ?bool $restringido = null): Builder
    {
        $query = Ejemplar::query();

        if ($search !== '') {
            $pattern = '%'.mb_strtolower(addcslashes($search, '%_\\'), 'UTF-8').'%';

            $query->where(function (Builder $inner) use ($pattern): void {
                $inner->whereRaw("LOWER(codigo_barras) LIKE ? ESCAPE '\\'", [$pattern])
                    ->orWhereHas('libro', function (Builder $libroQuery) use ($pattern): void {
                        $libroQuery->whereRaw("LOWER(titulo) LIKE ? ESCAPE '\\'", [$pattern]);
                    });
            });
        }

        if ($estadoOperativo !== null && $estadoOperativo !== '') {
            $query->where('estado_operativo', $estadoOperativo);
        }

        if ($restringido !== null) {
            $query->where('es_restringido', $restringido);
        }

        return $query;
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    public function crearLibro(array $validated): Libro
    {
        return DB::transaction(function () use ($validated): mixed {
            $libro = Libro::create(Arr::except($validated, ['autores', 'categorias', 'colecciones']));
            $libro->autores()->sync($validated['autores'] ?? []);
            $libro->categorias()->sync($validated['categorias'] ?? []);
            $libro->colecciones()->sync($validated['colecciones'] ?? []);

            return $libro;
        });
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    public function actualizarLibro(Libro $libro, array $validated): Libro
    {
        return DB::transaction(function () use ($libro, $validated): mixed {
            $libro->update(Arr::except($validated, ['autores', 'categorias', 'colecciones']));
            $libro->autores()->sync($validated['autores'] ?? []);
            $libro->categorias()->sync($validated['categorias'] ?? []);
            $libro->colecciones()->sync($validated['colecciones'] ?? []);

            return $libro->refresh();
        });
    }

    /**
     * Ejemplares de una obra con disponibilidad resuelta en la misma consulta.
     *
     * Evita el N+1 del catálogo del Lector: la lectura activa y el resultado de
     * la última inspección válida viajan como subconsultas correlacionadas.
     *
     * @return Collection<int, Ejemplar>
     */
    public function ejemplaresConDisponibilidad(Libro $libro): Collection
    {
        $activeReading = Reading::query()
            ->select('id')
            ->whereColumn('lecturas.ejemplar_id', 'ejemplares.id')
            ->whereNull('finalizada_en')
            ->limit(1);

        $lastInspection = Inspection::query()
            ->from('inspecciones as i')
            ->select('i.resultado')
            ->join('lecturas as r', 'r.id', '=', 'i.lectura_id')
            ->whereColumn('r.ejemplar_id', 'ejemplares.id')
            ->whereNotExists(function (QueryBuilder $correction): void {
                $correction->select(DB::raw('1'))
                    ->from('inspecciones as c')
                    ->whereColumn('c.corrige_inspeccion_id', 'i.id');
            })
            ->orderByDesc('i.inspeccionada_en')
            ->orderByDesc('i.id')
            ->limit(1);

        return Ejemplar::query()
            ->where('libro_id', $libro->getKey())
            ->addSelect([
                'lectura_activa_id' => $activeReading,
                'ultimo_resultado_inspeccion' => $lastInspection,
            ])
            ->orderBy('id')
            ->get();
    }

    public function asegurarEjemplarDisponible(Ejemplar $ejemplar): void
    {
        if ($ejemplar->tieneLecturaActiva()) {
            abort(422, 'No se puede modificar un ejemplar con una lectura en sala activa.');
        }
    }
}
