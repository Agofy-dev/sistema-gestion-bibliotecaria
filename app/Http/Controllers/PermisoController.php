<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Permiso;
use Illuminate\View\View;

class PermisoController extends Controller
{
    /**
     * Catálogo fijo de permisos (solo lectura).
     */
    public function listar(): View
    {
        $permisos = Permiso::with('roles')
            ->withCount('roles')
            ->orderBy('codigo')
            ->paginate(15)
            ->withQueryString();

        return view('permisos.listar', compact('permisos'));
    }
}
