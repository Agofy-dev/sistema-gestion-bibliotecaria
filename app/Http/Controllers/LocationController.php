<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreLocationRequest;
use App\Http\Requests\UpdateLocationRequest;
use App\Models\Location;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\View\View;

class LocationController extends Controller implements HasMiddleware
{
    /**
     * Middleware de protección usando el estándar moderno de Laravel (HasMiddleware).
     * Restringe el acceso completo al módulo si el usuario tiene rol de 'lector'.
     */
    public static function middleware(): array
    {
        return [
            function ($request, $next) {
                $user = auth()->user();

                if (! $user || $user->hasRole('lector')) {
                    abort(403, 'No tiene permisos para acceder al Módulo de Ubicaciones.');
                }

                return $next($request);
            },
        ];
    }

    // Read: getAll() -> Lista de ubicaciones bibliográficas
    public function index(): View
    {
        $locations = Location::all();

        return view('locations.index', compact('locations'));
    }

    // Formulario de creación
    public function create(): View
    {
        return view('locations.create');
    }

    // Create: create($datos) -> Guardar nueva ubicación
    public function store(StoreLocationRequest $request): RedirectResponse
    {
        Location::create($request->validated());

        return redirect()->route('locations.index')->with('success', 'Ubicación creada exitosamente.');
    }

    // Formulario de edición: getById($id)
    public function edit(Location $location): View
    {
        return view('locations.edit', ['location' => $location]);
    }

    // Update: update($id, $datos) -> Actualizar ubicación
    public function update(UpdateLocationRequest $request, Location $location): RedirectResponse
    {
        $location->update($request->validated());

        return redirect()->route('locations.index')->with('success', 'Ubicación actualizada correctamente.');
    }

    // Delete: delete($id) -> Eliminar ubicación (soft delete)
    public function destroy(Location $location): RedirectResponse
    {
        $location->delete();

        return redirect()->route('locations.index')->with('success', 'Ubicación eliminada correctamente.');
    }
}
