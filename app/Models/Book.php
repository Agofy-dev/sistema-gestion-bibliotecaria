<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Book extends Model
{
    use HasFactory, SoftDeletes;

    public const STATUS_DISPONIBLE = 'disponible';
    public const STATUS_PRESTADO = 'prestado';
    public const STATUS_RESERVADO = 'reservado';
    public const STATUS_INACTIVO = 'inactivo';

    protected $fillable = [
        'book_collection_id',
        'titulo',
        'isbn',
        'descripcion',
        'imagen_portada',
        'stock',
        'estado',
    ];

    protected function casts(): array
    {
        return [
            'stock' => 'integer',
        ];
    }

    public function authors(): BelongsToMany
    {
        return $this->belongsToMany(Author::class);
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(BookCategory::class, 'book_category_book');
    }

    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class);
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    public function collection(): BelongsTo
    {
        return $this->belongsTo(BookCollection::class, 'book_collection_id')->withTrashed();
    }

    public function copies(): HasMany
    {
        return $this->hasMany(BookCopy::class);
    }
}
