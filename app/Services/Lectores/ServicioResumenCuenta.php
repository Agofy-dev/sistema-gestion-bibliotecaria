<?php

declare(strict_types=1);

namespace App\Services\Lectores;

use App\Models\Incidencia;
use App\Models\Lectura;
use App\Models\ReglaSancion;
use App\Models\Sancion;
use App\Models\SolicitudLectura;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Resumen accionable de la cuenta (Frente 7B).
 *
 * Responde dos preguntas de la tarjeta «Su cuenta» de Inicio:
 *
 *   1. ¿Está la cuenta sancionada y, si la suspensión es temporal, cuántos
 *      días le quedan?
 *   2. ¿Cuántos procesos activos, pendientes y finalizados tiene cada módulo
 *      que el rol puede consultar?
 *
 * Alcance por módulo:
 *
 *   - Lecturas: siempre las del propio usuario (es su actividad de sala).
 *   - Solicitudes, incidencias y sanciones: el personal con
 *     `gestionar_lecturas` / `gestionar_incidencias_sanciones` ve el total del
 *     módulo, porque su trabajo es atenderlo; el Lector ve solo lo suyo.
 *
 * Todas las cifras salen de consultas agregadas (un `GROUP BY estado` o una
 * suma condicional por módulo), nunca de recorrer colecciones en PHP.
 */
final class ServicioResumenCuenta
{
    public function resumenDe(Usuario $usuario): ResumenCuenta
    {
        $usuario->loadMissing('rol');

        $sancionesVigentes = $this->sancionesVigentesDe($usuario);
        $bloqueoDefinitivo = $sancionesVigentes->contains(
            static fn (Sancion $sancion): bool => $sancion->medida_instantanea === ReglaSancion::MEDIDA_BLOQUEO_DEFINITIVO
        );
        $diasSuspension = $this->diasSuspensionRestantes($sancionesVigentes);

        $gestionaLecturas = $usuario->tienePermiso('gestionar_lecturas');
        $gestionaSanciones = $usuario->tienePermiso('gestionar_incidencias_sanciones');
        $puedeConsultarEstado = $usuario->tienePermiso('consultar_estado_propio');

        $modulos = [];
        $lecturasActivas = 0;
        $solicitudesPendientes = 0;

        $lecturas = $puedeConsultarEstado ? $this->lecturasDe($usuario) : null;
        $solicitudes = $this->solicitudesDe($usuario, $gestionaLecturas);
        $incidencias = $this->incidenciasDe($usuario, $gestionaSanciones);
        $sanciones = $this->sancionesDe($usuario, $gestionaSanciones);

        // El primer módulo es el contador principal del rol: el Lector atiende
        // sus lecturas; el personal, las solicitudes que debe resolver.
        if ($gestionaLecturas) {
            $solicitudesPendientes = $solicitudes !== null
                ? $solicitudes['en_revision'] + $solicitudes['aprobadas']
                : 0;

            if ($solicitudes !== null) {
                $modulos[] = $this->moduloSolicitudes($solicitudes, true);
            }
        }

        if ($lecturas !== null) {
            $lecturasActivas = $lecturas['activas'];
            $modulos[] = new ResumenModulo(
                clave: 'lecturas',
                etiqueta: 'Lecturas en sala',
                activos: $lecturas['activas'],
                pendientes: 0,
                finalizados: $lecturas['finalizadas'],
                url: route('mis-lecturas.listar'),
                textoProceso: $lecturas['activas'] === 1 ? 'lectura activa' : 'lecturas activas',
                etiquetaActivos: 'Activas',
                etiquetaFinalizados: 'Finalizadas',
            );
        }

        if (! $gestionaLecturas && $solicitudes !== null) {
            $solicitudesPendientes = $solicitudes['en_revision'] + $solicitudes['aprobadas'];
            $modulos[] = $this->moduloSolicitudes($solicitudes, false);
        }

        if ($incidencias !== null) {
            $modulos[] = new ResumenModulo(
                clave: 'incidencias',
                etiqueta: 'Incidencias',
                activos: 0,
                pendientes: $incidencias['pendientes'],
                finalizados: $incidencias['finalizadas'],
                url: $gestionaSanciones ? route('incidencias.listar') : route('mi-estado'),
                textoProceso: $incidencias['pendientes'] === 1 ? 'incidencia pendiente' : 'incidencias pendientes',
                etiquetaPendientes: 'Pendientes',
                etiquetaFinalizados: 'Finalizadas',
            );
        }

        if ($sanciones !== null) {
            $modulos[] = new ResumenModulo(
                clave: 'sanciones',
                etiqueta: 'Sanciones',
                activos: $sanciones['vigentes'],
                pendientes: 0,
                finalizados: $sanciones['cerradas'],
                url: $gestionaSanciones ? route('sanciones.listar') : route('mi-estado'),
                textoProceso: $sanciones['vigentes'] === 1 ? 'sanción vigente' : 'sanciones vigentes',
                etiquetaActivos: 'Vigentes',
                etiquetaFinalizados: 'Cumplidas o levantadas',
            );
        }

        return new ResumenCuenta(
            usuario: $usuario,
            sancionado: $sancionesVigentes->isNotEmpty(),
            sancionesActivas: $sancionesVigentes->count(),
            diasSuspensionRestantes: $diasSuspension,
            bloqueoDefinitivo: $bloqueoDefinitivo,
            modulos: $modulos,
            lecturasActivas: $lecturasActivas,
            solicitudesPendientes: $solicitudesPendientes,
        );
    }

