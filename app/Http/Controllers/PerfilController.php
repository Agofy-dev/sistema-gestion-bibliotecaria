<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\ActualizarPerfilRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class PerfilController extends Controller
{
    /**
     * Muestra el formulario del perfil del usuario autenticado.
     */
    public function editar(Request $request): View
    {
        return view('perfil.editar', [
            'usuario' => $request->user(),
        ]);
    }

    /**
     * Actualiza la información del perfil.
     */
    public function actualizar(ActualizarPerfilRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('perfil.editar')->with('success', 'Información actualizada satisfactoriamente.');
    }

    /**
     * Elimina la cuenta del usuario autenticado.
     */
    public function eliminar(Request $request): RedirectResponse
    {
        $request->validateWithBag('eliminacionUsuario', [
            'password' => ['required', 'current_password'],
        ]);

        $usuario = $request->user();

        Auth::logout();

        $usuario->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
