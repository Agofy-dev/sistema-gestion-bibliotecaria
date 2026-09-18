<?php

declare(strict_types=1);

namespace App\Http\Controllers\PhysicalInventory;

use App\Http\Controllers\Controller;
use App\Http\Requests\PhysicalInventory\StoreLocationRequest;
use App\Http\Requests\PhysicalInventory\UpdateLocationRequest;
use App\Models\Location;
use Illuminate\Http\RedirectResponse;
use App\Http\Requests\PhysicalInventory\IndexLocationRequest;
use Illuminate\View\View;
use Illuminate\Database\Eloquent\Builder;

class LocationController extends Controller
{
    // Read: getAll() -> Lista paginada de ubicaciones con búsqueda opcional (?search=...)
    public function index(IndexLocationRequest $request): View
    {
        $search = trim((string) $request->validated('search') ?? '');

        $locations = $this->filteredQuery($search)
            ->orderBy('id', 'desc')
            ->paginate(15)
            ->withQueryString();

        return view('locations.index', compact('locations', 'search'));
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

    // Read: getById($id) -> Detalle de la ubicación
    public function show(Location $location): View
    {
        return view('locations.show', compact('location'));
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

    /**
     * Construye la consulta base con filtro de búsqueda opcional.
     *
     * Usa LOWER() + LIKE escapando comodines para un comportamiento
     * insensible a mayúsculas idéntico en PostgreSQL y SQLite
     * (LIKE es sensible a mayúsculas en PostgreSQL).
     *
     * @return \Illuminate\Database\Eloquent\Builder<Location>
     */
    protected function filteredQuery(string $search): \Illuminate\Database\Eloquent\Builder
    {
        $query = Location::query();

        if ($search === '') {
            return $query;
        }

        $pattern = '%'.mb_strtolower(addcslashes($search, '%_\\'), 'UTF-8').'%';

        return $query->where(function (Builder $inner) use ($pattern): void {
            $inner->whereRaw("LOWER(name) LIKE ? ESCAPE '\\'", [$pattern])
                ->orWhereRaw("LOWER(code) LIKE ? ESCAPE '\\'", [$pattern]);
        });
    }
}
