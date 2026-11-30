<?php

declare(strict_types=1);

namespace App\Http\Controllers\PhysicalInventory;

use App\Http\Controllers\Controller;
use App\Http\Requests\PhysicalInventory\IndexDonorRequest;
use App\Http\Requests\PhysicalInventory\StoreDonorRequest;
use App\Http\Requests\PhysicalInventory\UpdateDonorRequest;
use App\Models\Donor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class DonorController extends Controller
{
    /**
     * Lista paginada de donantes con búsqueda y filtro por tipo.
     */
    public function index(IndexDonorRequest $request): View
    {
        $search = trim((string) ($request->validated('search') ?? ''));
        $donorType = (string) ($request->validated('tipo_donante') ?? '');

        $donors = Donor::query()
            ->search($search)
            ->byType($donorType)
            ->orderBy('id', 'desc')
            ->paginate(15)
            ->withQueryString();

        return view('donors.index', [
            'donors' => $donors,
            'search' => $search,
            'donorType' => $donorType,
            'donorTypes' => Donor::types(),
        ]);
    }

    public function create(): View
    {
        return view('donors.create', [
            'donorTypes' => Donor::types(),
        ]);
    }

    public function store(StoreDonorRequest $request): RedirectResponse
    {
        Donor::create($request->validated());

        return redirect()->route('donors.index')->with('success', 'Donante creado exitosamente.');
    }

    public function show(Donor $donor): View
    {
        return view('donors.show', compact('donor'));
    }

    public function edit(Donor $donor): View
    {
        return view('donors.edit', [
            'donor' => $donor,
            'donorTypes' => Donor::types(),
        ]);
    }

    public function update(UpdateDonorRequest $request, Donor $donor): RedirectResponse
    {
        $donor->update($request->validated());

        return redirect()->route('donors.index')->with('success', 'Donante actualizado correctamente.');
    }

    public function destroy(Donor $donor): RedirectResponse
    {
        $donor->delete();

        return redirect()->route('donors.index')->with('success', 'Donante eliminado correctamente.');
    }

    /**
     * @return Builder<Donor>
     */
    protected function filteredQuery(string $search): Builder
    {
        return Donor::query()->search($search);
    }
}
