<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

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
     * Disponibilidad derivada.
     *
     * Mientras `readings` e `inspections` no existan (F4), la disponibilidad
     * solo depende del estado operativo. F4 ampliará el scope con la lectura
     * activa y la condición física de la última inspección válida.
     *
     * @param Builder<BookCopy> $query
     * @return Builder<BookCopy>
     */
    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('operational_status', self::STATUS_ACTIVO);
    }

    /**
     * Condición física derivada de la última inspección válida.
     * Pendiente de F4-T3: hoy no hay inspecciones y siempre es `null`.
     */
    public function getPhysicalConditionAttribute(): ?string
    {
        return null;
    }

    /**
     * Indica si el ejemplar tiene una lectura activa.
     * Pendiente de F4: hoy no existe la tabla `readings`.
     */
    public function hasActiveReading(): bool
    {
        return false;
    }

    public function isAvailable(): bool
    {
        $condition = $this->physical_condition;

        return $this->operational_status === self::STATUS_ACTIVO
            && ! $this->hasActiveReading()
            && ($condition === null || $condition === 'BUENAS_CONDICIONES');
    }

    public function getIsAvailableAttribute(): bool
    {
        return $this->isAvailable();
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class)->withTrashed();
    }

    public function donation(): BelongsTo
    {
        return $this->belongsTo(Donation::class);
    }

    public function transactionDetails(): HasMany
    {
        return $this->hasMany(TransactionDetail::class);
    }
}
