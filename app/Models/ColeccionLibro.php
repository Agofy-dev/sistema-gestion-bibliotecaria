<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ColeccionLibro extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'colecciones_libro';

    protected $fillable = [
        'nombre',
        'descripcion',
        'tipo',
        'editorial',
        'anio',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'anio' => 'integer',
        ];
    }

    public function libros(): BelongsToMany
    {
        return $this->belongsToMany(Libro::class, 'libro_coleccion', 'coleccion_libro_id', 'libro_id');
    }
}
