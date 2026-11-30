<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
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

    protected $table = 'usuarios';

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
            ->logOnly(['primer_nombre', 'segundo_nombre', 'primer_apellido', 'segundo_apellido', 'email', 'rol_id'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    /**
     * Atributos asignables de forma masiva.
     *
     * Los alias `name`, `second_name`, `last_name`, `second_last_name`,
     * `rol_id` y `telefono` se conservan solo durante F1 para no romper el
     * scaffold de Breeze (`Auth/RegisteredUserController`), que queda fuera
     * del alcance de esta fase; F3 los retira.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'primer_nombre',
        'segundo_nombre',
        'primer_apellido',
        'segundo_apellido',
        'cedula',
        'email',
        'password',
        'rol_id',
        // Alias transitorios de Breeze (F3 los elimina).
        'name',
        'second_name',
        'last_name',
        'second_last_name',
        'role_id',
        'telefono',
    ];

    /**
     * Relación con el Rol del usuario.
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'rol_id');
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
            get: fn () => trim(preg_replace('/\s+/', ' ', "{$this->primer_nombre} {$this->segundo_nombre} {$this->primer_apellido} {$this->segundo_apellido}"))
        );
    }

    /**
     * Alias transitorios de los nombres antiguos (F3 los retira).
     */
    protected function name(): Attribute
    {
        return Attribute::make(
            get: fn (): ?string => $this->primer_nombre,
            set: fn (?string $value): array => ['primer_nombre' => $value],
        );
    }

    protected function secondName(): Attribute
    {
        return Attribute::make(
            get: fn (): ?string => $this->segundo_nombre,
            set: fn (?string $value): array => ['segundo_nombre' => $value],
        );
    }

    protected function lastName(): Attribute
    {
        return Attribute::make(
            get: fn (): ?string => $this->primer_apellido,
            set: fn (?string $value): array => ['primer_apellido' => $value],
        );
    }

    protected function secondLastName(): Attribute
    {
        return Attribute::make(
            get: fn (): ?string => $this->segundo_apellido,
            set: fn (?string $value): array => ['segundo_apellido' => $value],
        );
    }

    protected function roleId(): Attribute
    {
        return Attribute::make(
            get: fn (): ?int => $this->rol_id,
            set: fn (int|string|null $value): array => ['rol_id' => $value],
        );
    }

    /**
     * Alias de `estado` para `Auth/LoginRequest` (Breeze queda fuera de F1).
     */
    protected function status(): Attribute
    {
        return Attribute::make(
            get: fn (): ?string => $this->estado,
            set: fn (?string $value): array => ['estado' => $value],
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
        $userName = $normalize($this->role->nombre ?? '');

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
            'manage_book_copies' => ['book_copies'],
            'manage_categories' => ['book_categories', 'book_collections'],
            'register_donations' => ['donors'],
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

        $result = $this->role->permissions->contains('codigo', $code);

        if ($result === false) {
            $result = $this->role->permissions()
                ->where('codigo', $code)
                ->exists();
        }

        // Una sanción VIGENTE retira el permiso en tiempo de autorización
        // (RF-20); no se escriben columnas en `usuarios`.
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
     * Equivalente Eloquent de `v_restricciones_activas`. Se memoiza por
     * request para no repetir la consulta en tablas, menús y servicios.
     *
     * @return array<int, string>
     */
    public function activeRestrictions(): array
    {
        if ($this->activeRestrictionMemo !== null) {
            return $this->activeRestrictionMemo;
        }

        $this->activeRestrictionMemo = Permission::query()
            ->join('sancion_permiso', 'sancion_permiso.permiso_id', '=', 'permisos.id')
            ->join('sanciones', 'sanciones.id', '=', 'sancion_permiso.sancion_id')
            ->join('incidencias', 'incidencias.id', '=', 'sanciones.incidencia_id')
            ->where('incidencias.lector_id', $this->getKey())
            ->where('sanciones.estado', Sanction::STATUS_VIGENTE)
            ->distinct()
            ->orderBy('permisos.codigo')
            ->pluck('permisos.codigo')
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

        $rolePermissions = $this->role?->permissions->pluck('codigo')->all() ?? [];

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
            'donors' => 'register_donations',
            'reports' => 'manage_reports',
            'history' => 'consult_history',
            'sanctions' => 'manage_incidents_sanctions',
            'sanction_rules' => 'manage_sanction_rules',
            'catalog' => 'consult_catalog',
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
        ];
    }
}
