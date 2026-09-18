<?php

declare(strict_types=1);

namespace App\Http\Controllers\PhysicalInventory;

use App\Http\Controllers\Controller;
use App\Http\Requests\PhysicalInventory\StoreDonorRequest;
use App\Http\Requests\PhysicalInventory\UpdateDonorRequest;
use App\Models\Donor;
use Illuminate\Http\RedirectResponse;
use App\Http\Requests\PhysicalInventory\IndexDonorRequest;
use Illuminate\View\View;
use Illuminate\Database\Eloquent\Builder;

class DonorController extends Controller
{
    // Read: getAll() -> Lista paginada de donantes con búsqueda opcional (?search=...)
    public function index(IndexDonorRequest $request): View
    {
        $search = trim((string) $request->validated('search') ?? '');

        $donors = $this->filteredQuery($search)
            ->orderBy('id', 'desc')
            ->paginate(15)
            ->withQueryString();

        return view('donors.index', compact('donors', 'search'));
    }

    // Formulario de creación
    public function create(): View
    {
        return view('donors.create');
    }

    // Create: create($datos) -> Guardar nuevo donante
    public function store(StoreDonorRequest $request): RedirectResponse
    {
        Donor::create($request->validated());

        return redirect()->route('donors.index')->with('success', 'Donante creado exitosamente.');
    }

    // Read: getById($id) -> Detalle del donante
    public function show(Donor $donor): View
    {
        return view('donors.show', compact('donor'));
    }

    // Formulario de edición: getById($id)
    public function edit(Donor $donor): View
    {
        return view('donors.edit', compact('donor'));
    }

    // Update: update($id, $datos) -> Actualizar donante
    public function update(UpdateDonorRequest $request, Donor $donor): RedirectResponse
    {
        $donor->update($request->validated());

        return redirect()->route('donors.index')->with('success', 'Donante actualizado correctamente.');
    }

    // Delete: delete($id) -> Eliminar donante (soft delete)
    public function destroy(Donor $donor): RedirectResponse
    {
        $donor->delete();

        return redirect()->route('donors.index')->with('success', 'Donante eliminado correctamente.');
    }

    /**
     * Construye la consulta base con filtro de búsqueda opcional.
     *
     * Usa LOWER() + LIKE escapando comodines para un comportamiento
     * insensible a mayúsculas idéntico en PostgreSQL y SQLite
     * (LIKE es sensible a mayúsculas en PostgreSQL).
     *
     * @return \Illuminate\Database\Eloquent\Builder<Donor>
     */
    protected function filteredQuery(string $search): \Illuminate\Database\Eloquent\Builder
    {
        $query = Donor::query();

        if ($search === '') {
            return $query;
        }

        $pattern = '%'.mb_strtolower(addcslashes($search, '%_\\'), 'UTF-8').'%';

        return $query->whereRaw("LOWER(name) LIKE ? ESCAPE '\\'", [$pattern]);
    }
}
