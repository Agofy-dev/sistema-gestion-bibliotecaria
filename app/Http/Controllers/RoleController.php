<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\UpdateRoleRequest;
use App\Models\Permission;
use App\Models\Role;
use App\Services\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class RoleController extends Controller
{
    public function __construct(private UserService $users)
    {
    }

    /**
     * Lista los tres roles fijos con sus conteos.
     */
    public function index(): View
    {
        $roles = Role::withCount(['users', 'permissions'])->orderBy('id')->paginate(15)->withQueryString();

        return view('roles.index', compact('roles'));
    }

    /**
     * Edita la descripción y los permisos de un rol fijo.
     */
    public function edit(Role $role): View
    {
        $role->load('permissions');

        $permissions = Permission::orderBy('name')->get()->groupBy(function (Permission $permission): string {
            return match (true) {
                str_starts_with($permission->name, 'consult_'),
                $permission->name === 'read_in_room' => 'Consulta y lectura',
                in_array($permission->name, ['manage_readings', 'manage_returns'], true) => 'Circulación',
                in_array($permission->name, ['manage_books', 'manage_book_copies', 'manage_categories'], true) => 'Acervo y catálogo',
                in_array($permission->name, ['register_donations', 'decide_donations'], true) => 'Donaciones',
                in_array($permission->name, ['manage_users', 'manage_user_roles', 'manage_role_permissions'], true) => 'Administración',
                in_array($permission->name, ['manage_reports', 'consult_history'], true) => 'Reportes e historial',
                default => 'Sanciones',
            };
        });

        return view('roles.edit', compact('role', 'permissions'));
    }

    /**
     * Actualiza la descripción y sincroniza los permisos del rol.
     */
    public function update(UpdateRoleRequest $request, Role $role): RedirectResponse
    {
        $validated = $request->validated();

        $role->update([
            'description' => $validated['description'] ?? $role->description,
        ]);

        $this->users->syncRolePermissions($role, $request->input('permissions', []));

        Cache::forget('roles.all');
        Cache::forget('permissions.grouped');

        return redirect()->route('roles.index')->with('success', 'Rol actualizado correctamente.');
    }
}
