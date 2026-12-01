<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Permiso extends Model
{
    use HasFactory;

    protected $table = 'permisos';

    /**
     * Permisos de nivel Lector (RF-20, RF-21).
     *
     * Solo estos permisos pueden restringirse mediante una sanción: la sanción
     * afecta al Lector como sujeto de la operación, nunca a las facultades del
     * personal.
     *
     * @var array<int, string>
     */
    public const PERMISOS_LECTOR = [
        'consultar_catalogo',
        'consultar_disponibilidad',
        'consultar_informacion_institucional',
        'consultar_estado_propio',
        'leer_en_sala',
    ];

    /**
     * Etiquetas en español para la UI.
     *
     * El código `codigo` sigue siendo el identificador canónico del RF y no se
     * muestra en pantalla; las vistas usan `etiqueta()`.
     *
     * @var array<string, string>
     */
    public const ETIQUETAS = [
        'consultar_catalogo' => 'Consultar catálogo',
        'consultar_disponibilidad' => 'Consultar disponibilidad',
        'consultar_informacion_institucional' => 'Consultar información institucional',
        'consultar_estado_propio' => 'Consultar estado propio',
        'leer_en_sala' => 'Lectura en sala',
        'gestionar_lecturas' => 'Gestionar lecturas',
        'gestionar_devoluciones' => 'Gestionar devoluciones',
        'gestionar_libros' => 'Gestionar obras y autores',
        'gestionar_ejemplares' => 'Gestionar ejemplares',
        'gestionar_categorias' => 'Gestionar categorías y colecciones',
        'registrar_donaciones' => 'Registrar donaciones',
        'decidir_donaciones' => 'Decidir donaciones',
        'gestionar_usuarios' => 'Gestionar usuarios',
        'gestionar_roles_usuarios' => 'Gestionar roles',
        'gestionar_permisos_roles' => 'Gestionar permisos',
        'gestionar_reportes' => 'Gestionar reportes',
        'consultar_historial' => 'Consultar historial',
        'gestionar_incidencias_sanciones' => 'Gestionar incidencias y sanciones',
        'administrar_reglas_sancion' => 'Administrar reglas de sanción',
    ];

    protected $fillable = [
        'codigo',
        'descripcion',
    ];

    public function etiqueta(): string
    {
        return self::ETIQUETAS[$this->codigo] ?? $this->descripcion ?? $this->codigo;
    }

    public function esPermisoLector(): bool
    {
        return in_array($this->codigo, self::PERMISOS_LECTOR, true);
    }

    /**
     * Roles que tienen asignado el permiso.
     *
     * @return BelongsToMany<Rol, $this>
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Rol::class, 'rol_permiso', 'permiso_id', 'rol_id');
    }
}
