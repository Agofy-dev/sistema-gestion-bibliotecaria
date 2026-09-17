<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class TransactionDetail extends Model
{
    use HasFactory, SoftDeletes;

    public const STATUS_PRESTADO = 'prestado';
    public const STATUS_DEVUELTO = 'devuelto';
    public const STATUS_DANADO = 'dañado';
    public const STATUS_PERDIDO = 'perdido';

    protected $fillable = [
        'transaction_id',
        'book_copy_id',
        'status',
    ];

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    public function bookCopy(): BelongsTo
    {
        return $this->belongsTo(BookCopy::class, 'book_copy_id')->withTrashed();
    }
}
