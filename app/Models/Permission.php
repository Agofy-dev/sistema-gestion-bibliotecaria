<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Permission extends Model
{
    use HasFactory;

    /**
     * Permisos de nivel Lector (RF-20, RF-21).
     *
     * Solo estos permisos pueden restringirse mediante una sanción: la sanción
     * afecta al Lector como sujeto de la operación, nunca a las facultades del
     * personal. Es la lista canónica que valida F5-T6 y aplica F5-T8.
     *
     * @var array<int, string>
     */
    public const LECTOR_PERMISSIONS = [
        'consult_catalog',
        'consult_availability',
        'consult_institutional_info',
        'consult_own_status',
        'read_in_room',
    ];

    protected $fillable = [
        'name',
        'description',
    ];

    public function isLectorPermission(): bool
    {
        return in_array($this->name, self::LECTOR_PERMISSIONS, true);
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'role_permissions');
    }
}
