<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CategoriaLibro extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'categorias_libro';

    protected $fillable = [
        'nombre',
        'descripcion',
    ];

    public function libros(): BelongsToMany
    {
        return $this->belongsToMany(Libro::class, 'libro_categoria', 'categoria_libro_id', 'libro_id');
    }
}
