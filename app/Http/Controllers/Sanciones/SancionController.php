<?php

declare(strict_types=1);

namespace App\Http\Controllers\Sanciones;

use App\Exceptions\ExcepcionReglaNegocio;
use App\Http\Controllers\Controller;
use App\Http\Requests\Sanciones\AplicarSancionRequest;
use App\Http\Requests\Sanciones\CerrarSancionRequest;
use App\Http\Requests\Sanciones\ListarSancionesRequest;
use App\Models\Incidencia;
use App\Models\ReglaSancion;
use App\Models\Sancion;
use App\Models\Usuario;
use App\Services\ServicioSanciones;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Gestión de sanciones (RF-20).
 *
 * Acceden los roles con `gestionar_incidencias_sanciones` (Director y
 * Bibliotecario). La aplicación y el cierre delegarán siempre en
 * `ServicioSanciones`; el controlador orquesta.
 */
class SancionController extends Controller
{
    public function __construct(private ServicioSanciones $sanciones)
    {
    }

    public function listar(ListarSancionesRequest $request): View
    {
        $filtros = $request->filtros();

        $sanciones = Sancion::query()
            ->with(['incidencia.lector', 'reglaSancion', 'decididoPor', 'permisos'])
            ->when($filtros['estado'] !== '', fn (Builder $query) => $query->where('estado', $filtros['estado']))
            ->when($filtros['medida'] !== '', fn (Builder $query) => $query->where('medida_instantanea', $filtros['medida']))
            ->when(
                $filtros['lector'] !== '',
                function (Builder $query) use ($filtros): void {
                    $patron = $this->patron($filtros['lector']);

                    $query->whereHas('incidencia.lector', function (Builder $lector) use ($patron): void {
                        $lector->where(function (Builder $inner) use ($patron): void {
                            foreach (['primer_nombre', 'segundo_nombre', 'primer_apellido', 'segundo_apellido', 'cedula'] as $columna) {
                                $inner->orWhereRaw("LOWER({$columna}) LIKE ? ESCAPE '\\'", [$patron]);
                            }
                        });
                    });
                }
            )
            ->orderByDesc('aplicada_en')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('sanciones.listar', compact('sanciones', 'filtros'));
    }

    public function mostrar(Sancion $sancion): View
    {
        $sancion->load([
            'incidencia.lector',
            'incidencia.registradoPor',
            'incidencia.ejemplar.libro',
            'reglaSancion',
            'decididoPor',
            'cerradoPor',
            'permisos',
        ]);

        return view('sanciones.mostrar', compact('sancion'));
    }

    public function aplicar(AplicarSancionRequest $request): RedirectResponse
    {
        $datos = $request->validated();

        /** @var Incidencia $incidencia */
        $incidencia = Incidencia::query()->findOrFail($datos['incidencia_id']);
        /** @var ReglaSancion $regla */
        $regla = ReglaSancion::query()->findOrFail($datos['regla_sancion_id']);
        /** @var Usuario $director */
        $director = $request->user();

        try {
            $sancion = $this->sanciones->aplicar($incidencia, $regla, $director);
        } catch (ExcepcionReglaNegocio $exception) {
            throw ValidationException::withMessages([
                $exception->campo => $exception->getMessage(),
            ]);
        }

        return redirect()
            ->route('sanciones.mostrar', $sancion)
            ->with('success', 'Sanción aplicada y registrada con su instantánea.');
    }

    public function cerrar(CerrarSancionRequest $request, Sancion $sancion): RedirectResponse
    {
        $datos = $request->validated();

        /** @var Usuario $director */
        $director = $request->user();

        try {
            $this->sanciones->cerrar($sancion, $director, $datos['resultado']);
        } catch (ExcepcionReglaNegocio $exception) {
            throw ValidationException::withMessages([
                $exception->campo => $exception->getMessage(),
            ]);
        }

        return redirect()
            ->route('sanciones.mostrar', $sancion)
            ->with('success', 'Sanción cerrada correctamente.');
    }

    private function patron(string $termino): string
    {
        return '%'.mb_strtolower(addcslashes(trim($termino), '%_\\'), 'UTF-8').'%';
    }
}
