<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Sanción disciplinaria aplicada por el Director (RF-20).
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
 * @property-read Incident $incident
 * @property-read SanctionRule $rule
 * @property-read Usuario $decidedBy
 * @property-read Usuario|null $closedBy
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Permiso> $permissions
 *
 * @method static Builder<Sanction> active()
 */
class Sanction extends Model
{
    use HasFactory;

    protected $table = 'sanciones';

    public const STATUS_VIGENTE = 'VIGENTE';
    public const STATUS_LEVANTADA = 'LEVANTADA';
    public const STATUS_CUMPLIDA = 'CUMPLIDA';

    /**
     * @var array<string, string>
     */
    public const STATUSES = [
        self::STATUS_VIGENTE => 'Vigente',
        self::STATUS_LEVANTADA => 'Levantada',
        self::STATUS_CUMPLIDA => 'Cumplida',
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

    public function incident(): BelongsTo
    {
        return $this->belongsTo(Incident::class, 'incidencia_id');
    }

    /**
     * Regla base de la sanción (puede cambiar; la instantánea es inmutable).
     */
    public function rule(): BelongsTo
    {
        return $this->belongsTo(SanctionRule::class, 'regla_sancion_id');
    }

    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'decidido_por_id')->withTrashed();
    }

    public function closedBy(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'cerrado_por_id')->withTrashed();
    }

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permiso::class, 'sancion_permiso', 'sancion_id', 'permiso_id');
    }

    /**
     * Sanciones que producen efectos en este momento.
     *
     * @param Builder<Sanction> $query
     * @return Builder<Sanction>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('estado', self::STATUS_VIGENTE);
    }

    public function isActive(): bool
    {
        return $this->estado === self::STATUS_VIGENTE;
    }

    public function isTemporarySuspension(): bool
    {
        return $this->medida_instantanea === SanctionRule::MEASURE_SUSPENSION_TEMPORAL;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->estado] ?? $this->estado;
    }

    public function measureLabel(): string
    {
        return SanctionRule::MEASURES[$this->medida_instantanea] ?? $this->medida_instantanea;
    }

    public function severityLabel(): string
    {
        return SanctionRule::SEVERITIES[$this->gravedad_instantanea] ?? $this->gravedad_instantanea;
    }

    /**
     * @return array<string, string>
     */
    public static function statuses(): array
    {
        return self::STATUSES;
    }
}
