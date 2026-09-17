<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Fine;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class UserService
{
    public function farFuture(): Carbon
    {
        return Carbon::create(2099, 12, 31, 23, 59, 59);
    }

    public function lectorRole(): Role
    {
        return Role::firstOrCreate(
            ['key' => 'lector'],
            [
                'name' => 'Lector (Usuario Normal)',
                'description' => 'Usuario registrado para consulta de catálogo y solicitudes de préstamo.',
                'status' => true,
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
            'name' => $validated['name'],
            'second_name' => $validated['second_name'] ?? '',
            'last_name' => $validated['last_name'],
            'second_last_name' => $validated['second_last_name'] ?? '',
            'cedula' => $validated['cedula'],
            'telefono' => $validated['telefono'] ?? null,
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role_id' => $roleId,
        ]);
    }

    /**
     * @param array<string, mixed> $validated
     */
    public function updateUser(User $user, array $validated, int $roleId, mixed $plainPassword = null): User
    {
        $data = [
            'name' => $validated['name'],
            'second_name' => $validated['second_name'] ?? '',
            'last_name' => $validated['last_name'],
            'second_last_name' => $validated['second_last_name'] ?? '',
            'cedula' => $validated['cedula'],
            'telefono' => $validated['telefono'] ?? null,
            'email' => $validated['email'],
            'role_id' => $roleId,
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

    public function syncSuspension(User $user, Fine $fine): void
    {
        if ($fine->tipo === Fine::TYPE_TEMPORARY_SUSPENSION && $fine->status === Fine::STATUS_ACTIVE) {
            $newUntil = $fine->suspension_hasta;

            if ($newUntil === null && $fine->dias_suspension !== null) {
                $newUntil = now()->addDays((int) $fine->dias_suspension);
                $fine->update(['suspension_hasta' => $newUntil]);
            }

            if ($newUntil !== null) {
                $current = $user->suspended_until;
                if ($current === null || $newUntil->greaterThan($current)) {
                    $user->forceFill(['suspended_until' => $newUntil])->save();
                }
            }
        }

        if ($fine->tipo === Fine::TYPE_PERMANENT_SUSPENSION && $fine->status === Fine::STATUS_ACTIVE) {
            $user->forceFill(['suspended_until' => $this->farFuture()])->save();
        }
    }

    public function recalculateSuspension(User $user): void
    {
        $maxSuspension = Fine::where('user_id', $user->id)
            ->where('status', Fine::STATUS_ACTIVE)
            ->where(function (Builder $query): void {
                $query->where('tipo', Fine::TYPE_TEMPORARY_SUSPENSION)
                    ->orWhere('tipo', Fine::TYPE_PERMANENT_SUSPENSION);
            })
            ->whereNull('deleted_at')
            ->get()
            ->max(function (Fine $fine): mixed {
                if ($fine->tipo === Fine::TYPE_PERMANENT_SUSPENSION) {
                    return $this->farFuture();
                }

                return $fine->suspension_hasta ? Carbon::parse($fine->suspension_hasta) : null;
            });

        $user->forceFill(['suspended_until' => $maxSuspension])->save();
    }
}
