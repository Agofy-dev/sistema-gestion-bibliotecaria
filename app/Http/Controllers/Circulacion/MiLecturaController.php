<?php

declare(strict_types=1);

namespace App\Http\Controllers\Circulacion;

use App\Exceptions\ExcepcionReglaNegocio;
use App\Http\Controllers\Controller;
use App\Http\Requests\Circulacion\ListarMisLecturasRequest;
use App\Http\Requests\Circulacion\PausarLecturaRequest;
use App\Models\Lectura;
use App\Models\SolicitudLectura;
use App\Models\Usuario;
use App\Services\ServicioLecturas;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * «Mis lecturas» (Frente 5C, CU-23).
 *
 * El Lector dueño consulta sus lecturas en sala y gestiona la pausa con motivo,
 * la reanudación antes del vencimiento de la reserva y la devolución pendiente.
 * La propiedad la valida `ServicioLecturas` (403) y el cierre definitivo sigue
 * siendo la inspección física del Bibliotecario.
 */
class MiLecturaController extends Controller
{
    public function __construct(private ServicioLecturas $lecturas)
    {
    }

    /**
     * Lecturas y solicitudes aprobadas del lector autenticado.
     */
    public function listar(ListarMisLecturasRequest $request): View
    {
        $filtros = $request->validated();
        $usuario = $request->user();

        $lecturas = Lectura::query()
            ->where('lector_id', $usuario->getKey())
            ->with(['ejemplar.libro', 'inspecciones'])
            ->when(
                filled($filtros['estado'] ?? null),
                fn (Builder $query) => $query->conEstado((string) $filtros['estado'])
            )
            ->when(
                filled($filtros['search'] ?? null),
                function (Builder $query) use ($filtros): void {
                    $patron = $this->patron((string) $filtros['search']);

                    $query->where(function (Builder $inner) use ($patron): void {
                        $inner->whereHas('ejemplar.libro', function (Builder $libro) use ($patron): void {
                            $libro->whereRaw("LOWER(titulo) LIKE ? ESCAPE '\\'", [$patron]);
                        })->orWhereHas('ejemplar', function (Builder $ejemplar) use ($patron): void {
                            $ejemplar->whereRaw("LOWER(cota) LIKE ? ESCAPE '\\'", [$patron]);
                        });
                    });
                }
            )
            ->orderByRaw('CASE WHEN finalizada_en IS NULL THEN 0 ELSE 1 END')
            ->orderByDesc('iniciada_en')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $solicitudesAprobadas = SolicitudLectura::query()
            ->where('lector_id', $usuario->getKey())
            ->where('estado', SolicitudLectura::ESTADO_APROBADA)
            ->with(['libro', 'ejemplar'])
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        return view('lecturas.mias', compact('lecturas', 'solicitudesAprobadas', 'filtros'));
    }

    /**
     * Pausa una lectura propia con el motivo indicado.
     */
    public function pausar(PausarLecturaRequest $request, Lectura $lectura): RedirectResponse
    {
        /** @var Usuario $lector */
        $lector = $request->user();

        try {
            $this->lecturas->pausar(
                $lectura,
                $lector,
                (string) $request->validated('motivo_pausa')
            );
        } catch (ExcepcionReglaNegocio $exception) {
            return redirect()
                ->route('mis-lecturas.listar')
                ->with('error', $exception->getMessage());
        }

        $mensaje = $lectura->refresh()->estaPausada()
            ? 'Lectura pausada. El ejemplar queda reservado hasta el vencimiento indicado.'
            : 'Devolución pendiente. Entregue el ejemplar al Bibliotecario para su inspección.';

        return redirect()
            ->route('mis-lecturas.listar')
            ->with('success', $mensaje);
    }

    /**
     * Reanuda una lectura pausada antes de que venza la reserva.
     */
    public function reanudar(Request $request, Lectura $lectura): RedirectResponse
    {
        /** @var Usuario $lector */
        $lector = $request->user();

        try {
            $this->lecturas->reanudar($lectura, $lector);
        } catch (ExcepcionReglaNegocio $exception) {
            return redirect()
                ->route('mis-lecturas.listar')
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('mis-lecturas.listar')
            ->with('success', 'Lectura reanudada. Puede continuar leyendo en sala.');
    }

    /**
     * Marca la lectura propia como devolución pendiente de inspección.
     */
    public function devolver(Request $request, Lectura $lectura): RedirectResponse
    {
        /** @var Usuario $lector */
        $lector = $request->user();

        try {
            $this->lecturas->solicitarDevolucion($lectura, $lector);
        } catch (ExcepcionReglaNegocio $exception) {
            return redirect()
                ->route('mis-lecturas.listar')
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('mis-lecturas.listar')
            ->with('success', 'Devolución registrada. Entregue el ejemplar al Bibliotecario para su inspección.');
    }

    private function patron(string $termino): string
    {
        return '%'.mb_strtolower(addcslashes(trim($termino), '%_\\'), 'UTF-8').'%';
    }
}
