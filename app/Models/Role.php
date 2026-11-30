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
        'name',
        'description',
    ];

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'role_id');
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

        return static::where('name', $name)->first();
    }

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'role_permissions');
    }
}
