<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Libro extends Model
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

    public function autores(): BelongsToMany
    {
        return $this->belongsToMany(Autor::class, 'autor_libro', 'libro_id', 'autor_id');
    }

    public function categorias(): BelongsToMany
    {
        return $this->belongsToMany(CategoriaLibro::class, 'libro_categoria', 'libro_id', 'categoria_libro_id');
    }

    public function colecciones(): BelongsToMany
    {
        return $this->belongsToMany(ColeccionLibro::class, 'libro_coleccion', 'libro_id', 'coleccion_libro_id')->withTrashed();
    }

    public function ejemplares(): HasMany
    {
        return $this->hasMany(Ejemplar::class, 'libro_id');
    }
}
