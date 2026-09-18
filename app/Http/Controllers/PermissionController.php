<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StorePermissionRequest;
use App\Http\Requests\UpdatePermissionRequest;
use App\Models\Permission;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Support\Facades\Cache;

class PermissionController extends Controller
{
    /**
     * Muestra la lista general de permisos con el conteo de roles asociados.
     */
    public function index(): View
    {
        $permissions = Permission::with('roles')
            ->withCount('roles')
            ->orderBy('module')
            ->orderBy('action')
            ->paginate(15)
            ->withQueryString();

        return view('permissions.index', compact('permissions'));
    }

    /**
     * Muestra el formulario para crear un nuevo permiso.
     */
    public function create(): View
    {
        return view('permissions.create');
    }

    /**
     * Registra un nuevo permiso en la base de datos.
     */
    public function store(StorePermissionRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        Permission::create([
            'name' => $validated['name'],
            'module' => $validated['module'],
            'action' => $validated['action'],
        ]);

        Cache::forget('permissions.grouped');

        return redirect()->route('permissions.index')->with('success', 'Permiso creado correctamente.');
    }

    /**
     * Muestra el formulario para editar un permiso existente.
     */
    public function edit(Permission $permission): View
    {
        return view('permissions.edit', compact('permission'));
    }

    /**
     * Actualiza los datos del permiso especificado.
     */
    public function update(UpdatePermissionRequest $request, Permission $permission): RedirectResponse
    {
        $validated = $request->validated();

        $permission->update([
            'name' => $validated['name'],
            'module' => $validated['module'],
            'action' => $validated['action'],
        ]);

        Cache::forget('permissions.grouped');

        return redirect()->route('permissions.index')->with('success', 'Permiso actualizado correctamente.');
    }

    /**
     * Elimina un permiso de la base de datos (soft delete).
     */
    public function destroy(Permission $permission): RedirectResponse
    {
        if ($permission->roles()->exists()) {
            return back()->with('error', 'No se puede eliminar un permiso que está asignado a uno o más roles.');
        }

        $permission->delete();

        Cache::forget('permissions.grouped');

        return redirect()->route('permissions.index')->with('success', 'Permiso eliminado correctamente.');
    }
}
