<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Permission;
use Illuminate\View\View;

class PermissionController extends Controller
{
    /**
     * Catálogo fijo de permisos (solo lectura).
     */
    public function index(): View
    {
        $permissions = Permission::with('roles')
            ->withCount('roles')
            ->orderBy('codigo')
            ->paginate(15)
            ->withQueryString();

        return view('permissions.index', compact('permissions'));
    }
}
