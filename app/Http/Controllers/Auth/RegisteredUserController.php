<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegistrarUsuarioRequest;
use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Muestra la vista de registro.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Procesa la solicitud de registro.
     */
    public function store(RegistrarUsuarioRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $rolLector = Rol::firstOrCreate(
            ['nombre' => 'lector'],
            [
                'descripcion' => 'Usuario registrado para consulta de catálogo y lectura en sala.',
            ]
        );

        $usuario = Usuario::create([
            'primer_nombre' => $validated['primer_nombre'],
            'segundo_nombre' => $validated['segundo_nombre'],
            'primer_apellido' => $validated['primer_apellido'],
            'segundo_apellido' => $validated['segundo_apellido'],
            'cedula' => $validated['cedula'],
            'telefono' => $validated['telefono'] ?? null,
            'email' => $validated['email'],
            'password' => $validated['password'],
            'rol_id' => $rolLector->id,
        ]);

        event(new Registered($usuario));

        Auth::login($usuario);

        $request->session()->regenerate();

        return redirect(route('inicio', absolute: false));
    }
}