    /**
     * Sanciones VIGENTES que todavía surten efecto.
     *
     * Se respeta `vence_en` igual que `Usuario::restriccionesActivas()`: una
     * suspensión temporal vencida no cuenta aunque el comando diario todavía
     * no la haya marcado CUMPLIDA.
     *
     * @return Collection<int, Sancion>
     */
    private function sancionesVigentesDe(Usuario $usuario): Collection
    {
        return Sancion::query()
            ->whereHas('incidencia', static function (Builder $incidencia) use ($usuario): void {
                $incidencia->where('lector_id', $usuario->getKey());
            })
            ->where('estado', Sancion::ESTADO_VIGENTE)
            ->where(static function (Builder $sancion): void {
                $sancion->whereNull('vence_en')->orWhere('vence_en', '>', now());
            })
            ->get(['id', 'medida_instantanea', 'vence_en']);
    }

    /**
     * Días naturales restantes de la suspensión temporal más larga.
     *
     * Se redondea hacia arriba: una suspensión que vence en 3,2 días se anuncia
     * como «4 días», nunca como 3.
     *
     * @param  Collection<int, Sancion>  $sanciones
     */
    private function diasSuspensionRestantes(Collection $sanciones): ?int
    {
        $dias = $sanciones
            ->filter(static fn (Sancion $sancion): bool => $sancion->esSuspensionTemporal()
                && $sancion->vence_en !== null)
            ->map(static function (Sancion $sancion): int {
                $segundos = $sancion->vence_en->getTimestamp() - now()->getTimestamp();

                return (int) ceil(max(0, $segundos) / 86400);
            })
            ->max();

        return $dias === null ? null : (int) $dias;
    }

    /**
     * Lecturas propias: abiertas (activas, pausadas o con devolución pendiente)
     * frente a finalizadas por inspección.
     *
     * @return array{activas: int, finalizadas: int}
     */
    private function lecturasDe(Usuario $usuario): array
    {
        $fila = Lectura::query()
            ->where('lector_id', $usuario->getKey())
            ->toBase()
            ->selectRaw('SUM(CASE WHEN finalizada_en IS NULL THEN 1 ELSE 0 END) AS activas')
            ->selectRaw('SUM(CASE WHEN finalizada_en IS NOT NULL THEN 1 ELSE 0 END) AS finalizadas')
            ->first();

        return [
            'activas' => (int) ($fila->activas ?? 0),
            'finalizadas' => (int) ($fila->finalizadas ?? 0),
        ];
    }

