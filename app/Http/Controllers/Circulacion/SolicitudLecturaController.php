<?php

declare(strict_types=1);

namespace App\Http\Controllers\Circulacion;

use App\Exceptions\ExcepcionReglaNegocio;
use App\Http\Controllers\Controller;
use App\Http\Requests\Circulacion\GuardarSolicitudLecturaRequest;
use App\Http\Requests\Circulacion\ListarSolicitudesRequest;
use App\Http\Requests\Circulacion\RechazarSolicitudLecturaRequest;
use App\Models\Ejemplar;
use App\Models\Libro;
use App\Models\SolicitudLectura;
use App\Models\Usuario;
use App\Services\ServicioSolicitudesLectura;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Frente 4 · Solicitudes de lectura en sala (CU-22).
 *
 * El Lector solicita un ejemplar desde la ficha del catálogo; el Bibliotecario
 * (o el Director) revisa, aprueba o rechaza con motivo y entrega el ejemplar,
 * lo que crea la lectura en sala. Toda regla de negocio vive en
 * `ServicioSolicitudesLectura`; el controlador solo orquesta y traduce los
 * errores a mensajes de la interfaz.
 */
class SolicitudLecturaController extends Controller
{
    public function __construct(private ServicioSolicitudesLectura $solicitudes)
    {
    }

    /**
     * Registra la solicitud del lector autenticado para un ejemplar del libro.
     */
    public function solicitar(GuardarSolicitudLecturaRequest $request, Libro $libro): RedirectResponse
    {
        /** @var Usuario $lector */
        $lector = $request->user();
        /** @var Ejemplar $ejemplar */
        $ejemplar = Ejemplar::query()->findOrFail((int) $request->validated('ejemplar_id'));

        try {
            $this->solicitudes->solicitar($lector, $libro, $ejemplar);
        } catch (ExcepcionReglaNegocio $exception) {
            throw ValidationException::withMessages([
                $exception->campo => $exception->getMessage(),
            ]);
        }

        return redirect()
            ->route('solicitudes.mias')
            ->with('success', 'Solicitud de lectura en sala enviada. El Bibliotecario la revisará.');
    }

    /**
     * Listado de solicitudes para el personal de circulación.
     */
    public function listar(ListarSolicitudesRequest $request): View
    {
        $filtros = $request->validated();

        $solicitudes = SolicitudLectura::query()
            ->with(['lector', 'libro', 'ejemplar'])
            ->when(
                filled($filtros['estado'] ?? null),
                fn (Builder $query) => $query->where('estado', $filtros['estado'])
            )
            ->when(
                filled($filtros['lector'] ?? null),
                fn (Builder $query) => $query->whereHas(
                    'lector',
                    fn (Builder $lector) => $this->aplicarBusquedaLector($lector, $this->patron((string) $filtros['lector']))
                )
            )
            ->when(
                filled($filtros['libro'] ?? null),
                function (Builder $query) use ($filtros): void {
                    $patron = $this->patron((string) $filtros['libro']);

                    $query->where(function (Builder $inner) use ($patron): void {
                        $inner->whereHas(
                            'libro',
                            fn (Builder $libro) => $libro->whereRaw("LOWER(titulo) LIKE ? ESCAPE '\\'", [$patron])
                        )->orWhereHas(
                            'ejemplar',
                            fn (Builder $ejemplar) => $ejemplar->whereRaw("LOWER(cota) LIKE ? ESCAPE '\\'", [$patron])
                        );
                    });
                }
            )
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('solicitudes.listar', compact('solicitudes', 'filtros'));
    }

    /**
     * Ficha completa de una solicitud para el personal de circulación.
     */
    public function mostrar(SolicitudLectura $solicitud): View
    {
        $solicitud->load(['lector', 'libro', 'ejemplar', 'revisadoPor', 'lectura']);

        return view('solicitudes.mostrar', [
            'solicitud' => $solicitud,
            'esPropia' => (int) $solicitud->lector_id === (int) auth()->id(),
        ]);
    }

    public function aprobar(Request $request, SolicitudLectura $solicitud): RedirectResponse
    {
        /** @var Usuario $actor */
        $actor = $request->user();

        try {
            $this->solicitudes->aprobar($solicitud, $actor);
        } catch (ExcepcionReglaNegocio $exception) {
            return redirect()
                ->route('solicitudes.mostrar', $solicitud)
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('solicitudes.mostrar', $solicitud)
            ->with('success', 'Solicitud aprobada. El ejemplar queda reservado para la entrega en sala.');
    }

    public function rechazar(RechazarSolicitudLecturaRequest $request, SolicitudLectura $solicitud): RedirectResponse
    {
        /** @var Usuario $actor */
        $actor = $request->user();

        try {
            $this->solicitudes->rechazar($solicitud, $actor, (string) $request->validated('motivo_rechazo'));
        } catch (ExcepcionReglaNegocio $exception) {
            return redirect()
                ->route('solicitudes.mostrar', $solicitud)
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('solicitudes.mostrar', $solicitud)
            ->with('success', 'Solicitud rechazada con el motivo indicado. El Lector podrá consultarlo.');
    }

    public function entregar(Request $request, SolicitudLectura $solicitud): RedirectResponse
    {
        /** @var Usuario $actor */
        $actor = $request->user();

        try {
            $entregada = $this->solicitudes->entregar($solicitud, $actor);
        } catch (ExcepcionReglaNegocio $exception) {
            return redirect()
                ->route('solicitudes.mostrar', $solicitud)
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('solicitudes.mostrar', $solicitud)
            ->with('success', 'Ejemplar entregado. Se registró la lectura en sala #'.$entregada->lectura_id.'.');
    }

    /**
     * Solicitudes del lector autenticado (notificación in-app, sin correo).
     */
    public function mias(Request $request): View
    {
        $solicitudes = SolicitudLectura::query()
            ->where('lector_id', $request->user()->getKey())
            ->with(['libro', 'ejemplar', 'lectura'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15);

        return view('solicitudes.mias', compact('solicitudes'));
    }

    /**
     * Detalle de una solicitud propia; la de otro lector responde 403.
     */
    public function mia(Request $request, SolicitudLectura $solicitud): View
    {
        if ((int) $solicitud->lector_id !== (int) $request->user()->getKey()) {
            abort(403, 'Solo puede consultar sus propias solicitudes de lectura.');
        }

        $solicitud->load(['libro', 'ejemplar', 'revisadoPor', 'lectura']);

        return view('solicitudes.mia', compact('solicitud'));
    }

    private function patron(string $termino): string
    {
        return '%'.mb_strtolower(addcslashes(trim($termino), '%_\\'), 'UTF-8').'%';
    }

    /**
     * Búsqueda por nombre completo o cédula.
     *
     * @param Builder<Usuario> $query
     */
    private function aplicarBusquedaLector(Builder $query, string $patron): void
    {
        $query->where(function (Builder $inner) use ($patron): void {
            foreach (['primer_nombre', 'segundo_nombre', 'primer_apellido', 'segundo_apellido', 'cedula'] as $column) {
                $inner->orWhereRaw("LOWER({$column}) LIKE ? ESCAPE '\\'", [$patron]);
            }
        });
    }
}
