<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Donante extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'donantes';

    public const TIPO_PERSONA_NATURAL = 'PERSONA_NATURAL';
    public const TIPO_PERSONA_JURIDICA = 'PERSONA_JURIDICA';

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'tipo_donante',
        'nombre',
        'telefono',
        'correo',
    ];

    /**
     * @return array<string, string>
     */
    public static function tipos(): array
    {
        return [
            self::TIPO_PERSONA_NATURAL => 'Persona natural',
            self::TIPO_PERSONA_JURIDICA => 'Persona jurídica',
        ];
    }

    /**
     * @param Builder<Donante> $query
     * @return Builder<Donante>
     */
    public function scopePorTipo(Builder $query, ?string $tipo): Builder
    {
        if ($tipo === null || $tipo === '') {
            return $query;
        }

        return $query->where('tipo_donante', $tipo);
    }

    /**
     * @param Builder<Donante> $query
     * @return Builder<Donante>
     */
    public function scopeBuscar(Builder $query, ?string $busqueda): Builder
    {
        if ($busqueda === null || trim($busqueda) === '') {
            return $query;
        }

        $patron = '%'.mb_strtolower(addcslashes(trim($busqueda), '%_\\'), 'UTF-8').'%';

        return $query->where(function (Builder $inner) use ($patron): void {
            $inner->whereRaw("LOWER(nombre) LIKE ? ESCAPE '\\'", [$patron])
                ->orWhereRaw("LOWER(COALESCE(correo, '')) LIKE ? ESCAPE '\\'", [$patron])
                ->orWhereRaw("LOWER(COALESCE(telefono, '')) LIKE ? ESCAPE '\\'", [$patron]);
        });
    }

    public function donaciones(): HasMany
    {
        return $this->hasMany(Donacion::class, 'donante_id');
    }
}
