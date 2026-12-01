<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Support\Facades\Cache;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class UserController extends Controller implements HasMiddleware
{
    /**
     * Defensa en profundidad: los mismos permisos del módulo users
     * declarados en routes/web.php, aplicados también a nivel de
     * controlador (solo: limita cada permiso a sus métodos).
     *
     * @return array<int, Middleware|string>
     */
    public static function middleware(): array
    {
        return [
            new Middleware('verificar_permiso:users,read', only: ['index']),
            new Middleware('verificar_permiso:users,create', only: ['create', 'store']),
            new Middleware('verificar_permiso:users,update', only: ['edit', 'update']),
            new Middleware('verificar_permiso:users,delete', only: ['destroy']),
        ];
    }

    public function __construct(private UserService $users)
    {
    }
    /**
     * Muestra la lista general de usuarios.
     */
    public function index(): View
    {
        $users = User::with('role')->orderBy('id', 'desc')->paginate(15)->withQueryString();

        return view('users.index', compact('users'));
    }

    /**
     * Muestra el formulario para crear un nuevo usuario.
     */
    public function create(): View
    {
        $roles = Role::hydrate(Cache::remember('roles.todos', 3600, fn (): array => Role::orderBy('id')->get()->toArray()));
        $lectorRole = $this->users->lectorRole();

        return view('users.create', compact('roles', 'lectorRole'));
    }

    /**
     * Registra un nuevo usuario en la base de datos.
     */
    public function store(StoreUserRequest $request): RedirectResponse
    {
        $isSuperAdmin = auth()->user()->hasRole('super_admin');
        $roleId = $this->users->resolveRoleId(
            $request->input('rol_id') !== null ? (int) $request->input('rol_id') : null,
            $isSuperAdmin
        );

        $this->users->createUser($request->validated(), $roleId);

        return redirect()->route('users.index')->with('success', 'Usuario registrado correctamente.');
    }

    /**
     * Muestra el formulario para editar un usuario existente.
     */
    public function edit(User $user): View
    {
        $roles = Role::hydrate(Cache::remember('roles.todos', 3600, fn (): array => Role::orderBy('id')->get()->toArray()));

        return view('users.edit', compact('user', 'roles'));
    }

    /**
     * Actualiza los datos del usuario especificado.
     */
    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $isSuperAdmin = auth()->user()->hasRole('super_admin');
        $roleId = $this->users->resolveRoleId(
            $request->input('rol_id') !== null ? (int) $request->input('rol_id') : null,
            $isSuperAdmin,
            $user->rol_id
        );

        $this->users->updateUser(
            $user,
            $request->validated(),
            $roleId,
            $request->input('password')
        );

        return redirect()->route('users.index')->with('success', 'Usuario actualizado correctamente.');
    }

    /**
     * Elimina a un usuario de la base de datos.
     */
    public function destroy(User $user): RedirectResponse
    {
        $user->delete();

        return redirect()->route('users.index')->with('success', 'Usuario eliminado correctamente.');
    }
}
