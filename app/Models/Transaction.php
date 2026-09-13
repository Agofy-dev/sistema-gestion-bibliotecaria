<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Transaction extends Model
{
    use HasFactory, SoftDeletes;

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
}
