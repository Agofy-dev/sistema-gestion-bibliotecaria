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
 * permisos restringidos se copian en `sanction_permissions` y producen efectos
 * solo mientras `status = VIGENTE`.
 *
 * @property int $id
 * @property int $incident_id
 * @property int $sanction_rule_id
 * @property int $decided_by_user_id
 * @property \Illuminate\Support\Carbon $applied_at
 * @property string $status
 * @property \Illuminate\Support\Carbon|null $expires_at
 * @property \Illuminate\Support\Carbon|null $closed_at
 * @property int|null $closed_by_user_id
 * @property string $conduct_snapshot
 * @property string $severity_snapshot
 * @property string $measure_snapshot
 * @property int|null $duration_days_snapshot
 * @property-read Incident $incident
 * @property-read SanctionRule $rule
 * @property-read User $decidedBy
 * @property-read User|null $closedBy
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Permission> $permissions
 *
 * @method static Builder<Sanction> active()
 */
class Sanction extends Model
{
    use HasFactory;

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
        'incident_id',
        'sanction_rule_id',
        'decided_by_user_id',
        'applied_at',
        'status',
        'expires_at',
        'closed_at',
        'closed_by_user_id',
        'conduct_snapshot',
        'severity_snapshot',
        'measure_snapshot',
        'duration_days_snapshot',
    ];

    protected function casts(): array
    {
        return [
            'applied_at' => 'datetime',
            'expires_at' => 'datetime',
            'closed_at' => 'datetime',
            'duration_days_snapshot' => 'integer',
        ];
    }

    public function incident(): BelongsTo
    {
        return $this->belongsTo(Incident::class);
    }

    /**
     * Regla base de la sanción (puede cambiar; el snapshot es inmutable).
     */
    public function rule(): BelongsTo
    {
        return $this->belongsTo(SanctionRule::class, 'sanction_rule_id');
    }

    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by_user_id')->withTrashed();
    }

    public function closedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by_user_id')->withTrashed();
    }

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'sanction_permissions');
    }

    /**
     * Sanciones que producen efectos en este momento.
     *
     * @param Builder<Sanction> $query
     * @return Builder<Sanction>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_VIGENTE);
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_VIGENTE;
    }

    public function isTemporarySuspension(): bool
    {
        return $this->measure_snapshot === SanctionRule::MEASURE_SUSPENSION_TEMPORAL;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function measureLabel(): string
    {
        return SanctionRule::MEASURES[$this->measure_snapshot] ?? $this->measure_snapshot;
    }

    public function severityLabel(): string
    {
        return SanctionRule::SEVERITIES[$this->severity_snapshot] ?? $this->severity_snapshot;
    }

    /**
     * @return array<string, string>
     */
    public static function statuses(): array
    {
        return self::STATUSES;
    }
}
