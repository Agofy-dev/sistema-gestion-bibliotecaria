<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Rol;
use App\Models\Usuario;

class ServicioUsuarios
{
    /**
     * Devuelve el rol Lector, creándolo si la instalación aún no lo tiene.
     */
    public function rolLector(): Rol
    {
        return Rol::firstOrCreate(
            ['nombre' => 'lector'],
            [
                'descripcion' => 'Usuario registrado para consulta de catálogo y lectura en sala.',
            ]
        );
    }

    /**
     * Resuelve el rol que se asignará: solo un SuperAdmin puede elegir otro.
     */
    public function resolverRolId(?int $rolSolicitado, bool $esSuperAdmin, ?int $rolActual = null): int
    {
        if ($esSuperAdmin && $rolSolicitado !== null) {
            return $rolSolicitado;
        }

        if ($rolActual !== null) {
            return $rolActual;
        }

        return $this->rolLector()->id;
    }

    /**
     * @param array<string, mixed> $datos
     */
    public function crearUsuario(array $datos, int $rolId): Usuario
    {
        return Usuario::create([
            'primer_nombre' => $datos['primer_nombre'],
            'segundo_nombre' => $datos['segundo_nombre'] ?? '',
            'primer_apellido' => $datos['primer_apellido'],
            'segundo_apellido' => $datos['segundo_apellido'] ?? '',
            'cedula' => $datos['cedula'],
            'telefono' => $datos['telefono'] ?? null,
            'email' => $datos['email'],
            'password' => $datos['password'],
            'rol_id' => $rolId,
        ]);
    }

    /**
     * @param array<string, mixed> $datos
     */
    public function actualizarUsuario(Usuario $usuario, array $datos, int $rolId, mixed $contrasenaPlana = null): Usuario
    {
        $actualizacion = [
            'primer_nombre' => $datos['primer_nombre'],
            'segundo_nombre' => $datos['segundo_nombre'] ?? '',
            'primer_apellido' => $datos['primer_apellido'],
            'segundo_apellido' => $datos['segundo_apellido'] ?? '',
            'cedula' => $datos['cedula'],
            'telefono' => $datos['telefono'] ?? null,
            'email' => $datos['email'],
            'rol_id' => $rolId,
        ];

        if ($contrasenaPlana !== null && $contrasenaPlana !== '') {
            $actualizacion['password'] = $contrasenaPlana;
        }

        $usuario->update($actualizacion);

        return $usuario->refresh();
    }

    /**
     * @param array<int> $idsPermisos
     */
    public function sincronizarPermisosRol(Rol $rol, array $idsPermisos): void
    {
        $rol->permisos()->sync($idsPermisos);
    }
}
