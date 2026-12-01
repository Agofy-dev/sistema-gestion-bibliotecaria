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
 * @property-read Usuario $lector
 * @property-read Usuario $registradoPor
 * @property-read Ejemplar $ejemplar
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Inspeccion> $inspecciones
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Incidencia> $incidencias
 *
 * @method static Builder<Lectura> activas()
 * @method static Builder<Lectura> finalizadas()
 */
class Lectura extends Model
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

    public function lector(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'lector_id')->withTrashed();
    }

    public function registradoPor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'registrado_por_id')->withTrashed();
    }

    public function ejemplar(): BelongsTo
    {
        return $this->belongsTo(Ejemplar::class, 'ejemplar_id')->withTrashed();
    }

    public function inspecciones(): HasMany
    {
        return $this->hasMany(Inspeccion::class, 'lectura_id');
    }

    public function incidencias(): HasMany
    {
        return $this->hasMany(Incidencia::class, 'lectura_id');
    }

    /**
     * Lecturas sin devolución definitiva registrada.
     *
     * @param Builder<Lectura> $query
     * @return Builder<Lectura>
     */
    public function scopeActivas(Builder $query): Builder
    {
        return $query->whereNull('finalizada_en');
    }

    /**
     * Lecturas ya cerradas por una inspección.
     *
     * @param Builder<Lectura> $query
     * @return Builder<Lectura>
     */
    public function scopeFinalizadas(Builder $query): Builder
    {
        return $query->whereNotNull('finalizada_en');
    }

    public function estaActiva(): bool
    {
        return $this->finalizada_en === null;
    }

    /**
     * Inspección válida de la lectura (la que ninguna otra corrige).
     */
    public function inspeccionValida(): ?Inspeccion
    {
        return $this->inspecciones()
            ->validas()
            ->orderByDesc('inspeccionada_en')
            ->orderByDesc('id')
            ->first();
    }
}
