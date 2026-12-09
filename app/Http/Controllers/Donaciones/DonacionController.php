<?php

declare(strict_types=1);

namespace App\Http\Controllers\Donaciones;

use App\Http\Controllers\Controller;
use App\Http\Requests\Donaciones\DecidirDonacionRequest;
use App\Http\Requests\Donaciones\GuardarDonacionRequest;
use App\Http\Requests\Donaciones\ListarDonacionesRequest;
use App\Models\Donacion;
use App\Models\Donante;
use App\Services\ServicioDonaciones;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class DonacionController extends Controller
{
    public function __construct(private ServicioDonaciones $donaciones)
    {
    }

    public function listar(ListarDonacionesRequest $request): View
    {
        $search = trim((string) ($request->validated('search') ?? ''));
        $estado = (string) ($request->validated('estado') ?? '');
        $tipoDonacion = (string) ($request->validated('tipo_donacion') ?? '');

        $donaciones = Donacion::query()
            ->with(['donante', 'registradoPor', 'decididoPor', 'renglones'])
            ->buscar($search)
            ->porEstado($estado)
            ->porTipo($tipoDonacion)
            ->orderByDesc('recibida_en')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('donaciones.listar', [
            'donaciones' => $donaciones,
            'search' => $search,
            'estado' => $estado,
            'tipoDonacion' => $tipoDonacion,
            'estados' => Donacion::estados(),
            'tiposDonacion' => Donacion::tipos(),
        ]);
    }

    public function crear(): View
    {
        return view('donaciones.crear', [
            'donantes' => Donante::query()->orderBy('nombre')->get(),
            'tiposDonacion' => Donacion::tipos(),
            'monedas' => Donacion::monedas(),
        ]);
    }

    public function guardar(GuardarDonacionRequest $request): RedirectResponse
    {
        $donacion = $this->donaciones->registrar(
            $request->validated(),
            (int) $request->user()->id
        );

        return redirect()
            ->route('donaciones.mostrar', $donacion)
            ->with('success', 'Donación registrada exitosamente.');
    }

    public function mostrar(Donacion $donacion): View
    {
        $donacion->load(['donante', 'registradoPor', 'decididoPor', 'renglones', 'ejemplares.libro']);

        return view('donaciones.mostrar', [
            'donacion' => $donacion,
            'ejemplares' => $donacion->ejemplares,
            'estados' => Donacion::estados(),
            'tiposDonacion' => Donacion::tipos(),
            'monedas' => Donacion::monedas(),
        ]);
    }

    public function decidir(DecidirDonacionRequest $request, Donacion $donacion): RedirectResponse
    {
        $this->donaciones->decidir($donacion, $request->validated(), $request->user());

        return redirect()
            ->route('donaciones.mostrar', $donacion)
            ->with('success', 'Decisión registrada correctamente.');
    }
}
