<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Permission extends Model
{
    use HasFactory;

    protected $table = 'permisos';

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

    /**
     * Etiquetas en español para la UI.
     *
     * El código `codigo` sigue siendo el identificador canónico del RF y no se
     * muestra en pantalla; las vistas usan `label()`.
     *
     * @var array<string, string>
     */
    public const LABELS = [
        'consult_catalog' => 'Consultar catálogo',
        'consult_availability' => 'Consultar disponibilidad',
        'consult_institutional_info' => 'Consultar información institucional',
        'consult_own_status' => 'Consultar estado propio',
        'read_in_room' => 'Lectura en sala',
        'manage_readings' => 'Gestionar lecturas',
        'manage_returns' => 'Gestionar devoluciones',
        'manage_books' => 'Gestionar obras y autores',
        'manage_book_copies' => 'Gestionar ejemplares',
        'manage_categories' => 'Gestionar categorías y colecciones',
        'register_donations' => 'Registrar donaciones',
        'decide_donations' => 'Decidir donaciones',
        'manage_users' => 'Gestionar usuarios',
        'manage_user_roles' => 'Gestionar roles',
        'manage_role_permissions' => 'Gestionar permisos',
        'manage_reports' => 'Gestionar reportes',
        'consult_history' => 'Consultar historial',
        'manage_incidents_sanctions' => 'Gestionar incidencias y sanciones',
        'manage_sanction_rules' => 'Administrar reglas de sanción',
    ];

    protected $fillable = [
        'codigo',
        'descripcion',
    ];

    public function label(): string
    {
        return self::LABELS[$this->codigo] ?? $this->descripcion ?? $this->codigo;
    }

    public function isLectorPermission(): bool
    {
        return in_array($this->codigo, self::LECTOR_PERMISSIONS, true);
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'rol_permiso', 'permiso_id', 'rol_id');
    }
}
