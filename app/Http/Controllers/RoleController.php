<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreRoleRequest;
use App\Http\Requests\UpdateRoleRequest;
use App\Models\Permission;
use App\Models\Role;
use App\Services\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Support\Facades\Cache;

class RoleController extends Controller
{
    public function __construct(private UserService $users)
    {
    }
    /**
     * Muestra la lista general de roles con el conteo de usuarios y permisos.
     */
    public function index(): View
    {
        $roles = Role::withCount(['users', 'permissions'])->orderBy('id')->paginate(15)->withQueryString();

        return view('roles.index', compact('roles'));
    }

    /**
     * Muestra el formulario para crear un nuevo rol.
     */
    public function create(): View
    {
        $permissions = Permission::hydrate(Cache::remember('permissions.grouped', 3600, fn (): array => Permission::orderBy('module')->orderBy('action')->get()->toArray()))->groupBy('module');

        return view('roles.create', compact('permissions'));
    }

    /**
     * Registra un nuevo rol en la base de datos.
     */
    public function store(StoreRoleRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $role = Role::create([
            'key' => $validated['key'],
            'name' => $validated['name'],
            'description' => $validated['description'],
            'status' => $validated['status'] ?? true,
        ]);

        $this->users->syncRolePermissions($role, $request->input('permissions', []));

        Cache::forget('roles.all');
        Cache::forget('permissions.grouped');

        return redirect()->route('roles.index')->with('success', 'Rol creado correctamente.');
    }

    /**
     * Muestra el formulario para editar un rol existente.
     */
    public function edit(Role $role): View
    {
        $role->load('permissions');
        $permissions = Permission::hydrate(Cache::remember('permissions.grouped', 3600, fn (): array => Permission::orderBy('module')->orderBy('action')->get()->toArray()))->groupBy('module');

        return view('roles.edit', compact('role', 'permissions'));
    }

    /**
     * Actualiza los datos del rol especificado y sincroniza sus permisos.
     */
    public function update(UpdateRoleRequest $request, Role $role): RedirectResponse
    {
        $validated = $request->validated();

        $role->update([
            'key' => $validated['key'],
            'name' => $validated['name'],
            'description' => $validated['description'],
            'status' => $validated['status'] ?? $role->status,
        ]);

        $this->users->syncRolePermissions($role, $request->input('permissions', []));

        Cache::forget('roles.all');
        Cache::forget('permissions.grouped');

        return redirect()->route('roles.index')->with('success', 'Rol actualizado correctamente.');
    }

    /**
     * Elimina un rol de la base de datos (soft delete).
     */
    public function destroy(Role $role): RedirectResponse
    {
        if ($role->key === 'super_admin') {
            abort(403, 'No se puede eliminar el rol SuperAdmin.');
        }

        if ($role->users()->exists()) {
            return back()->with('error', 'No se puede eliminar un rol que tiene usuarios asignados.');
        }

        $role->delete();

        Cache::forget('roles.all');
        Cache::forget('permissions.grouped');

        return redirect()->route('roles.index')->with('success', 'Rol eliminado correctamente.');
    }
}
