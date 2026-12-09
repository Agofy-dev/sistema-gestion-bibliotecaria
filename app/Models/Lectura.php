<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Lectura en sala (RN-01, RN-02, RN-03, Frente 5B).
 *
 * Una lectura vincula un lector con un único ejemplar y permanece abierta
 * mientras `finalizada_en` sea nula. `finalizada_en` es el cierre definitivo y
 * solo lo escribe la inspección física obligatoria (RN-04); los demás estados
 * se derivan de las columnas de pausa y devolución:
 *
 *   - ACTIVA: abierta, sin pausa ni devolución solicitada.
 *   - PAUSADA: `pausada_en` con motivo CONTINUARE_MANANA; el ejemplar queda
 *     reservado hasta `reserva_vence_en` (16:00 del siguiente día hábil).
 *   - DEVOLUCION_PENDIENTE: el lector pidió devolver (No quiero seguir / Lo
 *     terminé); el Bibliotecario confirma con la inspección.
 *   - FINALIZADA: `finalizada_en` no nulo.
 *
 * Las lecturas pausadas y pendientes siguen contando para el límite de tres
 * lecturas activas por lector porque `finalizada_en` sigue nulo.
 *
 * @property int $id
 * @property int $lector_id
 * @property int $ejemplar_id
 * @property int $registrado_por_id
 * @property \Illuminate\Support\Carbon $iniciada_en
 * @property \Illuminate\Support\Carbon|null $finalizada_en
 * @property Carbon|null $pausada_en
 * @property string|null $motivo_pausa
 * @property Carbon|null $reserva_vence_en
 * @property Carbon|null $devolucion_solicitada_en
 * @property-read Usuario $lector
 * @property-read Usuario $registradoPor
 * @property-read Ejemplar $ejemplar
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Inspeccion> $inspecciones
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Incidencia> $incidencias
 *
 * @method static Builder<Lectura> activas()
 * @method static Builder<Lectura> finalizadas()
 * @method static Builder<Lectura> pausadas()
 * @method static Builder<Lectura> conDevolucionPendiente()
 * @method static Builder<Lectura> reservasVencidas(?\Illuminate\Support\Carbon $ahora = null)
 */
class Lectura extends Model
{
    use HasFactory;

    protected $table = 'lecturas';

    public const MOTIVO_CONTINUARE_MANANA = 'CONTINUARE_MANANA';

    public const MOTIVO_NO_SEGUIR = 'NO_SEGUIR';

    public const MOTIVO_TERMINE = 'TERMINE';

    /**
     * Motivos admitidos al pausar o pedir la devolución de una lectura.
     *
     * @var array<string, string>
     */
    public const MOTIVOS = [
        self::MOTIVO_CONTINUARE_MANANA => 'Continuaré mañana',
        self::MOTIVO_NO_SEGUIR => 'No quiero seguir leyéndolo',
        self::MOTIVO_TERMINE => 'Lo terminé',
    ];

    public const ESTADO_ACTIVA = 'ACTIVA';

    public const ESTADO_PAUSADA = 'PAUSADA';

    public const ESTADO_DEVOLUCION_PENDIENTE = 'DEVOLUCION_PENDIENTE';

    public const ESTADO_FINALIZADA = 'FINALIZADA';

    /**
     * @var array<string, string>
     */
    public const ESTADOS = [
        self::ESTADO_ACTIVA => 'Activa',
        self::ESTADO_PAUSADA => 'Pausada',
        self::ESTADO_DEVOLUCION_PENDIENTE => 'Devolución pendiente',
        self::ESTADO_FINALIZADA => 'Finalizada',
    ];

    protected $fillable = [
        'lector_id',
        'ejemplar_id',
        'registrado_por_id',
        'iniciada_en',
        'finalizada_en',
        'pausada_en',
        'motivo_pausa',
        'reserva_vence_en',
        'devolucion_solicitada_en',
    ];

