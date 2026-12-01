<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class MiddlewareAdministrador
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = auth()->user();

        // Permite el acceso si el usuario es SuperAdmin o Admin
        if ($user && $user->hasRole(['super_admin', 'admin'])) {
            return $next($request);
        }

        return redirect()->route('dashboard')->with('error', 'Acceso Denegado. Se requieren permisos de administrador.');
    }
}
