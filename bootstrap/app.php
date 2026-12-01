<?php

use App\Http\Middleware\MiddlewareAdministrador;
use App\Http\Middleware\VerificarPermiso;
use App\Http\Middleware\MiddlewarePermiso;
use App\Http\Middleware\CabecerasSeguridad;
use App\Http\Middleware\MiddlewareSuperAdministrador;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'administrador' => MiddlewareAdministrador::class,
            'super_administrador' => MiddlewareSuperAdministrador::class,
            'verificar_permiso' => VerificarPermiso::class,
            'permiso' => MiddlewarePermiso::class,
        ]);

        $middleware->append(CabecerasSeguridad::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