    protected function casts(): array
    {
        return [
            'iniciada_en' => 'datetime',
            'finalizada_en' => 'datetime',
            'pausada_en' => 'datetime',
            'reserva_vence_en' => 'datetime',
            'devolucion_solicitada_en' => 'datetime',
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

    /**
     * Lecturas pausadas a la espera de que el lector continúe.
     *
     * @param Builder<Lectura> $query
     * @return Builder<Lectura>
     */
    public function scopePausadas(Builder $query): Builder
    {
        return $query->whereNull('finalizada_en')->whereNotNull('pausada_en');
    }

    /**
     * Lecturas cuyo lector pidió la devolución y esperan la inspección.
     *
     * @param Builder<Lectura> $query
     * @return Builder<Lectura>
     */
    public function scopeConDevolucionPendiente(Builder $query): Builder
    {
        return $query->whereNull('finalizada_en')->whereNotNull('devolucion_solicitada_en');
    }

    /**
     * Filtra por el estado derivado (Frente 5C).
     *
     * `ACTIVA` exige que no haya pausa ni devolución solicitada; así el listado
     * distingue la lectura en curso de las pausadas y pendientes, que también
     * cuentan para el límite porque siguen sin `finalizada_en`.
     *
     * @param Builder<Lectura> $query
     * @return Builder<Lectura>
     */
    public function scopeConEstado(Builder $query, string $estado): Builder
    {
        return match ($estado) {
            self::ESTADO_ACTIVA => $query->whereNull('finalizada_en')
                ->whereNull('pausada_en')
                ->whereNull('devolucion_solicitada_en'),
            self::ESTADO_PAUSADA => $query->whereNull('finalizada_en')
                ->whereNotNull('pausada_en')
                ->whereNull('devolucion_solicitada_en'),
            self::ESTADO_DEVOLUCION_PENDIENTE => $query->whereNull('finalizada_en')
                ->whereNotNull('devolucion_solicitada_en'),
            self::ESTADO_FINALIZADA => $query->whereNotNull('finalizada_en'),
            default => $query,
        };
    }

    /**
     * Lecturas pausadas cuya reserva ya venció a la hora indicada.
     *
     * @param Builder<Lectura> $query
     * @return Builder<Lectura>
     */
    public function scopeReservasVencidas(Builder $query, ?Carbon $ahora = null): Builder
    {
        return $query->whereNull('finalizada_en')
            ->whereNotNull('reserva_vence_en')
            ->where('reserva_vence_en', '<=', $ahora ?? now());
    }

    public function estaActiva(): bool
    {
        return $this->finalizada_en === null;
    }

    /**
     * La lectura ya fue cerrada por la inspección física.
     */
    public function estaFinalizada(): bool
    {
        return $this->estado() === self::ESTADO_FINALIZADA;
    }

    /**
     * La lectura está pausada con reserva del ejemplar.
     */
    public function estaPausada(): bool
    {
        return $this->estado() === self::ESTADO_PAUSADA;
    }

    /**
     * El lector pidió devolver y el Bibliotecario aún no inspecciona.
     */
    public function enDevolucionPendiente(): bool
    {
        return $this->estado() === self::ESTADO_DEVOLUCION_PENDIENTE;
    }

    /**
     * La reserva de la pausa venció en el momento indicado (por defecto, ahora).
     *
     * Vence al alcanzar las 16:00 del siguiente día hábil: en ese instante ya
     * no puede reanudarse y la lectura debe devolverse.
     */
    public function reservaVencida(?Carbon $ahora = null): bool
    {
        if ($this->reserva_vence_en === null) {
            return false;
        }

        return ($ahora ?? now())->greaterThanOrEqualTo($this->reserva_vence_en);
    }

    /**
     * Estado derivado: FINALIZADA manda, luego la devolución pendiente, la
     * pausa y, por defecto, activa.
     */
    public function estado(): string
    {
        if ($this->finalizada_en !== null) {
            return self::ESTADO_FINALIZADA;
        }

        if ($this->devolucion_solicitada_en !== null) {
            return self::ESTADO_DEVOLUCION_PENDIENTE;
        }

        if ($this->pausada_en !== null) {
            return self::ESTADO_PAUSADA;
        }

        return self::ESTADO_ACTIVA;
    }

    public function etiquetaEstado(): string
    {
        $estado = $this->estado();

        return self::ESTADOS[$estado] ?? $estado;
    }

    /**
     * @return array<string, string>
     */
    public static function estados(): array
    {
        return self::ESTADOS;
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
