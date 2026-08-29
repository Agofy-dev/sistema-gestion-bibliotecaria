<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class UserController extends Controller
{
    /**
     * Muestra la lista general de usuarios.
     */
    public function index(): View
    {
        $this->authorize('users', 'read');
        $users = User::with('role')->orderBy('id', 'desc')->get();

        return view('users.index', compact('users'));
    }

    /**
     * Verifica si el usuario actual tiene un permiso específico.
     */
    private function authorize(string $module, string $action): void
    {
        if (! auth()->user()->hasPermission($module, $action)) {
            abort(403, 'No tiene permisos para realizar esta acción.');
        }
    }

    /**
     * Muestra el formulario para crear un nuevo usuario.
     */
    public function create(): View
    {
        $this->authorize('users', 'create');
        $roles = Role::all();

        return view('users.create', compact('roles'));
    }

    /**
     * Registra un nuevo usuario en la base de datos.
     */
    public function store(StoreUserRequest $request): RedirectResponse
    {
        $this->authorize('users', 'create');
        // Si no es SuperAdmin, el rol asignado por defecto siempre será Lector
        if (! auth()->user()->hasRole('super_admin')) {
            $lectorRole = Role::firstOrCreate(
                ['key' => 'lector'],
                [
                    'name' => 'Lector (Usuario Normal)',
                    'description' => 'Usuario registrado para consulta de catálogo y solicitudes de préstamo.',
                    'status' => true,
                ]
            );
            $request->merge(['role_id' => $lectorRole->id]);
        }

        $validated = $request->validated();

        User::create([
            'name' => $validated['name'],
            'second_name' => $validated['second_name'] ?? '',
            'last_name' => $validated['last_name'],
            'second_last_name' => $validated['second_last_name'] ?? '',
            'cedula' => $validated['cedula'],
            'telefono' => $validated['telefono'] ?? null,
            'email' => $validated['email'],
            'password' => $validated['password'], // Hashed automáticamente por el cast del modelo User
            'role_id' => $request->role_id,
        ]);

        return redirect()->route('users.index')->with('success', 'Usuario registrado correctamente.');
    }

    /**
     * Muestra el formulario para editar un usuario existente.
     */
    public function edit(User $user): View
    {
        $this->authorize('users', 'update');
        $roles = Role::all();

        return view('users.edit', compact('user', 'roles'));
    }

    /**
     * Actualiza los datos del usuario especificado.
     */
    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $this->authorize('users', 'update');
        // Si no es SuperAdmin, se preserva el rol que ya tenía el usuario
        if (! auth()->user()->hasRole('super_admin')) {
            $request->merge(['role_id' => $user->role_id]);
        }

        $validated = $request->validated();

        $data = [
            'name' => $validated['name'],
            'second_name' => $validated['second_name'] ?? '',
            'last_name' => $validated['last_name'],
            'second_last_name' => $validated['second_last_name'] ?? '',
            'cedula' => $validated['cedula'],
            'telefono' => $validated['telefono'] ?? null,
            'email' => $validated['email'],
            'role_id' => $request->role_id,
        ];

        if ($request->filled('password')) {
            $data['password'] = $request->password;
        }

        $user->update($data);

        return redirect()->route('users.index')->with('success', 'Usuario actualizado correctamente.');
    }

    /**
     * Elimina a un usuario de la base de datos.
     */
    public function destroy(User $user): RedirectResponse
    {
        $this->authorize('users', 'delete');
        $user->delete();

        return redirect()->route('users.index')->with('success', 'Usuario eliminado correctamente.');
    }
}
