<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRoleRequest;
use App\Http\Requests\UpdateRoleRequest;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RoleController extends Controller
{
    private function authorize(string $module, string $action): void
    {
        if (! auth()->user()->hasPermission($module, $action)) {
            abort(403, 'No tiene permisos para realizar esta acción.');
        }
    }

    /**
     * Muestra la lista general de roles con el conteo de usuarios y permisos.
     */
    public function index(): View
    {
        $this->authorize('roles', 'read');
        $roles = Role::withCount(['users', 'permissions'])->orderBy('id')->get();

        return view('roles.index', compact('roles'));
    }

    /**
     * Muestra el formulario para crear un nuevo rol.
     */
    public function create(): View
    {
        $this->authorize('roles', 'create');
        $permissions = Permission::orderBy('module')->orderBy('action')->get()->groupBy('module');

        return view('roles.create', compact('permissions'));
    }

    /**
     * Registra un nuevo rol en la base de datos.
     */
    public function store(StoreRoleRequest $request): RedirectResponse
    {
        $this->authorize('roles', 'create');
        $validated = $request->validated();

        $role = Role::create([
            'key' => $validated['key'],
            'name' => $validated['name'],
            'description' => $validated['description'],
            'status' => $validated['status'] ?? true,
        ]);

        $role->permissions()->sync($request->input('permissions', []));

        return redirect()->route('roles.index')->with('success', 'Rol creado correctamente.');
    }

    /**
     * Muestra el formulario para editar un rol existente.
     */
    public function edit(Role $role): View
    {
        $this->authorize('roles', 'update');
        $role->load('permissions');
        $permissions = Permission::orderBy('module')->orderBy('action')->get()->groupBy('module');

        return view('roles.edit', compact('role', 'permissions'));
    }

    /**
     * Actualiza los datos del rol especificado y sincroniza sus permisos.
     */
    public function update(UpdateRoleRequest $request, Role $role): RedirectResponse
    {
        $this->authorize('roles', 'update');
        $validated = $request->validated();

        $role->update([
            'key' => $validated['key'],
            'name' => $validated['name'],
            'description' => $validated['description'],
            'status' => $validated['status'] ?? $role->status,
        ]);

        $role->permissions()->sync($request->input('permissions', []));

        return redirect()->route('roles.index')->with('success', 'Rol actualizado correctamente.');
    }

    /**
     * Elimina un rol de la base de datos (soft delete).
     */
    public function destroy(Role $role): RedirectResponse
    {
        $this->authorize('roles', 'delete');
        if ($role->key === 'super_admin') {
            abort(403, 'No se puede eliminar el rol SuperAdmin.');
        }

        if ($role->users()->exists()) {
            return back()->with('error', 'No se puede eliminar un rol que tiene usuarios asignados.');
        }

        $role->delete();

        return redirect()->route('roles.index')->with('success', 'Rol eliminado correctamente.');
    }
}
