<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Role;
use App\Models\User;

class UserService
{
    public function lectorRole(): Role
    {
        return Role::firstOrCreate(
            ['nombre' => 'lector'],
            [
                'descripcion' => 'Usuario registrado para consulta de catálogo y lectura en sala.',
            ]
        );
    }

    public function resolveRoleId(?int $requestedRoleId, bool $isSuperAdmin, ?int $currentRoleId = null): int
    {
        if ($isSuperAdmin && $requestedRoleId !== null) {
            return $requestedRoleId;
        }

        if ($currentRoleId !== null) {
            return $currentRoleId;
        }

        return $this->lectorRole()->id;
    }

    /**
     * @param array<string, mixed> $validated
     */
    public function createUser(array $validated, int $roleId): User
    {
        return User::create([
            'primer_nombre' => $validated['primer_nombre'],
            'segundo_nombre' => $validated['segundo_nombre'] ?? '',
            'primer_apellido' => $validated['primer_apellido'],
            'segundo_apellido' => $validated['segundo_apellido'] ?? '',
            'cedula' => $validated['cedula'],
            'telefono' => $validated['telefono'] ?? null,
            'email' => $validated['email'],
            'password' => $validated['password'],
            'rol_id' => $roleId,
        ]);
    }

    /**
     * @param array<string, mixed> $validated
     */
    public function updateUser(User $user, array $validated, int $roleId, mixed $plainPassword = null): User
    {
        $data = [
            'primer_nombre' => $validated['primer_nombre'],
            'segundo_nombre' => $validated['segundo_nombre'] ?? '',
            'primer_apellido' => $validated['primer_apellido'],
            'segundo_apellido' => $validated['segundo_apellido'] ?? '',
            'cedula' => $validated['cedula'],
            'telefono' => $validated['telefono'] ?? null,
            'email' => $validated['email'],
            'rol_id' => $roleId,
        ];

        if ($plainPassword !== null && $plainPassword !== '') {
            $data['password'] = $plainPassword;
        }

        $user->update($data);

        return $user->refresh();
    }

    /**
     * @param array<int> $permissionIds
     */
    public function syncRolePermissions(Role $role, array $permissionIds): void
    {
        $role->permissions()->sync($permissionIds);
    }
}
