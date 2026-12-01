<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\ActualizarRolRequest;
use App\Models\Permiso;
use App\Models\Rol;
use App\Services\ServicioUsuarios;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class RolController extends Controller
{
    public function __construct(private ServicioUsuarios $usuarios)
    {
    }

    /**
     * Lista los tres roles fijos con sus conteos.
     */
    public function listar(): View
    {
        $roles = Rol::withCount(['usuarios', 'permisos'])->orderBy('id')->paginate(15)->withQueryString();

        return view('roles.listar', compact('roles'));
    }

    /**
     * Edita la descripción y los permisos de un rol fijo.
     */
    public function editar(Rol $rol): View
    {
        $rol->load('permisos');

        $permisos = Permiso::orderBy('codigo')->get()->groupBy(function (Permiso $permiso): string {
            return match (true) {
                str_starts_with($permiso->codigo, 'consultar_'),
                $permiso->codigo === 'leer_en_sala' => 'Consulta y lectura',
                in_array($permiso->codigo, ['gestionar_lecturas', 'gestionar_devoluciones'], true) => 'Circulación',
                in_array($permiso->codigo, ['gestionar_libros', 'gestionar_ejemplares', 'gestionar_categorias'], true) => 'Acervo y catálogo',
                in_array($permiso->codigo, ['registrar_donaciones', 'decidir_donaciones'], true) => 'Donaciones',
                in_array($permiso->codigo, ['gestionar_usuarios', 'gestionar_roles_usuarios', 'gestionar_permisos_roles'], true) => 'Administración',
                in_array($permiso->codigo, ['gestionar_reportes', 'consultar_historial'], true) => 'Reportes e historial',
                default => 'Sanciones',
            };
        });

        return view('roles.editar', compact('rol', 'permisos'));
    }

    /**
     * Actualiza la descripción y sincroniza los permisos del rol.
     */
    public function actualizar(ActualizarRolRequest $request, Rol $rol): RedirectResponse
    {
        $datos = $request->validated();

        $rol->update([
            'descripcion' => $datos['descripcion'] ?? $rol->descripcion,
        ]);

        $this->usuarios->sincronizarPermisosRol($rol, $request->input('permisos', []));

        Cache::forget('roles.todos');
        Cache::forget('permisos.agrupados');

        return redirect()->route('roles.listar')->with('success', 'Rol actualizado correctamente.');
    }
}
