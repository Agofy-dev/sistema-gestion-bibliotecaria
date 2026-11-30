<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Book extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'libros';

    protected $fillable = [
        'titulo',
        'edicion',
        'ciudad_publicacion',
        'editorial',
        'anio_publicacion',
        'numero_paginas',
        'volumen',
        'isbn',
        'observaciones',
        'codigo_dewey_cutter',
        'imagen_portada',
    ];

    protected function casts(): array
    {
        return [
            'anio_publicacion' => 'integer',
            'numero_paginas' => 'integer',
        ];
    }

    public function authors(): BelongsToMany
    {
        return $this->belongsToMany(Author::class, 'autor_libro', 'libro_id', 'autor_id');
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(BookCategory::class, 'libro_categoria', 'libro_id', 'categoria_libro_id');
    }

    public function collections(): BelongsToMany
    {
        return $this->belongsToMany(BookCollection::class, 'libro_coleccion', 'libro_id', 'coleccion_libro_id')->withTrashed();
    }

    public function copies(): HasMany
    {
        return $this->hasMany(BookCopy::class, 'libro_id');
    }
}
