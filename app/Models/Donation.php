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
        'donor_id',
        'registered_by_user_id',
        'donation_type',
        'received_at',
        'description',
        'observations',
        'amount',
        'currency',
        'status',
        'decided_by_user_id',
        'decided_at',
        'decision_observations',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'received_at' => 'datetime',
            'decided_at' => 'datetime',
            'amount' => 'decimal:2',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'donation_type',
                'description',
                'amount',
                'currency',
                'status',
                'decided_by_user_id',
                'decided_at',
                'decision_observations',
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
        return self::types()[$this->donation_type] ?? $this->donation_type;
    }

    public function statusLabel(): string
    {
        return self::statuses()[$this->status] ?? $this->status;
    }

    public function currencyLabel(): ?string
    {
        if ($this->currency === null) {
            return null;
        }

        return self::currencies()[$this->currency] ?? $this->currency;
    }

    public function isReceived(): bool
    {
        return $this->status === self::STATUS_RECIBIDA;
    }

    public function isAccepted(): bool
    {
        return $this->status === self::STATUS_ACEPTADA;
    }

    public function isRejected(): bool
    {
        return $this->status === self::STATUS_RECHAZADA;
    }

    public function isMonetary(): bool
    {
        return $this->donation_type === self::TYPE_MONETARIA;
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

        return $query->where('status', $status);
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
            ->where('donation_type', self::TYPE_BIBLIOGRAFICA)
            ->where('status', self::STATUS_ACEPTADA);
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

        return $query->where('donation_type', $type);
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
            $inner->whereRaw("LOWER(description) LIKE ? ESCAPE '\\'", [$pattern])
                ->orWhereHas('donor', function (Builder $donorQuery) use ($pattern): void {
                    $donorQuery->whereRaw("LOWER(name) LIKE ? ESCAPE '\\'", [$pattern]);
                });
        });
    }

    public function donor(): BelongsTo
    {
        return $this->belongsTo(Donor::class)->withTrashed();
    }

    public function registeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registered_by_user_id')->withTrashed();
    }

    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by_user_id')->withTrashed();
    }

    public function bookCopies(): HasMany
    {
        return $this->hasMany(BookCopy::class);
    }
}
