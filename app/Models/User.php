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

    public const STATUS_ACTIVA = 'ACTIVA';
    public const STATUS_DESHABILITADA = 'DESHABILITADA';

    /** @var array<string, bool> */
    private array $permissionMemo = [];

    /**
     * Permisos retirados por sanciones vigentes del usuario como Lector.
     *
     * @var array<int, string>|null
     */
    private ?array $activeRestrictionMemo = null;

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

        $normalize = static fn (string $value): string => strtolower(str_replace([' ', '_', '-'], '', $value));

        $aliases = [
            'superadmin' => 'director',
            'director' => 'director',
            'admin' => 'bibliotecario',
            'bibliotecario' => 'bibliotecario',
            'lector' => 'lector',
        ];

        $userKey = $normalize($this->role->key ?? '');
        $userName = $normalize($this->role->name ?? '');

        foreach ($rolesToCheck as $role) {
            $targetRole = $normalize($role);
            $targetRole = $aliases[$targetRole] ?? $targetRole;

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
    public function hasPermission(string $permission, ?string $action = null): bool
    {
        if ($action === null) {
            $codes = array_merge([$permission], $this->legacyPermissionAliases($permission));
        } else {
            // Compatibilidad transitoria: acepta el código nuevo y el par legado.
            $codes = [$permission.'.'.$action, $this->legacyPermissionCode($permission, $action)];
        }

        foreach (array_unique($codes) as $code) {
            if ($this->hasPermissionCode($code)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Nombres legados que siguen existiendo en pruebas o instalaciones previas.
     *
     * @return array<int, string>
     */
    private function legacyPermissionAliases(string $code): array
    {
        $aliases = [
            'manage_users' => ['users'],
            'manage_user_roles' => ['roles'],
            'manage_role_permissions' => ['permissions'],
            'manage_books' => ['books', 'authors'],
            'manage_book_copies' => ['book_copies', 'locations', 'book_cases'],
            'manage_categories' => ['book_categories', 'book_collections'],
            'manage_readings' => ['transactions.read', 'transactions.create'],
            'manage_returns' => ['transactions.update', 'transactions.delete'],
            'register_donations' => ['donors'],
            'manage_incidents_sanctions' => ['fines'],
            'manage_sanction_rules' => ['sanction_rules'],
            'manage_reports' => ['reports'],
            'consult_history' => ['history'],
            'consult_catalog' => ['catalog.read'],
        ];

        if (! isset($aliases[$code])) {
            return [];
        }

        $legacy = [];

        foreach ($aliases[$code] as $prefix) {
            if (str_contains($prefix, '.')) {
                $legacy[] = $prefix;

                continue;
            }

            foreach (['read', 'create', 'update', 'delete'] as $action) {
                $legacy[] = $prefix.'.'.$action;
            }
        }

        return $legacy;
    }

    private function hasPermissionCode(string $code): bool
    {
        /** @var array<string, bool> $memo */
        $memo = $this->permissionMemo ?? [];

        if (array_key_exists($code, $memo)) {
            return $memo[$code];
        }

        if (! $this->role) {
            $memo[$code] = false;
            $this->permissionMemo = $memo;

            return false;
        }

        $this->loadMissing('role.permissions');

        $result = $this->role->permissions->contains('name', $code);

        if ($result === false) {
            $result = $this->role->permissions()
                ->where('name', $code)
                ->exists();
        }

        // Una sanción VIGENTE retira el permiso en tiempo de autorización
        // (RF-20); no se escriben columnas en `users`.
        if ($result && in_array($code, $this->activeRestrictions(), true)) {
            $result = false;
        }

        $memo[$code] = $result;
        $this->permissionMemo = $memo;

        return $result;
    }

    /**
     * Permisos que las sanciones `VIGENTE` del usuario retiran como Lector.
     *
     * Equivalente Eloquent de `v_active_restrictions`. Se memoiza por request
     * para no repetir la consulta en tablas, menús y servicios.
     *
     * @return array<int, string>
     */
    public function activeRestrictions(): array
    {
        if ($this->activeRestrictionMemo !== null) {
            return $this->activeRestrictionMemo;
        }

        $this->activeRestrictionMemo = Permission::query()
            ->join('sanction_permissions', 'sanction_permissions.permission_id', '=', 'permissions.id')
            ->join('sanctions', 'sanctions.id', '=', 'sanction_permissions.sanction_id')
            ->join('incidents', 'incidents.id', '=', 'sanctions.incident_id')
            ->where('incidents.reader_user_id', $this->getKey())
            ->where('sanctions.status', Sanction::STATUS_VIGENTE)
            ->distinct()
            ->orderBy('permissions.name')
            ->pluck('permissions.name')
            ->all();

        return $this->activeRestrictionMemo;
    }

    /**
     * Comprueba si una sanción vigente retira un permiso concreto.
     */
    public function hasActiveRestriction(string $permission): bool
    {
        return in_array($permission, $this->activeRestrictions(), true);
    }

    /**
     * Permisos efectivos del Lector: los de su rol menos las restricciones
     * vigentes. No incluye alias legados.
     *
     * @return array<int, string>
     */
    public function effectivePermissions(): array
    {
        $this->loadMissing('role.permissions');

        $rolePermissions = $this->role?->permissions->pluck('name')->all() ?? [];

        return array_values(array_diff($rolePermissions, $this->activeRestrictions()));
    }

    /**
     * Traduce una autorización legada `module.action` al código de 19 permisos.
     */
    private function legacyPermissionCode(string $module, string $action): string
    {
        $map = [
            'users' => 'manage_users',
            'roles' => 'manage_user_roles',
            'permissions' => 'manage_role_permissions',
            'authors' => 'manage_books',
            'books' => 'manage_books',
            'book_copies' => 'manage_book_copies',
            'book_categories' => 'manage_categories',
            'book_collections' => 'manage_categories',
            'fines' => 'manage_incidents_sanctions',
            'donors' => 'register_donations',
            'locations' => 'manage_book_copies',
            'book_cases' => 'manage_book_copies',
            'reports' => 'manage_reports',
            'history' => 'consult_history',
            'sanctions' => 'manage_incidents_sanctions',
            'sanction_rules' => 'manage_sanction_rules',
            'catalog' => 'consult_catalog',
            'transactions' => in_array($action, ['update', 'delete'], true) ? 'manage_returns' : 'manage_readings',
        ];

        return $map[$module] ?? $module.'.'.$action;
    }

    /**
     * Verifica si el usuario posee al menos uno de los permisos especificados.
     * Acepta strings 'module.action' o arrays ['module', 'action'].
     */
    public function hasAnyPermission(array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if (is_string($permission)) {
                if (str_contains($permission, '.')) {
                    [$module, $action] = explode('.', $permission, 2);
                    if ($this->hasPermission($module, $action)) {
                        return true;
                    }
                } elseif ($this->hasPermission($permission)) {
                    return true;
                }
            } elseif (is_array($permission) && $this->hasPermission($permission[0], $permission[1] ?? null)) {
                return true;
            }
        }

        return false;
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
