<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Sanción disciplinaria aplicada por el personal autorizado (RF-20).
 *
 * Conserva una fotografía de la regla vigente al momento de aplicar, de modo
 * que los cambios posteriores del catálogo no alteran el antecedente. Los
 * permisos restringidos se copian en `sancion_permiso` y producen efectos
 * solo mientras `estado = VIGENTE`.
 *
 * @property int $id
 * @property int $incidencia_id
 * @property int $regla_sancion_id
 * @property int $decidido_por_id
 * @property \Illuminate\Support\Carbon $aplicada_en
 * @property string $estado
 * @property \Illuminate\Support\Carbon|null $vence_en
 * @property \Illuminate\Support\Carbon|null $cerrada_en
 * @property int|null $cerrado_por_id
 * @property string $conducta_instantanea
 * @property string $gravedad_instantanea
 * @property string $medida_instantanea
 * @property int|null $dias_duracion_instantanea
 * @property-read Incidencia $incidencia
 * @property-read ReglaSancion $reglaSancion
 * @property-read Usuario $decididoPor
 * @property-read Usuario|null $cerradoPor
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Permiso> $permisos
 *
 * @method static Builder<Sancion> activas()
 */
class Sancion extends Model
{
    use HasFactory;

    protected $table = 'sanciones';

    public const ESTADO_VIGENTE = 'VIGENTE';
    public const ESTADO_LEVANTADA = 'LEVANTADA';
    public const ESTADO_CUMPLIDA = 'CUMPLIDA';

    /**
     * @var array<string, string>
     */
    public const ESTADOS = [
        self::ESTADO_VIGENTE => 'Vigente',
        self::ESTADO_LEVANTADA => 'Levantada',
        self::ESTADO_CUMPLIDA => 'Cumplida',
    ];

    protected $fillable = [
        'incidencia_id',
        'regla_sancion_id',
        'decidido_por_id',
        'aplicada_en',
        'estado',
        'vence_en',
        'cerrada_en',
        'cerrado_por_id',
        'conducta_instantanea',
        'gravedad_instantanea',
        'medida_instantanea',
        'dias_duracion_instantanea',
    ];

    protected function casts(): array
    {
        return [
            'aplicada_en' => 'datetime',
            'vence_en' => 'datetime',
            'cerrada_en' => 'datetime',
            'dias_duracion_instantanea' => 'integer',
        ];
    }

    public function incidencia(): BelongsTo
    {
        return $this->belongsTo(Incidencia::class, 'incidencia_id');
    }

    /**
     * Regla base de la sanción (puede cambiar; la instantánea es inmutable).
     */
    public function reglaSancion(): BelongsTo
    {
        return $this->belongsTo(ReglaSancion::class, 'regla_sancion_id');
    }

    public function decididoPor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'decidido_por_id')->withTrashed();
    }

    public function cerradoPor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'cerrado_por_id')->withTrashed();
    }

    public function permisos(): BelongsToMany
    {
        return $this->belongsToMany(Permiso::class, 'sancion_permiso', 'sancion_id', 'permiso_id');
    }

    /**
     * Sanciones que producen efectos en este momento.
     *
     * @param Builder<Sancion> $query
     * @return Builder<Sancion>
     */
    public function scopeActivas(Builder $query): Builder
    {
        return $query->where('estado', self::ESTADO_VIGENTE);
    }

    public function estaActiva(): bool
    {
        return $this->estado === self::ESTADO_VIGENTE;
    }

    public function esSuspensionTemporal(): bool
    {
        return $this->medida_instantanea === ReglaSancion::MEDIDA_SUSPENSION_TEMPORAL;
    }

    public function etiquetaEstado(): string
    {
        return self::ESTADOS[$this->estado] ?? $this->estado;
    }

    public function etiquetaMedida(): string
    {
        return ReglaSancion::MEDIDAS[$this->medida_instantanea] ?? $this->medida_instantanea;
    }

    public function etiquetaGravedad(): string
    {
        return ReglaSancion::GRAVEDADES[$this->gravedad_instantanea] ?? $this->gravedad_instantanea;
    }

    /**
     * @return array<string, string>
     */
    public static function estados(): array
    {
        return self::ESTADOS;
    }
}
