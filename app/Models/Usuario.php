<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\UsuarioFactory;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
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
class Usuario extends Authenticatable
{
    /** @use HasFactory<UsuarioFactory> */
    use HasFactory, LogsActivity, Notifiable, SoftDeletes;

    protected $table = 'usuarios';

    public const ESTADO_ACTIVA = 'ACTIVA';
    public const ESTADO_DESHABILITADA = 'DESHABILITADA';

    /** @var array<string, bool> */
    private array $memoPermisos = [];

    /**
     * Permisos retirados por sanciones vigentes del usuario como Lector.
     *
     * @var array<int, string>|null
     */
    private ?array $memoRestriccionesActivas = null;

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
     * Son las columnas reales del esquema español, incluido el teléfono de
     * contacto opcional (`telefono`).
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
        'telefono',
        'foto',
    ];

    /**
     * Relación con el Rol del usuario.
     */
    public function rol(): BelongsTo
    {
        return $this->belongsTo(Rol::class, 'rol_id');
    }

    /**
     * Lecturas en sala registradas por el usuario como lector.
     *
     * @return HasMany<Lectura, $this>
     */
    public function lecturas(): HasMany
    {
        return $this->hasMany(Lectura::class, 'lector_id');
    }

    /**
     * Sanciones aplicadas al usuario como lector.
     *
     * @return HasMany<Sancion, $this>
     */
    public function sanciones(): HasMany
    {
        return $this->hasMany(Sancion::class, 'lector_id');
    }

    /**
     * Incidencias registradas contra el usuario como lector.
     *
     * @return HasMany<Incidencia, $this>
     */
    public function incidencias(): HasMany
    {
        return $this->hasMany(Incidencia::class, 'lector_id');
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
    protected function nombreCompleto(): Attribute
    {
        return Attribute::make(
            get: fn () => trim(preg_replace('/\s+/', ' ', "{$this->primer_nombre} {$this->segundo_nombre} {$this->primer_apellido} {$this->segundo_apellido}"))
        );
    }

    /**
     * URL pública de la foto de perfil, o null si el usuario no tiene.
     *
     * Se construye con `asset()` para respetar el host de la petición actual;
     * el archivo se guarda en `storage/app/public/fotos`.
     */
    public function urlFoto(): ?string
    {
        return $this->foto ? asset('storage/'.$this->foto) : null;
    }

    /**
     * Iniciales del usuario para el círculo cuando no hay foto.
     */
    public function iniciales(): string
    {
        $iniciales = mb_substr((string) $this->primer_nombre, 0, 1)
            .mb_substr((string) $this->primer_apellido, 0, 1);

        return $iniciales !== '' ? mb_strtoupper($iniciales) : 'A';
    }

    /**
     * Verifica si el usuario posee un rol específico.
     * Soporta 'super_admin', 'superadmin', 'admin', 'lector', etc.
     */
    public function tieneRol(string|array $roles): bool
    {
        if (! $this->rol) {
            return false;
        }

        $rolesARevisar = is_array($roles) ? $roles : [$roles];

        $normalizar = static fn (string $valor): string => strtolower(str_replace([' ', '_', '-'], '', $valor));

        $alias = [
            'superadmin' => 'director',
            'director' => 'director',
            'admin' => 'bibliotecario',
            'bibliotecario' => 'bibliotecario',
            'lector' => 'lector',
        ];

        $nombreUsuario = $normalizar($this->rol->nombre ?? '');

        foreach ($rolesARevisar as $rol) {
            $rolObjetivo = $normalizar($rol);
            $rolObjetivo = $alias[$rolObjetivo] ?? $rolObjetivo;

            if ($nombreUsuario === $rolObjetivo) {
                return true;
            }
        }

        return false;
    }

    /**
     * Verifica si el usuario posee un permiso específico por módulo y acción.
     * Memoiza por request para evitar N+1 en tablas y menús.
     */
    public function tienePermiso(string $permiso, ?string $accion = null): bool
    {
        if ($accion === null) {
            $codigos = array_merge([$permiso], $this->aliasPermisosLegados($permiso));
        } else {
            // Compatibilidad transitoria: acepta el código canónico y el par módulo.acción.
            $codigos = [$permiso.'.'.$accion, $this->codigoPermisoLegado($permiso, $accion)];
        }

        foreach (array_unique($codigos) as $codigo) {
            if ($this->tieneCodigoPermiso($codigo)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Nombres de módulo que siguen existiendo en pruebas o instalaciones previas.
     *
     * @return array<int, string>
     */
    private function aliasPermisosLegados(string $codigo): array
    {
        $alias = [
            'gestionar_usuarios' => ['usuarios'],
            'gestionar_roles_usuarios' => ['roles'],
            'gestionar_permisos_roles' => ['permisos'],
            'gestionar_libros' => ['libros', 'autores'],
            'gestionar_ejemplares' => ['ejemplares'],
            'gestionar_categorias' => ['categorias_libro', 'colecciones_libro'],
            'registrar_donaciones' => ['donantes'],
            'administrar_reglas_sancion' => ['reglas_sancion'],
            'gestionar_reportes' => ['reportes'],
            'consultar_historial' => ['historial'],
            'consultar_catalogo' => ['catalogo.leer'],
        ];

        if (! isset($alias[$codigo])) {
            return [];
        }

        $legado = [];

        foreach ($alias[$codigo] as $prefijo) {
            if (str_contains($prefijo, '.')) {
                $legado[] = $prefijo;

                continue;
            }

            foreach (['leer', 'crear', 'actualizar', 'eliminar'] as $accion) {
                $legado[] = $prefijo.'.'.$accion;
            }
        }

        return $legado;
    }

    private function tieneCodigoPermiso(string $codigo): bool
    {
        /** @var array<string, bool> $memo */
        $memo = $this->memoPermisos ?? [];

        if (array_key_exists($codigo, $memo)) {
            return $memo[$codigo];
        }

        if (! $this->rol) {
            $memo[$codigo] = false;
            $this->memoPermisos = $memo;

            return false;
        }

        $this->loadMissing('rol.permisos');

        $resultado = $this->rol->permisos->contains('codigo', $codigo);

        if ($resultado === false) {
            $resultado = $this->rol->permisos()
                ->where('codigo', $codigo)
                ->exists();
        }

        // Una sanción VIGENTE retira el permiso en tiempo de autorización
        // (RF-20); no se escriben columnas en `usuarios`.
        if ($resultado && in_array($codigo, $this->restriccionesActivas(), true)) {
            $resultado = false;
        }

        $memo[$codigo] = $resultado;
        $this->memoPermisos = $memo;

        return $resultado;
    }

    /**
     * Permisos que las sanciones `VIGENTE` del usuario retiran como Lector.
     *
     * Equivalente Eloquent de `v_restricciones_activas`. Respeta `vence_en`:
     * una suspensión temporal cuya fecha ya pasó no restringe aunque el
     * comando diario `sanciones:expirar` todavía no la haya marcado CUMPLIDA.
     * Se memoiza por request para no repetir la consulta en tablas, menús y
     * servicios.
     *
     * @return array<int, string>
     */
    public function restriccionesActivas(): array
    {
        if ($this->memoRestriccionesActivas !== null) {
            return $this->memoRestriccionesActivas;
        }

        $this->memoRestriccionesActivas = Permiso::query()
            ->join('sancion_permiso', 'sancion_permiso.permiso_id', '=', 'permisos.id')
            ->join('sanciones', 'sanciones.id', '=', 'sancion_permiso.sancion_id')
            ->join('incidencias', 'incidencias.id', '=', 'sanciones.incidencia_id')
            ->where('incidencias.lector_id', $this->getKey())
            ->where('sanciones.estado', Sancion::ESTADO_VIGENTE)
            ->where(function (Builder $query): void {
                $query->whereNull('sanciones.vence_en')
                    ->orWhere('sanciones.vence_en', '>', now());
            })
            ->distinct()
            ->orderBy('permisos.codigo')
            ->pluck('permisos.codigo')
            ->all();

        return $this->memoRestriccionesActivas;
    }

    /**
     * Comprueba si una sanción vigente retira un permiso concreto.
     */
    public function tieneRestriccionActiva(string $permiso): bool
    {
        return in_array($permiso, $this->restriccionesActivas(), true);
    }

    /**
     * Permisos efectivos del Lector: los de su rol menos las restricciones
     * vigentes. No incluye alias legados.
     *
     * @return array<int, string>
     */
    public function permisosEfectivos(): array
    {
        $this->loadMissing('rol.permisos');

        $permisosRol = $this->rol?->permisos->pluck('codigo')->all() ?? [];

        return array_values(array_diff($permisosRol, $this->restriccionesActivas()));
    }

    /**
     * Traduce una autorización legada `módulo.acción` al código de 19 permisos.
     */
    private function codigoPermisoLegado(string $modulo, string $accion): string
    {
        $mapa = [
            'usuarios' => 'gestionar_usuarios',
            'roles' => 'gestionar_roles_usuarios',
            'permisos' => 'gestionar_permisos_roles',
            'autores' => 'gestionar_libros',
            'libros' => 'gestionar_libros',
            'ejemplares' => 'gestionar_ejemplares',
            'categorias_libro' => 'gestionar_categorias',
            'colecciones_libro' => 'gestionar_categorias',
            'donantes' => 'registrar_donaciones',
            'reportes' => 'gestionar_reportes',
            'historial' => 'consultar_historial',
            'sanciones' => 'gestionar_incidencias_sanciones',
            'reglas_sancion' => 'administrar_reglas_sancion',
            'catalogo' => 'consultar_catalogo',
        ];

        return $mapa[$modulo] ?? $modulo.'.'.$accion;
    }

    /**
     * Verifica si el usuario posee al menos uno de los permisos especificados.
     * Acepta strings 'módulo.acción' o arrays ['módulo', 'acción'].
     *
     * @param array<int, string|array<int, string>> $permisos
     */
    public function tieneAlgunPermiso(array $permisos): bool
    {
        foreach ($permisos as $permiso) {
            if (is_string($permiso)) {
                if (str_contains($permiso, '.')) {
                    [$modulo, $accion] = explode('.', $permiso, 2);
                    if ($this->tienePermiso($modulo, $accion)) {
                        return true;
                    }
                } elseif ($this->tienePermiso($permiso)) {
                    return true;
                }
            } elseif (is_array($permiso) && $this->tienePermiso($permiso[0], $permiso[1] ?? null)) {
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
