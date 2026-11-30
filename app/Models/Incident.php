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
 * @property int $reader_user_id
 * @property int $registered_by_user_id
 * @property \Illuminate\Support\Carbon $occurred_at
 * @property string $description
 * @property string|null $observations
 * @property int|null $reading_id
 * @property int|null $book_copy_id
 * @property string $status
 * @property-read User $reader
 * @property-read User $registeredBy
 * @property-read Reading|null $reading
 * @property-read BookCopy|null $bookCopy
 * @property-read Sanction|null $sanction
 *
 * @method static Builder<Incident> pending()
 * @method static Builder<Incident> sanctioned()
 * @method static Builder<Incident> withoutSanction()
 */
class Incident extends Model
{
    use HasFactory;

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
        'reader_user_id',
        'registered_by_user_id',
        'occurred_at',
        'description',
        'observations',
        'reading_id',
        'book_copy_id',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
        ];
    }

    public function reader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reader_user_id')->withTrashed();
    }

    public function registeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registered_by_user_id')->withTrashed();
    }

    public function reading(): BelongsTo
    {
        return $this->belongsTo(Reading::class);
    }

    public function bookCopy(): BelongsTo
    {
        return $this->belongsTo(BookCopy::class)->withTrashed();
    }

    /**
     * Sanción derivada de la incidencia (a lo sumo una).
     */
    public function sanction(): HasOne
    {
        return $this->hasOne(Sanction::class);
    }

    /**
     * Incidencias aún sin decisión del Director.
     *
     * @param Builder<Incident> $query
     * @return Builder<Incident>
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDIENTE);
    }

    /**
     * @param Builder<Incident> $query
     * @return Builder<Incident>
     */
    public function scopeSanctioned(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_SANCIONADA);
    }

    /**
     * @param Builder<Incident> $query
     * @return Builder<Incident>
     */
    public function scopeWithoutSanction(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_SIN_SANCION);
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDIENTE;
    }

    public function isSanctioned(): bool
    {
        return $this->status === self::STATUS_SANCIONADA;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    /**
     * @return array<string, string>
     */
    public static function statuses(): array
    {
        return self::STATUSES;
    }
}
