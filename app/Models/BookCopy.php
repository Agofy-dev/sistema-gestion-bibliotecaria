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

class BookCopy extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'ejemplares';

    public const STATUS_ACTIVO = 'ACTIVO';
    public const STATUS_PERDIDO = 'PERDIDO';
    public const STATUS_DE_BAJA = 'DE_BAJA';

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
     * @param Builder<BookCopy> $query
     * @return Builder<BookCopy>
     */
    public function scopeAvailable(Builder $query): Builder
    {
        $query->where('estado_operativo', self::STATUS_ACTIVO)
            ->whereDoesntHave('readings', function (Builder $readings): void {
                $readings->whereNull('finalizada_en');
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
            [Inspection::RESULT_CON_DANOS]
        );
    }

    /**
     * Condición física derivada de la última inspección válida.
     */
    public function getPhysicalConditionAttribute(): ?string
    {
        if (array_key_exists('condicion_fisica', $this->attributes)) {
            return $this->attributes['condicion_fisica'];
        }

        if (! $this->exists) {
            return null;
        }

        $status = $this->viewStatus();

        if ($status !== null) {
            return $status->condicion_fisica;
        }

        if (! $this->conditionResolved) {
            $this->condition = $this->latestValidInspectionResult();
            $this->conditionResolved = true;
        }

        return $this->condition;
    }

    /**
     * Indica si el ejemplar tiene una lectura activa (RN-02).
     */
    public function hasActiveReading(): bool
    {
        if (! $this->exists) {
            return false;
        }

        $status = $this->viewStatus();

        if ($status !== null) {
            return (bool) $status->tiene_lectura_activa;
        }

        if ($this->activeReadingResolved === null) {
            $this->activeReadingResolved = $this->readings()
                ->whereNull('finalizada_en')
                ->exists();
        }

        return $this->activeReadingResolved;
    }

    public function isAvailable(): bool
    {
        $status = $this->viewStatus();

        if ($status !== null) {
            return (bool) $status->esta_disponible;
        }

        $condition = $this->physical_condition;

        return $this->estado_operativo === self::STATUS_ACTIVO
            && ! $this->hasActiveReading()
            && ($condition === null || $condition === Inspection::RESULT_BUENAS_CONDICIONES);
    }

    public function getIsAvailableAttribute(): bool
    {
        return $this->isAvailable();
    }

    /**
     * Disponibilidad a partir de los atributos ya cargados por una consulta
     * con `lectura_activa_id` y `ultimo_resultado_inspeccion` (catálogo/reportes).
     */
    public function isAvailableFromSnapshot(): bool
    {
        return $this->estado_operativo === self::STATUS_ACTIVO
            && $this->getAttribute('lectura_activa_id') === null
            && in_array($this->getAttribute('ultimo_resultado_inspeccion'), [null, Inspection::RESULT_BUENAS_CONDICIONES], true);
    }

    /**
     * Fila de `v_estado_ejemplar` cuando el motor es PostgreSQL.
     *
     * Las pantallas de ejemplar leen la disponibilidad y la condición desde la
     * vista; en SQLite (tests) se usan las consultas equivalentes.
     */
    private function viewStatus(): ?object
    {
        if ($this->viewStatusResolved) {
            return $this->viewStatusRow;
        }

        $this->viewStatusResolved = true;

        if (DB::getDriverName() !== 'pgsql' || ! $this->exists) {
            return null;
        }

        $this->viewStatusRow = DB::table('v_estado_ejemplar')
            ->where('ejemplar_id', $this->getKey())
            ->first();

        return $this->viewStatusRow;
    }

    private ?string $condition = null;

    private bool $conditionResolved = false;

    private ?bool $activeReadingResolved = null;

    private bool $viewStatusResolved = false;

    private ?object $viewStatusRow = null;

    private function latestValidInspectionResult(): ?string
    {
        return Inspection::query()
            ->valid()
            ->whereHas('reading', function (Builder $reading): void {
                $reading->where('ejemplar_id', $this->getKey());
            })
            ->orderByDesc('inspeccionada_en')
            ->orderByDesc('id')
            ->value('resultado');
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class, 'libro_id')->withTrashed();
    }

    public function donation(): BelongsTo
    {
        return $this->belongsTo(Donation::class, 'donacion_id');
    }

    public function readings(): HasMany
    {
        return $this->hasMany(Reading::class, 'ejemplar_id');
    }
}
