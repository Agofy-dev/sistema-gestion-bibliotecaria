<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Lectura en sala (RN-01, RN-02, RN-03).
 *
 * Una lectura vincula un lector con un único ejemplar y permanece activa
 * mientras `finalized_at` sea nulo. No existe vencimiento, devolución diaria
 * ni cierre por horario: la única forma de finalizarla es registrar la
 * inspección física obligatoria (RN-04).
 *
 * @property int $id
 * @property int $reader_user_id
 * @property int $book_copy_id
 * @property int $registered_by_user_id
 * @property \Illuminate\Support\Carbon $started_at
 * @property \Illuminate\Support\Carbon|null $finalized_at
 * @property-read User $reader
 * @property-read User $registeredBy
 * @property-read BookCopy $bookCopy
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Inspection> $inspections
 *
 * @method static Builder<Reading> active()
 * @method static Builder<Reading> finalized()
 */
class Reading extends Model
{
    use HasFactory;

    protected $fillable = [
        'reader_user_id',
        'book_copy_id',
        'registered_by_user_id',
        'started_at',
        'finalized_at',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'finalized_at' => 'datetime',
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

    public function bookCopy(): BelongsTo
    {
        return $this->belongsTo(BookCopy::class)->withTrashed();
    }

    public function inspections(): HasMany
    {
        return $this->hasMany(Inspection::class);
    }

    /**
     * Lecturas sin devolución definitiva registrada.
     *
     * @param Builder<Reading> $query
     * @return Builder<Reading>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('finalized_at');
    }

    /**
     * Lecturas ya cerradas por una inspección.
     *
     * @param Builder<Reading> $query
     * @return Builder<Reading>
     */
    public function scopeFinalized(Builder $query): Builder
    {
        return $query->whereNotNull('finalized_at');
    }

    public function isActive(): bool
    {
        return $this->finalized_at === null;
    }

    /**
     * Inspección válida de la lectura (la que ninguna otra corrige).
     */
    public function validInspection(): ?Inspection
    {
        return $this->inspections()
            ->valid()
            ->orderByDesc('inspected_at')
            ->orderByDesc('id')
            ->first();
    }
}
