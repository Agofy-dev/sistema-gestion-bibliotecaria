<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Incidencia registrada por el Director (RN-10, RN-11).
 *
 * Una incidencia corresponde a un único Lector y no genera sanción por sí
 * misma: nace `PENDIENTE` y el Director decide entre `SANCIONADA` (con una
 * única sanción) o `SIN_SANCION` (antecedente conservado).
 *
 * @property int $id
 * @property int $lector_id
 * @property int $registrado_por_id
 * @property \Illuminate\Support\Carbon $ocurrida_en
 * @property string $descripcion
 * @property string|null $observaciones
 * @property int|null $lectura_id
 * @property int|null $ejemplar_id
 * @property string $estado
 * @property-read Usuario $reader
 * @property-read Usuario $registeredBy
 * @property-read Reading|null $reading
 * @property-read Ejemplar|null $ejemplar
 * @property-read Sanction|null $sanction
 *
 * @method static Builder<Incident> pending()
 * @method static Builder<Incident> sanctioned()
 * @method static Builder<Incident> withoutSanction()
 */
class Incident extends Model
{
    use HasFactory;

    protected $table = 'incidencias';

    public const STATUS_PENDIENTE = 'PENDIENTE';
    public const STATUS_SANCIONADA = 'SANCIONADA';
    public const STATUS_SIN_SANCION = 'SIN_SANCION';

    /**
     * @var array<string, string>
     */
    public const STATUSES = [
        self::STATUS_PENDIENTE => 'Pendiente',
        self::STATUS_SANCIONADA => 'Sancionada',
        self::STATUS_SIN_SANCION => 'Sin sanción',
    ];

    protected $fillable = [
        'lector_id',
        'registrado_por_id',
        'ocurrida_en',
        'descripcion',
        'observaciones',
        'lectura_id',
        'ejemplar_id',
        'estado',
    ];

    protected function casts(): array
    {
        return [
            'ocurrida_en' => 'datetime',
        ];
    }

    public function reader(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'lector_id')->withTrashed();
    }

    public function registeredBy(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'registrado_por_id')->withTrashed();
    }

    public function reading(): BelongsTo
    {
        return $this->belongsTo(Reading::class, 'lectura_id');
    }

    public function ejemplar(): BelongsTo
    {
        return $this->belongsTo(Ejemplar::class, 'ejemplar_id')->withTrashed();
    }

    /**
     * Sanción derivada de la incidencia (a lo sumo una).
     */
    public function sanction(): HasOne
    {
        return $this->hasOne(Sanction::class, 'incidencia_id');
    }

    /**
     * Incidencias aún sin decisión del Director.
     *
     * @param Builder<Incident> $query
     * @return Builder<Incident>
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->where('estado', self::STATUS_PENDIENTE);
    }

    /**
     * @param Builder<Incident> $query
     * @return Builder<Incident>
     */
    public function scopeSanctioned(Builder $query): Builder
    {
        return $query->where('estado', self::STATUS_SANCIONADA);
    }

    /**
     * @param Builder<Incident> $query
     * @return Builder<Incident>
     */
    public function scopeWithoutSanction(Builder $query): Builder
    {
        return $query->where('estado', self::STATUS_SIN_SANCION);
    }

    public function isPending(): bool
    {
        return $this->estado === self::STATUS_PENDIENTE;
    }

    public function isSanctioned(): bool
    {
        return $this->estado === self::STATUS_SANCIONADA;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->estado] ?? $this->estado;
    }

    /**
     * @return array<string, string>
     */
    public static function statuses(): array
    {
        return self::STATUSES;
    }
}
