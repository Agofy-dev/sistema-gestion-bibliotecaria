<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Regla sancionatoria administrada por el Director (RF-21).
 *
 * Cada regla fija una conducta, una gravedad y **una** medida concreta. La
 * duración solo aplica a `SUSPENSION_TEMPORAL`. Los permisos restringidos se
 * declaran explícitamente en la regla y solo pueden ser de nivel Lector; no se
 * deducen de la gravedad.
 *
 * @property int $id
 * @property string $conducta
 * @property string $gravedad
 * @property string $tipo_medida
 * @property int|null $dias_duracion
 * @property bool $activa
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Permiso> $permisos
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Sancion> $sanciones
 *
 * @method static Builder<ReglaSancion> activas()
 */
class ReglaSancion extends Model
{
    use HasFactory;

    protected $table = 'reglas_sancion';

    public const GRAVEDAD_BAJA = 'BAJO';
    public const GRAVEDAD_MEDIA = 'MEDIO';
    public const GRAVEDAD_ALTA = 'ALTO';

    /**
     * @var array<string, string>
     */
    public const GRAVEDADES = [
        self::GRAVEDAD_BAJA => 'Bajo',
        self::GRAVEDAD_MEDIA => 'Medio',
        self::GRAVEDAD_ALTA => 'Alto',
    ];

    public const MEDIDA_AMONESTACION = 'AMONESTACION';
    public const MEDIDA_SUSPENSION_TEMPORAL = 'SUSPENSION_TEMPORAL';
    public const MEDIDA_REPOSICION_EJEMPLAR = 'REPOSICION_EJEMPLAR';
    public const MEDIDA_BLOQUEO_DEFINITIVO = 'BLOQUEO_DEFINITIVO';

    /**
     * @var array<string, string>
     */
    public const MEDIDAS = [
        self::MEDIDA_AMONESTACION => 'Amonestación',
        self::MEDIDA_SUSPENSION_TEMPORAL => 'Suspensión temporal',
        self::MEDIDA_REPOSICION_EJEMPLAR => 'Reposición de ejemplar',
        self::MEDIDA_BLOQUEO_DEFINITIVO => 'Bloqueo definitivo',
    ];

    protected $fillable = [
        'conducta',
        'gravedad',
        'tipo_medida',
        'dias_duracion',
        'activa',
    ];

    protected function casts(): array
    {
        return [
            'dias_duracion' => 'integer',
            'activa' => 'boolean',
        ];
    }

    public function permisos(): BelongsToMany
    {
        return $this->belongsToMany(Permiso::class, 'regla_sancion_permiso', 'regla_sancion_id', 'permiso_id');
    }

    public function sanciones(): HasMany
    {
        return $this->hasMany(Sancion::class, 'regla_sancion_id');
    }

    /**
     * Reglas disponibles para aplicar una sanción nueva.
     *
     * @param Builder<ReglaSancion> $query
     * @return Builder<ReglaSancion>
     */
    public function scopeActivas(Builder $query): Builder
    {
        return $query->where('activa', true);
    }

    public function estaActiva(): bool
    {
        return $this->activa;
    }

    public function requiereDuracion(): bool
    {
        return $this->tipo_medida === self::MEDIDA_SUSPENSION_TEMPORAL;
    }

    public function etiquetaGravedad(): string
    {
        return self::GRAVEDADES[$this->gravedad] ?? $this->gravedad;
    }

    public function etiquetaMedida(): string
    {
        return self::MEDIDAS[$this->tipo_medida] ?? $this->tipo_medida;
    }

    /**
     * @return array<string, string>
     */
    public static function gravedades(): array
    {
        return self::GRAVEDADES;
    }

    /**
     * @return array<string, string>
     */
    public static function medidas(): array
    {
        return self::MEDIDAS;
    }
}
