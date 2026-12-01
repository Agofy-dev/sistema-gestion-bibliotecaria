<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Role extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'nombre',
        'descripcion',
    ];

    /**
     * Compatibilidad transitoria con el scaffold de Breeze.
     *
     * `Auth/RegisteredUserController` usa `Role::firstOrCreate(['name' => ...,
     * 'description' => ...])` y queda fuera del alcance de F1; este puente
     * traduce las claves inglesas al esquema español hasta F3.
     *
     * @param array<string, mixed> $attributes
     * @param array<string, mixed> $values
     */
    public static function firstOrCreate(array $attributes = [], array $values = []): static
    {
        return static::query()->firstOrCreate(
            self::translateLegacyKeys($attributes),
            self::translateLegacyKeys($values),
        );
    }

    /**
     * @param array<string, mixed> $attributes
     * @return array<string, mixed>
     */
    private static function translateLegacyKeys(array $attributes): array
    {
        if (array_key_exists('name', $attributes)) {
            $attributes['nombre'] = $attributes['name'];
            unset($attributes['name']);
        }

        if (array_key_exists('description', $attributes)) {
            $attributes['descripcion'] = $attributes['description'];
            unset($attributes['description']);
        }

        return $attributes;
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'rol_id');
    }

    public static function byKey(string $key): ?self
    {
        $normalize = static fn (string $value): string => strtolower(str_replace([' ', '_', '-'], '', $value));

        $aliases = [
            'superadmin' => 'director',
            'director' => 'director',
            'admin' => 'bibliotecario',
            'bibliotecario' => 'bibliotecario',
            'lector' => 'lector',
        ];

        $normalized = $normalize($key);
        $name = $aliases[$normalized] ?? $normalized;

        return static::where('nombre', $name)->first();
    }

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'rol_permiso', 'rol_id', 'permiso_id');
    }
}
