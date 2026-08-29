<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePermissionRequest;
use App\Http\Requests\UpdatePermissionRequest;
use App\Models\Permission;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PermissionController extends Controller
{
    private function authorize(string $module, string $action): void
    {
        if (! auth()->user()->hasPermission($module, $action)) {
            abort(403, 'No tiene permisos para realizar esta acción.');
        }
    }

    /**
     * Muestra la lista general de permisos con el conteo de roles asociados.
     */
    public function index(): View
    {
        $this->authorize('permissions', 'read');
        $permissions = Permission::withCount('roles')
            ->orderBy('module')
            ->orderBy('action')
            ->get();

        return view('permissions.index', compact('permissions'));
    }

    /**
     * Muestra el formulario para crear un nuevo permiso.
     */
    public function create(): View
    {
        $this->authorize('permissions', 'create');

        return view('permissions.create');
    }

    /**
     * Registra un nuevo permiso en la base de datos.
     */
    public function store(StorePermissionRequest $request): RedirectResponse
    {
        $this->authorize('permissions', 'create');
        $validated = $request->validated();

        Permission::create([
            'name' => $validated['name'],
            'module' => $validated['module'],
            'action' => $validated['action'],
        ]);

        return redirect()->route('permissions.index')->with('success', 'Permiso creado correctamente.');
    }

    /**
     * Muestra el formulario para editar un permiso existente.
     */
    public function edit(Permission $permission): View
    {
        $this->authorize('permissions', 'update');

        return view('permissions.edit', compact('permission'));
    }

    /**
     * Actualiza los datos del permiso especificado.
     */
    public function update(UpdatePermissionRequest $request, Permission $permission): RedirectResponse
    {
        $this->authorize('permissions', 'update');
        $validated = $request->validated();

        $permission->update([
            'name' => $validated['name'],
            'module' => $validated['module'],
            'action' => $validated['action'],
        ]);

        return redirect()->route('permissions.index')->with('success', 'Permiso actualizado correctamente.');
    }

    /**
     * Elimina un permiso de la base de datos (soft delete).
     */
    public function destroy(Permission $permission): RedirectResponse
    {
        $this->authorize('permissions', 'delete');
        $permission->delete();

        return redirect()->route('permissions.index')->with('success', 'Permiso eliminado correctamente.');
    }
}
