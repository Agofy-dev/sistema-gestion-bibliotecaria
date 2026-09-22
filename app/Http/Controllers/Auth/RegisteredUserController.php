<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterUserRequest;
use App\Models\Role;
use App\Models\User;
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
    public function store(RegisterUserRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $lectorRole = Role::firstOrCreate(
            ['key' => 'lector'],
            [
                'name' => 'Lector (Usuario Normal)',
                'description' => 'Usuario registrado para consulta de catálogo y solicitudes de préstamo.',
                'status' => true,
            ]
        );

        $user = User::create([
            'name' => $validated['name'],
            'second_name' => $validated['second_name'],
            'last_name' => $validated['last_name'],
            'second_last_name' => $validated['second_last_name'],
            'cedula' => $validated['cedula'],
            'telefono' => $validated['telefono'] ?? null,
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role_id' => $lectorRole->id,
        ]);

        event(new Registered($user));

        Auth::login($user);

        $request->session()->regenerate();

        return redirect(route('dashboard', absolute: false));
    }
}
