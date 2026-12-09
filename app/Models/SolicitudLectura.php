<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Solicitud de lectura en sala (Frente 4).
 *
 * Toda solicitud válida nace `EN_REVISION`; el Bibliotecario la `APROBADA` o
 * `RECHAZADA` con motivo y, al entregar el ejemplar, pasa a `ENTREGADA`
 * vinculada a la lectura creada. Solo `EN_REVISION` y `APROBADA` son estados
 * activos: cuentan para el límite de lecturas y bloquean otra solicitud del
 * mismo lector sobre el mismo ejemplar (índice único parcial).
 *
 * @property int $id
 * @property int $lector_id
 * @property int $libro_id
 * @property int $ejemplar_id
 * @property string $estado
 * @property string|null $motivo_rechazo
 * @property int|null $revisado_por_id
 * @property Carbon|null $revisada_en
 * @property Carbon|null $entregada_en
 * @property int|null $lectura_id
 * @property-read Usuario $lector
 * @property-read Libro $libro
 * @property-read Ejemplar $ejemplar
 * @property-read Usuario|null $revisadoPor
 * @property-read Lectura|null $lectura
 *
 * @method static Builder<SolicitudLectura> enRevision()
 * @method static Builder<SolicitudLectura> aprobadas()
 * @method static Builder<SolicitudLectura> rechazadas()
 * @method static Builder<SolicitudLectura> entregadas()
 * @method static Builder<SolicitudLectura> activas()
 */
class SolicitudLectura extends Model
{
    use HasFactory;

    protected $table = 'solicitudes_lectura';

    public const ESTADO_EN_REVISION = 'EN_REVISION';

    public const ESTADO_APROBADA = 'APROBADA';

    public const ESTADO_RECHAZADA = 'RECHAZADA';

    public const ESTADO_ENTREGADA = 'ENTREGADA';

    /**
     * @var array<string, string>
     */
    public const ESTADOS = [
        self::ESTADO_EN_REVISION => 'En revisión',
        self::ESTADO_APROBADA => 'Aprobada',
        self::ESTADO_RECHAZADA => 'Rechazada',
        self::ESTADO_ENTREGADA => 'Entregada',
    ];

    /**
     * Estados que cuentan para el límite de lecturas y bloquean duplicados.
     *
     * @var array<int, string>
     */
    public const ESTADOS_ACTIVOS = [
        self::ESTADO_EN_REVISION,
        self::ESTADO_APROBADA,
    ];

    protected $fillable = [
        'lector_id',
        'libro_id',
        'ejemplar_id',
        'estado',
        'motivo_rechazo',
        'revisado_por_id',
        'revisada_en',
        'entregada_en',
        'lectura_id',
    ];

    protected function casts(): array
    {
        return [
            'revisada_en' => 'datetime',
            'entregada_en' => 'datetime',
        ];
    }

    public function lector(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'lector_id')->withTrashed();
    }

    public function libro(): BelongsTo
    {
        return $this->belongsTo(Libro::class, 'libro_id')->withTrashed();
    }

    public function ejemplar(): BelongsTo
    {
        return $this->belongsTo(Ejemplar::class, 'ejemplar_id')->withTrashed();
    }

    public function revisadoPor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'revisado_por_id')->withTrashed();
    }

    public function lectura(): BelongsTo
    {
        return $this->belongsTo(Lectura::class, 'lectura_id');
    }

    /**
     * Solicitudes pendientes de decisión del Bibliotecario.
     *
     * @param  Builder<SolicitudLectura>  $query
     * @return Builder<SolicitudLectura>
     */
    public function scopeEnRevision(Builder $query): Builder
    {
        return $query->where('estado', self::ESTADO_EN_REVISION);
    }

    /**
     * @param  Builder<SolicitudLectura>  $query
     * @return Builder<SolicitudLectura>
     */
    public function scopeAprobadas(Builder $query): Builder
    {
        return $query->where('estado', self::ESTADO_APROBADA);
    }

    /**
     * @param  Builder<SolicitudLectura>  $query
     * @return Builder<SolicitudLectura>
     */
    public function scopeRechazadas(Builder $query): Builder
    {
        return $query->where('estado', self::ESTADO_RECHAZADA);
    }

    /**
     * @param  Builder<SolicitudLectura>  $query
     * @return Builder<SolicitudLectura>
     */
    public function scopeEntregadas(Builder $query): Builder
    {
        return $query->where('estado', self::ESTADO_ENTREGADA);
    }

    /**
     * Solicitudes que todavía comprometen un cupo o un ejemplar.
     *
     * @param  Builder<SolicitudLectura>  $query
     * @return Builder<SolicitudLectura>
     */
    public function scopeActivas(Builder $query): Builder
    {
        return $query->whereIn('estado', self::ESTADOS_ACTIVOS);
    }

    public function estaActiva(): bool
    {
        return in_array($this->estado, self::ESTADOS_ACTIVOS, true);
    }

    public function estaEnRevision(): bool
    {
        return $this->estado === self::ESTADO_EN_REVISION;
    }

    public function estaAprobada(): bool
    {
        return $this->estado === self::ESTADO_APROBADA;
    }

    public function estaRechazada(): bool
    {
        return $this->estado === self::ESTADO_RECHAZADA;
    }

    public function estaEntregada(): bool
    {
        return $this->estado === self::ESTADO_ENTREGADA;
    }

    /**
     * Indica si el Bibliotecario todavía puede decidir sobre la solicitud.
     */
    public function puedeRevisarse(): bool
    {
        return $this->estaEnRevision();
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
