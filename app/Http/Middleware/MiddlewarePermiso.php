<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class MiddlewarePermiso
{
    /**
     * Handle an incoming request.
     *
     * Verifica que el usuario tenga al menos uno de los permisos especificados.
     * Formato: 'módulo.acción' (ej: 'usuarios.leer', 'autores.crear')
     */
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = auth()->user();

        if (! $user || ! $user->tieneAlgunPermiso($permissions)) {
            abort(403, 'No tiene permisos para realizar esta acción.');
        }

        return $next($request);
    }
}
