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

    public const STATUS_ACTIVO = 'ACTIVO';
    public const STATUS_PERDIDO = 'PERDIDO';
    public const STATUS_DE_BAJA = 'DE_BAJA';

    protected $fillable = [
        'book_id',
        'donation_id',
        'is_restricted',
        'operational_status',
        'barcode',
    ];

    protected function casts(): array
    {
        return [
            'is_restricted' => 'boolean',
        ];
    }

    /**
     * Disponibilidad derivada (RN-02, RN-04).
     *
     * PostgreSQL consulta `v_book_copy_status`; SQLite (tests) reproduce la
     * misma semántica con subconsultas: estado ACTIVO, sin lectura activa y
     * sin una inspección válida CON_DAÑOS como última.
     *
     * @param Builder<BookCopy> $query
     * @return Builder<BookCopy>
     */
    public function scopeAvailable(Builder $query): Builder
    {
        $query->where('operational_status', self::STATUS_ACTIVO)
            ->whereDoesntHave('readings', function (Builder $readings): void {
                $readings->whereNull('finalized_at');
            });

        if (DB::getDriverName() === 'pgsql') {
            $query->whereIn('book_copies.id', function ($view): void {
                $view->from('v_book_copy_status')
                    ->select('book_copy_id')
                    ->where('is_available', true);
            });

            return $query;
        }

        return $query->whereRaw(
            'NOT EXISTS (
                SELECT 1
                FROM inspections i
                INNER JOIN readings r ON r.id = i.reading_id
                WHERE r.book_copy_id = book_copies.id
                  AND i.result = ?
                  AND NOT EXISTS (
                      SELECT 1 FROM inspections c
                      WHERE c.corrects_inspection_id = i.id
                  )
                  AND NOT EXISTS (
                      SELECT 1
                      FROM inspections later
                      INNER JOIN readings lr ON lr.id = later.reading_id
                      WHERE lr.book_copy_id = book_copies.id
                        AND NOT EXISTS (
                            SELECT 1 FROM inspections lc
                            WHERE lc.corrects_inspection_id = later.id
                        )
                        AND (later.inspected_at > i.inspected_at
                             OR (later.inspected_at = i.inspected_at AND later.id > i.id))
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
        if (array_key_exists('physical_condition', $this->attributes)) {
            return $this->attributes['physical_condition'];
        }

        if (! $this->exists) {
            return null;
        }

        $status = $this->viewStatus();

        if ($status !== null) {
            return $status->physical_condition;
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
            return (bool) $status->has_active_reading;
        }

        if ($this->activeReadingResolved === null) {
            $this->activeReadingResolved = $this->readings()
                ->whereNull('finalized_at')
                ->exists();
        }

        return $this->activeReadingResolved;
    }

    public function isAvailable(): bool
    {
        $status = $this->viewStatus();

        if ($status !== null) {
            return (bool) $status->is_available;
        }

        $condition = $this->physical_condition;

        return $this->operational_status === self::STATUS_ACTIVO
            && ! $this->hasActiveReading()
            && ($condition === null || $condition === Inspection::RESULT_BUENAS_CONDICIONES);
    }

    public function getIsAvailableAttribute(): bool
    {
        return $this->isAvailable();
    }

    /**
     * Disponibilidad a partir de los atributos ya cargados por una consulta
     * con `active_reading_id` y `last_inspection_result` (catálogo/reportes).
     */
    public function isAvailableFromSnapshot(): bool
    {
        return $this->operational_status === self::STATUS_ACTIVO
            && $this->getAttribute('active_reading_id') === null
            && in_array($this->getAttribute('last_inspection_result'), [null, Inspection::RESULT_BUENAS_CONDICIONES], true);
    }

    /**
     * Fila de `v_book_copy_status` cuando el motor es PostgreSQL.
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

        $this->viewStatusRow = DB::table('v_book_copy_status')
            ->where('book_copy_id', $this->getKey())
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
                $reading->where('book_copy_id', $this->getKey());
            })
            ->orderByDesc('inspected_at')
            ->orderByDesc('id')
            ->value('result');
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class)->withTrashed();
    }

    public function donation(): BelongsTo
    {
        return $this->belongsTo(Donation::class);
    }

    public function readings(): HasMany
    {
        return $this->hasMany(Reading::class);
    }

    public function transactionDetails(): HasMany
    {
        return $this->hasMany(TransactionDetail::class);
    }
}
