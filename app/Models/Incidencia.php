<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Incidencia registrada por el personal autorizado (RN-10, RN-11).
 *
 * Una incidencia nace PENDIENTE y solo puede corregirse mientras siga en ese
 * estado; al sancionarse o cerrarse sin sanción el registro queda inmutable
 * para conservar el historial.
 *
 * Una incidencia corresponde a un único Lector y no genera sanción por sí
 * misma: nace `PENDIENTE` y el personal autorizado decide entre `SANCIONADA`
 * (con una única sanción) o `SIN_SANCION` (antecedente conservado).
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
 * @property-read Usuario $lector
 * @property-read Usuario $registradoPor
 * @property-read Lectura|null $lectura
 * @property-read Ejemplar|null $ejemplar
 * @property-read Sancion|null $sancion
 *
 * @method static Builder<Incidencia> pendientes()
 * @method static Builder<Incidencia> sancionadas()
 * @method static Builder<Incidencia> sinSancion()
 */
class Incidencia extends Model
{
    use HasFactory;

    protected $table = 'incidencias';

    public const ESTADO_PENDIENTE = 'PENDIENTE';
    public const ESTADO_SANCIONADA = 'SANCIONADA';
    public const ESTADO_SIN_SANCION = 'SIN_SANCION';

    /**
     * @var array<string, string>
     */
    public const ESTADOS = [
        self::ESTADO_PENDIENTE => 'Pendiente',
        self::ESTADO_SANCIONADA => 'Sancionada',
        self::ESTADO_SIN_SANCION => 'Sin sanción',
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

    public function lector(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'lector_id')->withTrashed();
    }

    public function registradoPor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'registrado_por_id')->withTrashed();
    }

    public function lectura(): BelongsTo
    {
        return $this->belongsTo(Lectura::class, 'lectura_id');
    }

    public function ejemplar(): BelongsTo
    {
        return $this->belongsTo(Ejemplar::class, 'ejemplar_id')->withTrashed();
    }

    /**
     * Sanción derivada de la incidencia (a lo sumo una).
     */
    public function sancion(): HasOne
    {
        return $this->hasOne(Sancion::class, 'incidencia_id');
    }

    /**
     * Incidencias aún sin decisión del personal autorizado.
     *
     * @param Builder<Incidencia> $query
     * @return Builder<Incidencia>
     */
    public function scopePendientes(Builder $query): Builder
    {
        return $query->where('estado', self::ESTADO_PENDIENTE);
    }

    /**
     * @param Builder<Incidencia> $query
     * @return Builder<Incidencia>
     */
    public function scopeSancionadas(Builder $query): Builder
    {
        return $query->where('estado', self::ESTADO_SANCIONADA);
    }

    /**
     * @param Builder<Incidencia> $query
     * @return Builder<Incidencia>
     */
    public function scopeSinSancion(Builder $query): Builder
    {
        return $query->where('estado', self::ESTADO_SIN_SANCION);
    }

    public function estaPendiente(): bool
    {
        return $this->estado === self::ESTADO_PENDIENTE;
    }

    public function estaSancionada(): bool
    {
        return $this->estado === self::ESTADO_SANCIONADA;
    }

    public function etiquetaEstado(): string
    {
        return self::ESTADOS[$this->estado] ?? $this->estado;
    }

    /**
     * @return array<string, string>
     */
    public static function estados(): array
    {
        return self::ESTADOS;
    }
}
