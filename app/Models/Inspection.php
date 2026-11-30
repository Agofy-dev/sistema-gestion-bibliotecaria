<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Inspección física de una lectura (RN-04).
 *
 * La inspección original cierra la lectura y sella `finalized_at`. Una
 * corrección es otra inspección que apunta a la original; cada original se
 * corrige una sola vez y solo dentro de la misma lectura. La inspección
 * "válida" es la que ninguna otra corrige.
 *
 * @property int $id
 * @property int $reading_id
 * @property int $inspected_by_user_id
 * @property \Illuminate\Support\Carbon $inspected_at
 * @property string $result
 * @property string|null $observations
 * @property int|null $corrects_inspection_id
 * @property-read Reading $reading
 * @property-read User $inspectedBy
 * @property-read Inspection|null $corrects
 * @property-read Inspection|null $correction
 *
 * @method static Builder<Inspection> valid()
 * @method static Builder<Inspection> originals()
 */
class Inspection extends Model
{
    use HasFactory;

    public const RESULT_BUENAS_CONDICIONES = 'BUENAS_CONDICIONES';
    public const RESULT_CON_DANOS = 'CON_DAÑOS';

    /**
     * @var array<string, string>
     */
    public const RESULTS = [
        self::RESULT_BUENAS_CONDICIONES => 'Buenas condiciones',
        self::RESULT_CON_DANOS => 'Con daños',
    ];

    protected $fillable = [
        'reading_id',
        'inspected_by_user_id',
        'inspected_at',
        'result',
        'observations',
        'corrects_inspection_id',
    ];

    protected function casts(): array
    {
        return [
            'inspected_at' => 'datetime',
        ];
    }

    public function reading(): BelongsTo
    {
        return $this->belongsTo(Reading::class);
    }

    public function inspectedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inspected_by_user_id')->withTrashed();
    }

    /**
     * Inspección original que esta corrige.
     */
    public function corrects(): BelongsTo
    {
        return $this->belongsTo(self::class, 'corrects_inspection_id');
    }

    /**
     * Corrección aplicada a esta inspección (si existe).
     */
    public function correction(): HasOne
    {
        return $this->hasOne(self::class, 'corrects_inspection_id');
    }

    /**
     * Inspecciones que ninguna otra corrige.
     *
     * @param Builder<Inspection> $query
     * @return Builder<Inspection>
     */
    public function scopeValid(Builder $query): Builder
    {
        return $query->whereDoesntHave('correction');
    }

    /**
     * Inspecciones originales (no son corrección de otra).
     *
     * @param Builder<Inspection> $query
     * @return Builder<Inspection>
     */
    public function scopeOriginals(Builder $query): Builder
    {
        return $query->whereNull('corrects_inspection_id');
    }

    public function isCorrection(): bool
    {
        return $this->corrects_inspection_id !== null;
    }

    public function isValid(): bool
    {
        return ! $this->correction()->exists();
    }

    public function resultLabel(): string
    {
        return self::RESULTS[$this->result] ?? $this->result;
    }

    /**
     * @return array<string, string>
     */
    public static function results(): array
    {
        return self::RESULTS;
    }
}
