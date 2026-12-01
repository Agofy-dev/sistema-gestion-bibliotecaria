<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class Ejemplar extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'ejemplares';

    public const ESTADO_ACTIVO = 'ACTIVO';

    public const ESTADO_PERDIDO = 'PERDIDO';

    public const ESTADO_DE_BAJA = 'DE_BAJA';

    protected $fillable = [
        'libro_id',
        'donacion_id',
        'es_restringido',
        'estado_operativo',
        'codigo_barras',
    ];

    protected function casts(): array
    {
        return [
            'es_restringido' => 'boolean',
        ];
    }

    /**
     * Disponibilidad derivada (RN-02, RN-04).
     *
     * PostgreSQL consulta `v_estado_ejemplar`; SQLite (tests) reproduce la
     * misma semántica con subconsultas: estado ACTIVO, sin lectura activa y
     * sin una inspección válida CON_DAÑOS como última.
     *
     * @param  Builder<Ejemplar>  $query
     * @return Builder<Ejemplar>
     */
    public function scopeDisponibles(Builder $query): Builder
    {
        $query->where('estado_operativo', self::ESTADO_ACTIVO)
            ->whereDoesntHave('lecturas', function (Builder $lecturas): void {
                $lecturas->whereNull('finalizada_en');
            });

        if (DB::getDriverName() === 'pgsql') {
            $query->whereIn('ejemplares.id', function ($view): void {
                $view->from('v_estado_ejemplar')
                    ->select('ejemplar_id')
                    ->where('esta_disponible', true);
            });

            return $query;
        }

        return $query->whereRaw(
            'NOT EXISTS (
                SELECT 1
                FROM inspecciones i
                INNER JOIN lecturas r ON r.id = i.lectura_id
                WHERE r.ejemplar_id = ejemplares.id
                  AND i.resultado = ?
                  AND NOT EXISTS (
                      SELECT 1 FROM inspecciones c
                      WHERE c.corrige_inspeccion_id = i.id
                  )
                  AND NOT EXISTS (
                      SELECT 1
                      FROM inspecciones later
                      INNER JOIN lecturas lr ON lr.id = later.lectura_id
                      WHERE lr.ejemplar_id = ejemplares.id
                        AND NOT EXISTS (
                            SELECT 1 FROM inspecciones lc
                            WHERE lc.corrige_inspeccion_id = later.id
                        )
                        AND (later.inspeccionada_en > i.inspeccionada_en
                             OR (later.inspeccionada_en = i.inspeccionada_en AND later.id > i.id))
                  )
            )',
            [Inspeccion::RESULTADO_CON_DANOS]
        );
    }

    /**
     * Condición física derivada de la última inspección válida.
     */
    public function getCondicionFisicaAttribute(): ?string
    {
        return $this->condicionFisica();
    }

    /**
     * Indica si el ejemplar tiene una lectura activa (RN-02).
     */
    public function tieneLecturaActiva(): bool
    {
        if (! $this->exists) {
            return false;
        }

        $estado = $this->estadoVista();

        if ($estado !== null) {
            return (bool) $estado->tiene_lectura_activa;
        }

        if ($this->lecturaActivaResuelta === null) {
            $this->lecturaActivaResuelta = $this->lecturas()
                ->whereNull('finalizada_en')
                ->exists();
        }

        return $this->lecturaActivaResuelta;
    }

    public function estaDisponible(): bool
    {
        $estado = $this->estadoVista();

        if ($estado !== null) {
            return (bool) $estado->esta_disponible;
        }

        $condicion = $this->condicionFisica();

        return $this->estado_operativo === self::ESTADO_ACTIVO
            && ! $this->tieneLecturaActiva()
            && ($condicion === null || $condicion === Inspeccion::RESULTADO_BUENAS_CONDICIONES);
    }

    public function getEstaDisponibleAttribute(): bool
    {
        return $this->estaDisponible();
    }

    /**
     * Disponibilidad a partir de los atributos ya cargados por una consulta
     * con `lectura_activa_id` y `ultimo_resultado_inspeccion` (catálogo/reportes).
     */
    public function estaDisponibleDesdeInstantanea(): bool
    {
        return $this->estado_operativo === self::ESTADO_ACTIVO
            && $this->getAttribute('lectura_activa_id') === null
            && in_array($this->getAttribute('ultimo_resultado_inspeccion'), [null, Inspeccion::RESULTADO_BUENAS_CONDICIONES], true);
    }

    /**
     * Fila de `v_estado_ejemplar` cuando el motor es PostgreSQL.
     *
     * Las pantallas de ejemplar leen la disponibilidad y la condición desde la
     * vista; en SQLite (tests) se usan las consultas equivalentes.
     */
    private function estadoVista(): ?object
    {
        if ($this->estadoVistaResuelto) {
            return $this->filaEstadoVista;
        }

        $this->estadoVistaResuelto = true;

        if (DB::getDriverName() !== 'pgsql' || ! $this->exists) {
            return null;
        }

        $this->filaEstadoVista = DB::table('v_estado_ejemplar')
            ->where('ejemplar_id', $this->getKey())
            ->first();

        return $this->filaEstadoVista;
    }

    private ?string $condicion = null;

    private bool $condicionResuelta = false;

    private ?bool $lecturaActivaResuelta = null;

    private bool $estadoVistaResuelto = false;

    private ?object $filaEstadoVista = null;

    private function condicionFisica(): ?string
    {
        if (array_key_exists('condicion_fisica', $this->attributes)) {
            return $this->attributes['condicion_fisica'];
        }

        if (! $this->exists) {
            return null;
        }

        $estado = $this->estadoVista();

        if ($estado !== null) {
            return $estado->condicion_fisica;
        }

        if (! $this->condicionResuelta) {
            $this->condicion = $this->ultimoResultadoInspeccionValida();
            $this->condicionResuelta = true;
        }

        return $this->condicion;
    }

    private function ultimoResultadoInspeccionValida(): ?string
    {
        return Inspeccion::query()
            ->validas()
            ->whereHas('lectura', function (Builder $lectura): void {
                $lectura->where('ejemplar_id', $this->getKey());
            })
            ->orderByDesc('inspeccionada_en')
            ->orderByDesc('id')
            ->value('resultado');
    }

    public function libro(): BelongsTo
    {
        return $this->belongsTo(Libro::class, 'libro_id')->withTrashed();
    }

    public function donacion(): BelongsTo
    {
        return $this->belongsTo(Donacion::class, 'donacion_id');
    }

    public function lecturas(): HasMany
    {
        return $this->hasMany(Lectura::class, 'ejemplar_id');
    }

    public function incidencias(): HasMany
    {
        return $this->hasMany(Incidencia::class, 'ejemplar_id');
    }
}
