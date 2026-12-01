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
 * La inspección original cierra la lectura y sella `finalizada_en`. Una
 * corrección es otra inspección que apunta a la original; cada original se
 * corrige una sola vez y solo dentro de la misma lectura. La inspección
 * "válida" es la que ninguna otra corrige.
 *
 * @property int $id
 * @property int $lectura_id
 * @property int $inspeccionado_por_id
 * @property \Illuminate\Support\Carbon $inspeccionada_en
 * @property string $resultado
 * @property string|null $observaciones
 * @property int|null $corrige_inspeccion_id
 * @property-read Reading $reading
 * @property-read Usuario $inspectedBy
 * @property-read Inspection|null $corrects
 * @property-read Inspection|null $correction
 *
 * @method static Builder<Inspection> valid()
 * @method static Builder<Inspection> originals()
 */
class Inspection extends Model
{
    use HasFactory;

    protected $table = 'inspecciones';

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
        'lectura_id',
        'inspeccionado_por_id',
        'inspeccionada_en',
        'resultado',
        'observaciones',
        'corrige_inspeccion_id',
    ];

    protected function casts(): array
    {
        return [
            'inspeccionada_en' => 'datetime',
        ];
    }

    public function reading(): BelongsTo
    {
        return $this->belongsTo(Reading::class, 'lectura_id');
    }

    public function inspectedBy(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'inspeccionado_por_id')->withTrashed();
    }

    /**
     * Inspección original que esta corrige.
     */
    public function corrects(): BelongsTo
    {
        return $this->belongsTo(self::class, 'corrige_inspeccion_id');
    }

    /**
     * Corrección aplicada a esta inspección (si existe).
     */
    public function correction(): HasOne
    {
        return $this->hasOne(self::class, 'corrige_inspeccion_id');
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
        return $query->whereNull('corrige_inspeccion_id');
    }

    public function isCorrection(): bool
    {
        return $this->corrige_inspeccion_id !== null;
    }

    public function isValid(): bool
    {
        return ! $this->correction()->exists();
    }

    public function resultLabel(): string
    {
        return self::RESULTS[$this->resultado] ?? $this->resultado;
    }

    /**
     * @return array<string, string>
     */
    public static function results(): array
    {
        return self::RESULTS;
    }
}
