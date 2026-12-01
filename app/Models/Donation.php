<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Donation extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 'donaciones';

    public const TYPE_BIBLIOGRAFICA = 'BIBLIOGRAFICA';
    public const TYPE_ARTICULOS = 'ARTICULOS';
    public const TYPE_MONETARIA = 'MONETARIA';

    public const STATUS_RECIBIDA = 'RECIBIDA';
    public const STATUS_ACEPTADA = 'ACEPTADA';
    public const STATUS_RECHAZADA = 'RECHAZADA';

    public const CURRENCY_BOLIVARES = 'BOLIVARES';
    public const CURRENCY_DOLARES = 'DOLARES';
    public const CURRENCY_EUROS = 'EUROS';

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'donante_id',
        'registrado_por_id',
        'tipo_donacion',
        'recibida_en',
        'descripcion',
        'observaciones',
        'monto',
        'moneda',
        'estado',
        'decidido_por_id',
        'decidida_en',
        'observaciones_decision',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'recibida_en' => 'datetime',
            'decidida_en' => 'datetime',
            'monto' => 'decimal:2',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'tipo_donacion',
                'descripcion',
                'monto',
                'moneda',
                'estado',
                'decidido_por_id',
                'decidida_en',
                'observaciones_decision',
            ])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    /**
     * @return array<string, string>
     */
    public static function types(): array
    {
        return [
            self::TYPE_BIBLIOGRAFICA => 'Bibliográfica',
            self::TYPE_ARTICULOS => 'Artículos',
            self::TYPE_MONETARIA => 'Monetaria',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function statuses(): array
    {
        return [
            self::STATUS_RECIBIDA => 'Recibida',
            self::STATUS_ACEPTADA => 'Aceptada',
            self::STATUS_RECHAZADA => 'Rechazada',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function currencies(): array
    {
        return [
            self::CURRENCY_BOLIVARES => 'Bolívares',
            self::CURRENCY_DOLARES => 'Dólares',
            self::CURRENCY_EUROS => 'Euros',
        ];
    }

    public function typeLabel(): string
    {
        return self::types()[$this->tipo_donacion] ?? $this->tipo_donacion;
    }

    public function statusLabel(): string
    {
        return self::statuses()[$this->estado] ?? $this->estado;
    }

    public function currencyLabel(): ?string
    {
        if ($this->moneda === null) {
            return null;
        }

        return self::currencies()[$this->moneda] ?? $this->moneda;
    }

    public function isReceived(): bool
    {
        return $this->estado === self::STATUS_RECIBIDA;
    }

    public function isAccepted(): bool
    {
        return $this->estado === self::STATUS_ACEPTADA;
    }

    public function isRejected(): bool
    {
        return $this->estado === self::STATUS_RECHAZADA;
    }

    public function isMonetary(): bool
    {
        return $this->tipo_donacion === self::TYPE_MONETARIA;
    }

    public function canBeDecided(): bool
    {
        return $this->isReceived();
    }

    /**
     * @param Builder<Donation> $query
     * @return Builder<Donation>
     */
    public function scopeByStatus(Builder $query, ?string $status): Builder
    {
        if ($status === null || $status === '') {
            return $query;
        }

        return $query->where('estado', $status);
    }

    /**
     * Donaciones que pueden originar ejemplares (RF-12).
     *
     * @param Builder<Donation> $query
     * @return Builder<Donation>
     */
    public function scopeAcceptedBibliographic(Builder $query): Builder
    {
        return $query
            ->where('tipo_donacion', self::TYPE_BIBLIOGRAFICA)
            ->where('estado', self::STATUS_ACEPTADA);
    }

    /**
     * @param Builder<Donation> $query
     * @return Builder<Donation>
     */
    public function scopeByType(Builder $query, ?string $type): Builder
    {
        if ($type === null || $type === '') {
            return $query;
        }

        return $query->where('tipo_donacion', $type);
    }

    /**
     * Busca por nombre del donante o descripción de la donación.
     *
     * @param Builder<Donation> $query
     * @return Builder<Donation>
     */
    public function scopeSearch(Builder $query, ?string $search): Builder
    {
        if ($search === null || trim($search) === '') {
            return $query;
        }

        $pattern = '%'.mb_strtolower(addcslashes(trim($search), '%_\\'), 'UTF-8').'%';

        return $query->where(function (Builder $inner) use ($pattern): void {
            $inner->whereRaw("LOWER(descripcion) LIKE ? ESCAPE '\\'", [$pattern])
                ->orWhereHas('donor', function (Builder $donorQuery) use ($pattern): void {
                    $donorQuery->whereRaw("LOWER(nombre) LIKE ? ESCAPE '\\'", [$pattern]);
                });
        });
    }

    public function donor(): BelongsTo
    {
        return $this->belongsTo(Donor::class, 'donante_id')->withTrashed();
    }

    public function registeredBy(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'registrado_por_id')->withTrashed();
    }

    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'decidido_por_id')->withTrashed();
    }

    public function bookCopies(): HasMany
    {
        return $this->hasMany(Ejemplar::class, 'donacion_id');
    }
}
