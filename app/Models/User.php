<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, LogsActivity, Notifiable, SoftDeletes;

    /** @var array<string, bool> */
    private array $permissionMemo = [];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['first_name', 'middle_name', 'first_surname', 'second_surname', 'email', 'role_id', 'suspended_until'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    /**
     * Atributos asignables de forma masiva.
     *
     * Los alias `name`, `second_name`, `last_name`, `second_last_name`,
     * `cedula` y `telefono` se conservan solo durante F1 para no romper las
     * vistas y requests existentes; F1-T6 los retira.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'first_name',
        'middle_name',
        'first_surname',
        'second_surname',
        'identification_number',
        'email',
        'password',
        'role_id',
        'suspended_until',
        // Alias transitorios (F1-T6 los elimina).
        'name',
        'second_name',
        'last_name',
        'second_last_name',
        'cedula',
        'telefono',
    ];

    /**
     * Relación con el Rol del usuario.
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class);
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    /**
     * Mutador para limpiar espacios y convertir el correo a minúsculas automáticamente.
     */
    protected function email(): Attribute
    {
        return Attribute::make(
            set: fn (string $value) => strtolower(trim($value)),
        );
    }

    /**
     * Accesor para obtener el nombre completo del usuario limpiando espacios sobrantes.
     */
    protected function fullName(): Attribute
    {
        return Attribute::make(
            get: fn () => trim(preg_replace('/\s+/', ' ', "{$this->first_name} {$this->middle_name} {$this->first_surname} {$this->second_surname}"))
        );
    }

    /**
     * Alias transitorios de los nombres antiguos (se retiran en F1-T6).
     */
    protected function name(): Attribute
    {
        return Attribute::make(
            get: fn (): ?string => $this->first_name,
            set: fn (?string $value): array => ['first_name' => $value],
        );
    }

    protected function secondName(): Attribute
    {
        return Attribute::make(
            get: fn (): ?string => $this->middle_name,
            set: fn (?string $value): array => ['middle_name' => $value],
        );
    }

    protected function lastName(): Attribute
    {
        return Attribute::make(
            get: fn (): ?string => $this->first_surname,
            set: fn (?string $value): array => ['first_surname' => $value],
        );
    }

    protected function secondLastName(): Attribute
    {
        return Attribute::make(
            get: fn (): ?string => $this->second_surname,
            set: fn (?string $value): array => ['second_surname' => $value],
        );
    }

    protected function cedula(): Attribute
    {
        return Attribute::make(
            get: fn (): ?string => $this->identification_number,
            set: fn (?string $value): array => ['identification_number' => $value],
        );
    }

    protected function telefono(): Attribute
    {
        return Attribute::make(
            get: fn (): ?string => null,
            set: fn (): array => [],
        );
    }

    /**
     * Verifica si el usuario posee un rol específico.
     * Soporta 'super_admin', 'superadmin', 'admin', 'lector', etc.
     */
    public function hasRole(string|array $roles): bool
    {
        if (! $this->role) {
            return false;
        }

        $rolesToCheck = is_array($roles) ? $roles : [$roles];

        $userKey = strtolower(str_replace([' ', '_', '-'], '', $this->role->key ?? ''));
        $userName = strtolower(str_replace([' ', '_', '-'], '', $this->role->name ?? ''));

        foreach ($rolesToCheck as $role) {
            $targetRole = strtolower(str_replace([' ', '_', '-'], '', $role));

            if ($userKey === $targetRole || $userName === $targetRole) {
                return true;
            }
        }

        return false;
    }

    /**
     * Verifica si el usuario posee un permiso específico por módulo y acción.
     * Memoiza por request para evitar N+1 en tablas y menús.
     */
    public function hasPermission(string $module, string $action): bool
    {
        $key = $module.'.'.$action;

        /** @var array<string, bool> $memo */
        $memo = $this->permissionMemo ?? [];

        if (array_key_exists($key, $memo)) {
            return $memo[$key];
        }

        if (! $this->role) {
            $memo[$key] = false;
            $this->permissionMemo = $memo;

            return false;
        }

        $this->loadMissing('role.permissions');

        $result = $this->role->permissions->contains(
            fn ($permission): bool => $permission->module === $module && $permission->action === $action
        );

        if ($result === false) {
            $result = $this->role->permissions()
                ->where('module', $module)
                ->where('action', $action)
                ->exists();
        }

        $memo[$key] = $result;
        $this->permissionMemo = $memo;

        return $result;
    }

    /**
     * Verifica si el usuario posee al menos uno de los permisos especificados.
     * Acepta strings 'module.action' o arrays ['module', 'action'].
     */
    public function hasAnyPermission(array $permissions): bool
    {
        return collect($permissions)->contains(function (string|array $permission): bool {
            if (is_string($permission)) {
                [$module, $action] = explode('.', $permission, 2);
                return $this->hasPermission($module, $action);
            }
            return $this->hasPermission($permission[0], $permission[1]);
        });
    }

    /**
     * Atributos que deben ser casteados.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'suspended_until' => 'datetime',
        ];
    }
}
