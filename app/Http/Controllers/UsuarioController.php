<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\ActualizarUsuarioRequest;
use App\Http\Requests\GuardarUsuarioRequest;
use App\Models\Rol;
use App\Models\Usuario;
use App\Services\ServicioUsuarios;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class UsuarioController extends Controller implements HasMiddleware
{
    /**
     * Defensa en profundidad: el mismo permiso del módulo usuarios declarado
     * en `routes/web.php`, aplicado también a nivel de controlador.
     *
     * @return array<int, Middleware|string>
     */
    public static function middleware(): array
    {
        return [
            new Middleware('verificar_permiso:gestionar_usuarios'),
        ];
    }

    public function __construct(private ServicioUsuarios $usuarios)
    {
    }

    /**
     * Muestra la lista general de usuarios.
     */
    public function listar(): View
    {
        $usuarios = Usuario::with('rol')->orderBy('id', 'desc')->paginate(15)->withQueryString();

        return view('usuarios.listar', compact('usuarios'));
    }

    /**
     * Muestra el formulario para crear un nuevo usuario.
     */
    public function crear(): View
    {
        $roles = Rol::hydrate(Cache::remember('roles.todos', 3600, fn (): array => Rol::orderBy('id')->get()->toArray()));
        $rolLector = $this->usuarios->rolLector();

        return view('usuarios.crear', compact('roles', 'rolLector'));
    }

    /**
     * Registra un nuevo usuario en la base de datos.
     */
    public function guardar(GuardarUsuarioRequest $request): RedirectResponse
    {
        $esSuperAdmin = auth()->user()->tieneRol('super_admin');
        $rolId = $this->usuarios->resolverRolId(
            $request->input('rol_id') !== null ? (int) $request->input('rol_id') : null,
            $esSuperAdmin
        );

        $this->usuarios->crearUsuario($request->validated(), $rolId);

        return redirect()->route('usuarios.listar')->with('success', 'Usuario registrado correctamente.');
    }

    /**
     * Muestra el formulario para editar un usuario existente.
     */
    public function editar(Usuario $usuario): View
    {
        $roles = Rol::hydrate(Cache::remember('roles.todos', 3600, fn (): array => Rol::orderBy('id')->get()->toArray()));

        return view('usuarios.editar', compact('usuario', 'roles'));
    }

    /**
     * Actualiza los datos del usuario especificado.
     */
    public function actualizar(ActualizarUsuarioRequest $request, Usuario $usuario): RedirectResponse
    {
        $esSuperAdmin = auth()->user()->tieneRol('super_admin');
        $rolId = $this->usuarios->resolverRolId(
            $request->input('rol_id') !== null ? (int) $request->input('rol_id') : null,
            $esSuperAdmin,
            $usuario->rol_id
        );

        $this->usuarios->actualizarUsuario(
            $usuario,
            $request->validated(),
            $rolId,
            $request->input('password')
        );

        return redirect()->route('usuarios.listar')->with('success', 'Usuario actualizado correctamente.');
    }

    /**
     * Elimina a un usuario de la base de datos.
     */
    public function eliminar(Usuario $usuario): RedirectResponse
    {
        $usuario->delete();

        return redirect()->route('usuarios.listar')->with('success', 'Usuario eliminado correctamente.');
    }
}