    /**
     * @return array{en_revision: int, aprobadas: int, rechazadas: int, entregadas: int}|null
     */
    private function solicitudesDe(Usuario $usuario, bool $todoElModulo): ?array
    {
        if (! $todoElModulo && ! $usuario->tienePermiso('leer_en_sala')) {
            return null;
        }

        $consulta = SolicitudLectura::query();

        if (! $todoElModulo) {
            $consulta->where('lector_id', $usuario->getKey());
        }

        $conteos = $consulta->toBase()
            ->select('estado')
            ->selectRaw('COUNT(*) AS total')
            ->groupBy('estado')
            ->pluck('total', 'estado')
            ->map(static fn (int|string $total): int => (int) $total)
            ->all();

        return [
            'en_revision' => $conteos[SolicitudLectura::ESTADO_EN_REVISION] ?? 0,
            'aprobadas' => $conteos[SolicitudLectura::ESTADO_APROBADA] ?? 0,
            'rechazadas' => $conteos[SolicitudLectura::ESTADO_RECHAZADA] ?? 0,
            'entregadas' => $conteos[SolicitudLectura::ESTADO_ENTREGADA] ?? 0,
        ];
    }

    /**
     * @return array{pendientes: int, finalizadas: int}|null
     */
    private function incidenciasDe(Usuario $usuario, bool $todoElModulo): ?array
    {
        if (! $todoElModulo && ! $usuario->tienePermiso('consultar_estado_propio')) {
            return null;
        }

        $consulta = Incidencia::query();

        if (! $todoElModulo) {
            $consulta->where('lector_id', $usuario->getKey());
        }

        $conteos = $consulta->toBase()
            ->select('estado')
            ->selectRaw('COUNT(*) AS total')
            ->groupBy('estado')
            ->pluck('total', 'estado')
            ->map(static fn (int|string $total): int => (int) $total)
            ->all();

        return [
            'pendientes' => $conteos[Incidencia::ESTADO_PENDIENTE] ?? 0,
            'finalizadas' => ($conteos[Incidencia::ESTADO_SANCIONADA] ?? 0)
                + ($conteos[Incidencia::ESTADO_SIN_SANCION] ?? 0),
        ];
    }

    /**
     * @return array{vigentes: int, cerradas: int}|null
     */
    private function sancionesDe(Usuario $usuario, bool $todoElModulo): ?array
    {
        if (! $todoElModulo && ! $usuario->tienePermiso('consultar_estado_propio')) {
            return null;
        }

        $consulta = Sancion::query();

        if (! $todoElModulo) {
            $consulta->whereHas('incidencia', static function (Builder $incidencia) use ($usuario): void {
                $incidencia->where('lector_id', $usuario->getKey());
            });
        }

        // Las VIGENTES se cuentan solo si su vence_en sigue en el futuro.
        $conteos = $consulta->toBase()
            ->selectRaw(
                'SUM(CASE WHEN estado = ? AND (vence_en IS NULL OR vence_en > ?) THEN 1 ELSE 0 END) AS vigentes',
                [Sancion::ESTADO_VIGENTE, now()],
            )
            ->selectRaw(
                'SUM(CASE WHEN estado IN (?, ?) THEN 1 ELSE 0 END) AS cerradas',
                [Sancion::ESTADO_CUMPLIDA, Sancion::ESTADO_LEVANTADA],
            )
            ->first();

        return [
            'vigentes' => (int) ($conteos->vigentes ?? 0),
            'cerradas' => (int) ($conteos->cerradas ?? 0),
        ];
    }

    /**
     * @param  array{en_revision: int, aprobadas: int, rechazadas: int, entregadas: int}  $solicitudes
     */
    private function moduloSolicitudes(array $solicitudes, bool $todoElModulo): ResumenModulo
    {
        $pendientes = $solicitudes['en_revision'] + $solicitudes['aprobadas'];
        $finalizadas = $solicitudes['rechazadas'] + $solicitudes['entregadas'];

        return new ResumenModulo(
            clave: 'solicitudes',
            etiqueta: 'Solicitudes',
            activos: 0,
            pendientes: $pendientes,
            finalizados: $finalizadas,
            url: $todoElModulo ? route('solicitudes.listar') : route('solicitudes.mias'),
            textoProceso: $pendientes === 1 ? 'solicitud pendiente' : 'solicitudes pendientes',
            etiquetaPendientes: 'Pendientes',
            etiquetaFinalizados: 'Finalizadas',
        );
    }
}
