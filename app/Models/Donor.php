<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Donor extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'donantes';

    public const TYPE_PERSONA_NATURAL = 'PERSONA_NATURAL';
    public const TYPE_PERSONA_JURIDICA = 'PERSONA_JURIDICA';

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
    public static function types(): array
    {
        return [
            self::TYPE_PERSONA_NATURAL => 'Persona natural',
            self::TYPE_PERSONA_JURIDICA => 'Persona jurídica',
        ];
    }

    /**
     * @param Builder<Donor> $query
     * @return Builder<Donor>
     */
    public function scopeByType(Builder $query, ?string $type): Builder
    {
        if ($type === null || $type === '') {
            return $query;
        }

        return $query->where('tipo_donante', $type);
    }

    /**
     * @param Builder<Donor> $query
     * @return Builder<Donor>
     */
    public function scopeSearch(Builder $query, ?string $search): Builder
    {
        if ($search === null || trim($search) === '') {
            return $query;
        }

        $pattern = '%'.mb_strtolower(addcslashes(trim($search), '%_\\'), 'UTF-8').'%';

        return $query->where(function (Builder $inner) use ($pattern): void {
            $inner->whereRaw("LOWER(nombre) LIKE ? ESCAPE '\\'", [$pattern])
                ->orWhereRaw("LOWER(COALESCE(correo, '')) LIKE ? ESCAPE '\\'", [$pattern])
                ->orWhereRaw("LOWER(COALESCE(telefono, '')) LIKE ? ESCAPE '\\'", [$pattern]);
        });
    }

    public function donations(): HasMany
    {
        return $this->hasMany(Donation::class, 'donante_id');
    }
}
