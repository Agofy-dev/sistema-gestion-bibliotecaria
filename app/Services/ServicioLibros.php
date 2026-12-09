<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\ExcepcionReglaNegocio;
use App\Models\Ejemplar;
use App\Models\Inspeccion;
use App\Models\Libro;
use App\Models\Lectura;
use App\Models\Usuario;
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
                $inner->whereRaw("LOWER(cota) LIKE ? ESCAPE '\\'", [$pattern])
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

        return $query->addSelect([
            'lectura_activa_id' => $this->subconsultaLecturaActiva(),
            'ultimo_resultado_inspeccion' => $this->subconsultaUltimaInspeccion(),
        ]);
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
        return Ejemplar::query()
            ->where('libro_id', $libro->getKey())
            ->addSelect([
                'lectura_activa_id' => $this->subconsultaLecturaActiva(),
                'ultimo_resultado_inspeccion' => $this->subconsultaUltimaInspeccion(),
            ])
            ->orderBy('id')
            ->get();
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    public function crearEjemplar(array $validated, Usuario $actor): Ejemplar
    {
        return Ejemplar::create($this->datosPersistibles($validated, $actor));
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    public function actualizarEjemplar(Ejemplar $ejemplar, array $validated, Usuario $actor): Ejemplar
    {
        $this->asegurarEjemplarDisponible($ejemplar);

        $ejemplar->update($this->datosPersistibles($validated, $actor, $ejemplar));

        return $ejemplar->refresh();
    }

    public function eliminarEjemplar(Ejemplar $ejemplar): void
    {
        $this->asegurarEjemplarDisponible($ejemplar);

        $ejemplar->delete();
    }

    /**
     * Marca o desmarca un ejemplar como restringido (solo Director).
     *
     * El cambio queda auditado automáticamente por `LogsActivity` en el modelo.
     */
    public function actualizarRestriccion(Ejemplar $ejemplar, bool $restringido, Usuario $actor): Ejemplar
    {
        if (! $actor->tieneRol('director')) {
            abort(403, 'Solo el Director puede marcar o desmarcar un ejemplar como restringido.');
        }

        $ejemplar->update(['es_restringido' => $restringido]);

        return $ejemplar->refresh();
    }

    public function asegurarEjemplarDisponible(Ejemplar $ejemplar): void
    {
        if ($ejemplar->tieneLecturaActiva()) {
            abort(422, 'No se puede modificar un ejemplar con una lectura en sala activa.');
        }
    }

    /**
     * Normaliza los datos del ejemplar y aplica la regla de restricción.
     *
     * Ningún usuario distinto del Director puede activar ni conservar la marca
     * `es_restringido`; el intento se rechaza como regla de negocio.
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function datosPersistibles(array $validated, Usuario $actor, ?Ejemplar $ejemplar = null): array
    {
        $datos = Arr::except($validated, ['es_restringido']);
        $esDirector = $actor->tieneRol('director');

        if ($esDirector) {
            $datos['es_restringido'] = (bool) ($validated['es_restringido'] ?? $ejemplar?->es_restringido ?? false);

            return $datos;
        }

        $solicitaRestriccion = (bool) ($validated['es_restringido'] ?? false);
        $yaRestringido = (bool) ($ejemplar?->es_restringido ?? false);

        if ($solicitaRestriccion || $yaRestringido) {
            throw new ExcepcionReglaNegocio(
                'es_restringido',
                'Solo el Director puede marcar o mantener un ejemplar como restringido.'
            );
        }

        $datos['es_restringido'] = false;

        return $datos;
    }

    private function subconsultaLecturaActiva(): Builder
    {
        return Lectura::query()
            ->select('id')
            ->whereColumn('lecturas.ejemplar_id', 'ejemplares.id')
            ->whereNull('finalizada_en')
            ->limit(1);
    }

    private function subconsultaUltimaInspeccion(): Builder
    {
        return Inspeccion::query()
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
    }
}
