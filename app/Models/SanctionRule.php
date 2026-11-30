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
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Permission> $permissions
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Sanction> $sanctions
 *
 * @method static Builder<SanctionRule> active()
 */
class SanctionRule extends Model
{
    use HasFactory;

    protected $table = 'reglas_sancion';

    public const SEVERITY_BAJO = 'BAJO';
    public const SEVERITY_MEDIO = 'MEDIO';
    public const SEVERITY_ALTO = 'ALTO';

    /**
     * @var array<string, string>
     */
    public const SEVERITIES = [
        self::SEVERITY_BAJO => 'Bajo',
        self::SEVERITY_MEDIO => 'Medio',
        self::SEVERITY_ALTO => 'Alto',
    ];

    public const MEASURE_AMONESTACION = 'AMONESTACION';
    public const MEASURE_SUSPENSION_TEMPORAL = 'SUSPENSION_TEMPORAL';
    public const MEASURE_REPOSICION_EJEMPLAR = 'REPOSICION_EJEMPLAR';
    public const MEASURE_BLOQUEO_DEFINITIVO = 'BLOQUEO_DEFINITIVO';

    /**
     * @var array<string, string>
     */
    public const MEASURES = [
        self::MEASURE_AMONESTACION => 'Amonestación',
        self::MEASURE_SUSPENSION_TEMPORAL => 'Suspensión temporal',
        self::MEASURE_REPOSICION_EJEMPLAR => 'Reposición de ejemplar',
        self::MEASURE_BLOQUEO_DEFINITIVO => 'Bloqueo definitivo',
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

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'regla_sancion_permiso', 'regla_sancion_id', 'permiso_id');
    }

    public function sanctions(): HasMany
    {
        return $this->hasMany(Sanction::class, 'regla_sancion_id');
    }

    /**
     * Reglas disponibles para aplicar una sanción nueva.
     *
     * @param Builder<SanctionRule> $query
     * @return Builder<SanctionRule>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('activa', true);
    }

    public function isActive(): bool
    {
        return $this->activa;
    }

    public function requiresDuration(): bool
    {
        return $this->tipo_medida === self::MEASURE_SUSPENSION_TEMPORAL;
    }

    public function severityLabel(): string
    {
        return self::SEVERITIES[$this->gravedad] ?? $this->gravedad;
    }

    public function measureLabel(): string
    {
        return self::MEASURES[$this->tipo_medida] ?? $this->tipo_medida;
    }

    /**
     * @return array<string, string>
     */
    public static function severities(): array
    {
        return self::SEVERITIES;
    }

    /**
     * @return array<string, string>
     */
    public static function measures(): array
    {
        return self::MEASURES;
    }
}
