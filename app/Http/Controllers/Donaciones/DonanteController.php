<?php

declare(strict_types=1);

namespace App\Http\Controllers\Donaciones;

use App\Http\Controllers\Controller;
use App\Http\Requests\Donaciones\ActualizarDonanteRequest;
use App\Http\Requests\Donaciones\GuardarDonanteRequest;
use App\Http\Requests\Donaciones\ListarDonantesRequest;
use App\Models\Donante;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class DonanteController extends Controller
{
    /**
     * Lista paginada de donantes con búsqueda y filtro por tipo.
     */
    public function listar(ListarDonantesRequest $request): View
    {
        $search = trim((string) ($request->validated('search') ?? ''));
        $tipoDonante = (string) ($request->validated('tipo_donante') ?? '');

        $donantes = Donante::query()
            ->buscar($search)
            ->porTipo($tipoDonante)
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('donantes.listar', [
            'donantes' => $donantes,
            'search' => $search,
            'tipoDonante' => $tipoDonante,
            'tiposDonante' => Donante::tipos(),
        ]);
    }

    public function crear(): View
    {
        return view('donantes.crear', [
            'tiposDonante' => Donante::tipos(),
        ]);
    }

    public function guardar(GuardarDonanteRequest $request): RedirectResponse
    {
        Donante::create($request->validated());

        return redirect()->route('donantes.listar')->with('success', 'Donante creado exitosamente.');
    }

    public function mostrar(Donante $donante): View
    {
        return view('donantes.mostrar', compact('donante'));
    }

    public function editar(Donante $donante): View
    {
        return view('donantes.editar', [
            'donante' => $donante,
            'tiposDonante' => Donante::tipos(),
        ]);
    }

    public function actualizar(ActualizarDonanteRequest $request, Donante $donante): RedirectResponse
    {
        $donante->update($request->validated());

        return redirect()->route('donantes.listar')->with('success', 'Donante actualizado correctamente.');
    }

    public function eliminar(Donante $donante): RedirectResponse
    {
        $donante->delete();

        return redirect()->route('donantes.listar')->with('success', 'Donante eliminado correctamente.');
    }
}
