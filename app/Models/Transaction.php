<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Builder;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Transaction extends Model
{
    use HasFactory, LogsActivity, SoftDeletes;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['code', 'type', 'status'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public const TYPE_PRESTAMO = 'prestamo';
    public const TYPE_RESERVA = 'reserva';
    public const TYPE_DONACION = 'donacion';

    public const STATUS_ACTIVA = 'activa';
    public const STATUS_COMPLETADA = 'completada';
    public const STATUS_CANCELADA = 'cancelada';
    public const STATUS_VENCIDA = 'vencida';

    protected $fillable = [
        'user_id',
        'donor_id',
        'type',
        'code',
        'status',
        'reading_desk',
        'transaction_date',
        'due_date',
        'return_date',
    ];

    protected function casts(): array
    {
        return [
            'transaction_date' => 'datetime',
            'due_date' => 'datetime',
            'return_date' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function donor(): BelongsTo
    {
        return $this->belongsTo(Donor::class)->withTrashed();
    }

    public function details(): HasMany
    {
        return $this->hasMany(TransactionDetail::class);
    }

    /**
     * Scope para búsqueda en código y usuario (nombre/email) con ilike de PostgreSQL.
     * Portable a SQLite en tests usando LOWER() + LIKE con ESCAPE.
     */
    public function scopeSearch(Builder $query, ?string $search): Builder
    {
        if ($search === null || trim($search) === '') {
            return $query;
        }

        $pattern = '%'.mb_strtolower(addcslashes(trim($search), '%_\\'), 'UTF-8').'%';

        return $query->where(function (Builder $inner) use ($pattern): void {
            $inner->whereRaw("LOWER(code) LIKE ? ESCAPE '\\'", [$pattern])
                ->orWhereHas('user', function (Builder $userQuery) use ($pattern): void {
                    $userQuery->whereRaw("LOWER(first_name) LIKE ? ESCAPE '\\'", [$pattern])
                        ->orWhereRaw("LOWER(first_surname) LIKE ? ESCAPE '\\'", [$pattern])
                        ->orWhereRaw("LOWER(email) LIKE ? ESCAPE '\\'", [$pattern]);
                });
        });
    }

    public function scopeByType(Builder $query, ?string $type): Builder
    {
        if ($type === null || $type === '') {
            return $query;
        }

        return $query->where('type', $type);
    }

    public function scopeByStatus(Builder $query, ?string $status): Builder
    {
        if ($status === null || $status === '') {
            return $query;
        }

        return $query->where('status', $status);
    }

    public function scopeDateRange(Builder $query, ?string $from, ?string $to): Builder
    {
        if ($from !== null && $from !== '') {
            $query->whereDate('transaction_date', '>=', $from);
        }

        if ($to !== null && $to !== '') {
            $query->whereDate('transaction_date', '<=', $to);
        }

        return $query;
    }
}
