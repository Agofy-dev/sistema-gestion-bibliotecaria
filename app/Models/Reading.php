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
 * mientras `finalizada_en` sea nula. No existe vencimiento, devolución diaria
 * ni cierre por horario: la única forma de finalizarla es registrar la
 * inspección física obligatoria (RN-04).
 *
 * @property int $id
 * @property int $lector_id
 * @property int $ejemplar_id
 * @property int $registrado_por_id
 * @property \Illuminate\Support\Carbon $iniciada_en
 * @property \Illuminate\Support\Carbon|null $finalizada_en
 * @property-read Usuario $reader
 * @property-read Usuario $registeredBy
 * @property-read BookCopy $bookCopy
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Inspection> $inspections
 *
 * @method static Builder<Reading> active()
 * @method static Builder<Reading> finalized()
 */
class Reading extends Model
{
    use HasFactory;

    protected $table = 'lecturas';

    protected $fillable = [
        'lector_id',
        'ejemplar_id',
        'registrado_por_id',
        'iniciada_en',
        'finalizada_en',
    ];

    protected function casts(): array
    {
        return [
            'iniciada_en' => 'datetime',
            'finalizada_en' => 'datetime',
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

    public function bookCopy(): BelongsTo
    {
        return $this->belongsTo(BookCopy::class, 'ejemplar_id')->withTrashed();
    }

    public function inspections(): HasMany
    {
        return $this->hasMany(Inspection::class, 'lectura_id');
    }

    /**
     * Lecturas sin devolución definitiva registrada.
     *
     * @param Builder<Reading> $query
     * @return Builder<Reading>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('finalizada_en');
    }

    /**
     * Lecturas ya cerradas por una inspección.
     *
     * @param Builder<Reading> $query
     * @return Builder<Reading>
     */
    public function scopeFinalized(Builder $query): Builder
    {
        return $query->whereNotNull('finalizada_en');
    }

    public function isActive(): bool
    {
        return $this->finalizada_en === null;
    }

    /**
     * Inspección válida de la lectura (la que ninguna otra corrige).
     */
    public function validInspection(): ?Inspection
    {
        return $this->inspections()
            ->valid()
            ->orderByDesc('inspeccionada_en')
            ->orderByDesc('id')
            ->first();
    }
}
