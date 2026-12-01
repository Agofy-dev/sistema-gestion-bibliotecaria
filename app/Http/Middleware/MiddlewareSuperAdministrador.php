<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class MiddlewareSuperAdministrador
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = auth()->user();

        if ($user && $user->tieneRol('super_admin')) {
            return $next($request);
        }

        abort(403, 'No tiene permisos para acceder al Módulo de Roles y Permisos.');
    }
}
