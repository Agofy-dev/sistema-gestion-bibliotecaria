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

    public const TYPE_PERSONA_NATURAL = 'PERSONA_NATURAL';
    public const TYPE_PERSONA_JURIDICA = 'PERSONA_JURIDICA';

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'donor_type',
        'name',
        'phone',
        'email',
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

        return $query->where('donor_type', $type);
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
            $inner->whereRaw("LOWER(name) LIKE ? ESCAPE '\\'", [$pattern])
                ->orWhereRaw("LOWER(COALESCE(email, '')) LIKE ? ESCAPE '\\'", [$pattern])
                ->orWhereRaw("LOWER(COALESCE(phone, '')) LIKE ? ESCAPE '\\'", [$pattern]);
        });
    }

    public function donations(): HasMany
    {
        return $this->hasMany(Donation::class);
    }

    /**
     * Relación legada con la circulación; se retira en F4 al archivar
     * `transactions`.
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }
}
