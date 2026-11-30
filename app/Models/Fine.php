<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Fine extends Model
{
    use HasFactory, LogsActivity, SoftDeletes;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['tipo', 'status', 'monto'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public const TYPE_MONETARY = 'MONETARIA';
    public const TYPE_TEMPORARY_SUSPENSION = 'SUSPENSION_TEMPORAL';
    public const TYPE_PERMANENT_SUSPENSION = 'SUSPENSION_PERMANENTE';
    public const TYPES = [
        self::TYPE_MONETARY,
        self::TYPE_TEMPORARY_SUSPENSION,
        self::TYPE_PERMANENT_SUSPENSION,
    ];

    public const STATUS_PENDING = 'PENDIENTE';
    public const STATUS_PAID = 'PAGADA';
    public const STATUS_WAIVED = 'CONDONADA';
    public const STATUS_ACTIVE = 'ACTIVA';
    public const STATUS_FULFILLED = 'CUMPLIDA';
    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_PAID,
        self::STATUS_WAIVED,
        self::STATUS_ACTIVE,
        self::STATUS_FULFILLED,
    ];

    protected $fillable = [
        'user_id',
        'transaction_id',
        'transaction_detail_id',
        'book_copy_id',
        'tipo',
        'monto',
        'motivo',
        'dias_suspension',
        'suspension_hasta',
        'status',
        'fecha_pago',
        'created_by',
        'loan_id',
        'pagada',
    ];

    protected function casts(): array
    {
        return [
            'monto' => 'decimal:2',
            'dias_suspension' => 'integer',
            'suspension_hasta' => 'datetime',
            'fecha_pago' => 'datetime',
            'pagada' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class)->withTrashed();
    }

    public function transactionDetail(): BelongsTo
    {
        return $this->belongsTo(TransactionDetail::class, 'transaction_detail_id')->withTrashed();
    }

    public function bookCopy(): BelongsTo
    {
        return $this->belongsTo(BookCopy::class, 'book_copy_id')->withTrashed();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }

    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class)->withTrashed();
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    public function scopeMonetary(Builder $query): Builder
    {
        return $query->where('tipo', self::TYPE_MONETARY);
    }

    /**
     * Búsqueda por usuario (nombre/email), motivo y ejemplar (cota/barcode).
     * Portable a SQLite en tests usando LOWER() + LIKE con ESCAPE.
     */
    public function scopeSearch(Builder $query, ?string $search): Builder
    {
        if ($search === null || trim($search) === '') {
            return $query;
        }

        $pattern = '%'.mb_strtolower(addcslashes(trim($search), '%_\\'), 'UTF-8').'%';

        return $query->where(function (Builder $inner) use ($pattern): void {
            $inner->whereRaw("LOWER(motivo) LIKE ? ESCAPE '\\'", [$pattern])
                ->orWhereHas('user', function (Builder $userQuery) use ($pattern): void {
                    $userQuery->whereRaw("LOWER(first_name) LIKE ? ESCAPE '\\'", [$pattern])
                        ->orWhereRaw("LOWER(first_surname) LIKE ? ESCAPE '\\'", [$pattern])
                        ->orWhereRaw("LOWER(email) LIKE ? ESCAPE '\\'", [$pattern]);
                })
                ->orWhereHas('bookCopy', function (Builder $copyQuery) use ($pattern): void {
                    $copyQuery->whereRaw("LOWER(cota) LIKE ? ESCAPE '\\'", [$pattern])
                        ->orWhereRaw("LOWER(barcode) LIKE ? ESCAPE '\\'", [$pattern]);
                });
        });
    }

    public function scopeByTipo(Builder $query, ?string $tipo): Builder
    {
        if ($tipo === null || $tipo === '') {
            return $query;
        }

        return $query->where('tipo', $tipo);
    }

    public function scopeByStatus(Builder $query, ?string $status): Builder
    {
        if ($status === null || $status === '') {
            return $query;
        }

        return $query->where('status', $status);
    }
}
