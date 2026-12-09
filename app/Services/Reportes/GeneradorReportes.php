<?php

declare(strict_types=1);

namespace App\Services\Reportes;

use App\Models\Ejemplar;
use App\Models\Donacion;
use App\Models\Inspeccion;
use App\Models\Lectura;
use App\Models\RenglonDonacion;
use App\Models\Sancion;
use App\Services\Historial\ServicioHistorial;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Generador de reportes de solo lectura (CU-18).
 *
 * No tiene estado persistente ni conoce Blade/HTTP: consulta el dominio,
 * normaliza las filas a un `array` y delega el formato en un
 * `FormateadorReporte`. Los filtros admitidos son rango de fechas, estado y
 * entidad relacionada (lector, obra o donante, según el tipo).
 */
final class GeneradorReportes
{
    public const TIPO_LECTURAS = 'lecturas';

    public const TIPO_INVENTARIO = 'inventario';

    public const TIPO_DONACIONES = 'donaciones';

    public const TIPO_SANCIONES = 'sanciones';

    public const TIPO_HISTORIAL = 'historial';

    /**
     * Tipos visibles en la pantalla de reportes (CU-18).
     *
     * `historial` es un tipo de exportación interno de CU-19: reutiliza el mismo
     * generador pero no aparece en el selector de reportes.
     *
     * @var array<string, string>
     */
    public const TIPOS = [
        self::TIPO_LECTURAS => 'Lecturas en sala',
        self::TIPO_INVENTARIO => 'Estado del acervo',
        self::TIPO_DONACIONES => 'Donaciones',
        self::TIPO_SANCIONES => 'Sanciones',
    ];

    /**
     * @var array<string, string>
     */
    private const ESTADOS_LECTURA = [
        'en_sala' => 'En sala',
        'finalizada' => 'Finalizada',
    ];

    /**
     * @var array<string, string>
     */
    private const ESTADOS_INVENTARIO = [
        Ejemplar::ESTADO_ACTIVO => 'Activo',
        Ejemplar::ESTADO_PERDIDO => 'Perdido',
        Ejemplar::ESTADO_DE_BAJA => 'De baja',
    ];

    public function __construct(private ?ServicioHistorial $historial = null) {}

    /**
     * @param  array{desde?: string|null, hasta?: string|null, estado?: string|null, entidad?: int|string|null}  $filtros
     * @return string Ruta absoluta del archivo generado
     */
    public function generar(string $tipo, array $filtros, FormateadorReporte $formateador): string
    {
        return $formateador->formatear($this->datos($tipo, $filtros));
    }

    /**
     * Datos normalizados de un reporte, listos para cualquier formateador.
     *
     * @param  array{desde?: string|null, hasta?: string|null, estado?: string|null, entidad?: int|string|null}  $filtros
     * @return array{
     *     tipo: string,
     *     titulo: string,
     *     descripcion: string,
     *     generado_en: string,
     *     filtros: array<int, array{etiqueta: string, valor: string}>,
     *     columnas: array<int, array{key: string, label: string, width?: int}>,
     *     filas: array<int, array<string, string|int|float|null>>
     * }
     */
    public function datos(string $tipo, array $filtros): array
    {
        $reporte = match ($tipo) {
            self::TIPO_LECTURAS => $this->lecturas($filtros),
            self::TIPO_INVENTARIO => $this->inventario($filtros),
            self::TIPO_DONACIONES => $this->donaciones($filtros),
            self::TIPO_SANCIONES => $this->sanciones($filtros),
            self::TIPO_HISTORIAL => $this->servicioHistorial()->datosExportacion($filtros),
            default => throw new InvalidArgumentException("Tipo de reporte no soportado: {$tipo}"),
        };

        return [
            'tipo' => $tipo,
            'generado_en' => now()->format('d/m/Y H:i'),
            ...$reporte,
        ];
    }

    /**
     * @return array<string, string>
     */
    public function tipos(): array
    {
        return self::TIPOS;
    }

    /**
     * Estados admitidos por cada tipo de reporte.
     *
     * @return array<string, string>
     */
    public function estados(string $tipo): array
    {
        return match ($tipo) {
            self::TIPO_LECTURAS => self::ESTADOS_LECTURA,
            self::TIPO_INVENTARIO => self::ESTADOS_INVENTARIO,
            self::TIPO_DONACIONES => Donacion::estados(),
            self::TIPO_SANCIONES => Sancion::estados(),
            default => [],
        };
    }

    private function servicioHistorial(): ServicioHistorial
    {
        return $this->historial ??= app(ServicioHistorial::class);
    }

    /**
     * @param  array<string, mixed>  $filtros
     * @return array<string, mixed>
     */
    private function lecturas(array $filtros): array
    {
        $query = Lectura::query()
            ->with(['lector', 'ejemplar.libro', 'registradoPor'])
            ->orderByDesc('iniciada_en')
            ->orderByDesc('id');

        $this->aplicarRangoFechas($query, 'iniciada_en', $filtros);

        $estado = $this->filtroTexto($filtros, 'estado');

        if ($estado === 'en_sala') {
            $query->whereNull('finalizada_en');
        } elseif ($estado === 'finalizada') {
            $query->whereNotNull('finalizada_en');
        }

        if ($entidad = $this->filtroEntero($filtros, 'entidad')) {
            $query->where('lector_id', $entidad);
        }

        $filas = $query->get()->map(function (Lectura $lectura): array {
            return [
                'id' => $lectura->id,
                'lector' => $lectura->lector?->nombre_completo ?? '—',
                'obra' => $lectura->ejemplar?->libro?->titulo ?? '—',
                'ejemplar' => $lectura->ejemplar !== null ? '#'.$lectura->ejemplar->id : '—',
                'inicio' => $this->fecha($lectura->iniciada_en),
                'fin' => $this->fecha($lectura->finalizada_en),
                'estado' => $lectura->estaActiva() ? 'En sala' : 'Finalizada',
                'registrada_por' => $lectura->registradoPor?->nombre_completo ?? '—',
            ];
        })->all();

        return [
            'titulo' => 'Reporte de lecturas en sala',
            'descripcion' => 'Lecturas registradas, con su lector, ejemplar y estado actual.',
            'filtros' => $this->resumenFiltros($filtros, self::ESTADOS_LECTURA, 'Lector'),
            'columnas' => [
                ['key' => 'id', 'label' => 'ID', 'width' => 8],
                ['key' => 'lector', 'label' => 'Lector', 'width' => 32],
                ['key' => 'obra', 'label' => 'Obra', 'width' => 36],
                ['key' => 'ejemplar', 'label' => 'Ejemplar', 'width' => 10],
                ['key' => 'inicio', 'label' => 'Inicio', 'width' => 18],
                ['key' => 'fin', 'label' => 'Fin', 'width' => 18],
                ['key' => 'estado', 'label' => 'Estado', 'width' => 14],
                ['key' => 'registrada_por', 'label' => 'Registrada por', 'width' => 28],
            ],
            'filas' => $filas,
        ];
    }

    /**
     * @param  array<string, mixed>  $filtros
     * @return array<string, mixed>
     */
    private function inventario(array $filtros): array
    {
        $lecturaActiva = Lectura::query()
            ->select('id')
            ->whereColumn('lecturas.ejemplar_id', 'ejemplares.id')
            ->whereNull('finalizada_en')
            ->limit(1);

        $ultimaInspeccion = Inspeccion::query()
            ->from('inspecciones as i')
            ->select('i.resultado')
            ->join('lecturas as r', 'r.id', '=', 'i.lectura_id')
            ->whereColumn('r.ejemplar_id', 'ejemplares.id')
            ->whereNotExists(function (QueryBuilder $correccion): void {
                $correccion->select(DB::raw('1'))
                    ->from('inspecciones as c')
                    ->whereColumn('c.corrige_inspeccion_id', 'i.id');
            })
            ->orderByDesc('i.inspeccionada_en')
            ->orderByDesc('i.id')
            ->limit(1);

        $query = Ejemplar::query()
            ->with(['libro', 'donacion'])
            ->addSelect([
                'lectura_activa_id' => $lecturaActiva,
                'ultimo_resultado_inspeccion' => $ultimaInspeccion,
            ])
            ->orderBy('ejemplares.id');

        $this->aplicarRangoFechas($query, 'ejemplares.created_at', $filtros);

        $estado = $this->filtroTexto($filtros, 'estado');

        if ($estado !== null && array_key_exists($estado, self::ESTADOS_INVENTARIO)) {
            $query->where('ejemplares.estado_operativo', $estado);
        }

        if ($entidad = $this->filtroEntero($filtros, 'entidad')) {
            $query->where('ejemplares.libro_id', $entidad);
        }

        $filas = $query->get()->map(function (Ejemplar $ejemplar): array {
            $disponible = $ejemplar->estado_operativo === Ejemplar::ESTADO_ACTIVO
                && $ejemplar->lectura_activa_id === null
                && ($ejemplar->ultimo_resultado_inspeccion === null
                    || $ejemplar->ultimo_resultado_inspeccion === Inspeccion::RESULTADO_BUENAS_CONDICIONES);

            return [
                'id' => $ejemplar->id,
                'cota' => $ejemplar->cota,
                'obra' => $ejemplar->libro?->titulo ?? '—',
                'estado' => self::ESTADOS_INVENTARIO[$ejemplar->estado_operativo] ?? $ejemplar->estado_operativo,
                'restringido' => $ejemplar->es_restringido ? 'Sí' : 'No',
                'en_sala' => $ejemplar->lectura_activa_id !== null ? 'Sí' : 'No',
                'disponible' => $disponible ? 'Sí' : 'No',
                'donacion' => $ejemplar->donacion !== null ? '#'.$ejemplar->donacion->id : '—',
            ];
        })->all();

        return [
            'titulo' => 'Reporte del estado del acervo',
            'descripcion' => 'Ejemplares registrados, su estado operativo y disponibilidad derivada.',
            'filtros' => $this->resumenFiltros($filtros, self::ESTADOS_INVENTARIO, 'Obra'),
            'columnas' => [
                ['key' => 'id', 'label' => 'ID', 'width' => 8],
                ['key' => 'cota', 'label' => 'Cota', 'width' => 16],
                ['key' => 'obra', 'label' => 'Obra', 'width' => 44],
                ['key' => 'estado', 'label' => 'Estado operativo', 'width' => 18],
                ['key' => 'restringido', 'label' => 'Restringido', 'width' => 12],
                ['key' => 'en_sala', 'label' => 'En sala', 'width' => 10],
                ['key' => 'disponible', 'label' => 'Disponible', 'width' => 12],
                ['key' => 'donacion', 'label' => 'Donación', 'width' => 12],
            ],
            'filas' => $filas,
        ];
    }

    /**
     * @param  array<string, mixed>  $filtros
     * @return array<string, mixed>
     */
    private function donaciones(array $filtros): array
    {
        $query = Donacion::query()
            ->with(['donante', 'decididoPor', 'renglones'])
            ->orderByDesc('recibida_en')
            ->orderByDesc('id');

        $this->aplicarRangoFechas($query, 'recibida_en', $filtros);

        $estado = $this->filtroTexto($filtros, 'estado');

        if ($estado !== null && array_key_exists($estado, Donacion::estados())) {
            $query->where('estado', $estado);
        }

        if ($entidad = $this->filtroEntero($filtros, 'entidad')) {
            $query->where('donante_id', $entidad);
        }

        $filas = $query->get()->map(function (Donacion $donacion): array {
            $renglones = $donacion->renglones;

            return [
                'id' => $donacion->id,
                'donante' => $donacion->donante?->nombre ?? '—',
                'tipo' => $donacion->etiquetaTipo(),
                'renglones' => $renglones->isEmpty()
                    ? '—'
                    : $renglones->count().' · '.$renglones->map(
                        static fn (RenglonDonacion $renglon): string => $renglon->etiquetaTipo()
                    )->unique()->implode(', '),
                'estado' => $donacion->etiquetaEstado(),
                'moneda' => $donacion->etiquetaMoneda() ?? '—',
                'monto' => $donacion->monto !== null
                    ? number_format((float) $donacion->monto, 2, ',', '.')
                    : '—',
                'recibida' => $this->fecha($donacion->recibida_en),
                'decidida' => $this->fecha($donacion->decidida_en),
                'decidida_por' => $donacion->decididoPor?->nombre_completo ?? '—',
            ];
        })->all();

        return [
            'titulo' => 'Reporte de donaciones',
            'descripcion' => 'Donaciones recibidas y su decisión, con importes separados por moneda.',
            'filtros' => $this->resumenFiltros($filtros, Donacion::estados(), 'Donante'),
            'columnas' => [
                ['key' => 'id', 'label' => 'ID', 'width' => 8],
                ['key' => 'donante', 'label' => 'Donante', 'width' => 32],
                ['key' => 'tipo', 'label' => 'Tipo', 'width' => 16],
                ['key' => 'renglones', 'label' => 'Renglones', 'width' => 30],
                ['key' => 'estado', 'label' => 'Estado', 'width' => 14],
                ['key' => 'moneda', 'label' => 'Moneda', 'width' => 12],
                ['key' => 'monto', 'label' => 'Monto', 'width' => 14],
                ['key' => 'recibida', 'label' => 'Recibida', 'width' => 18],
                ['key' => 'decidida', 'label' => 'Decidida', 'width' => 18],
                ['key' => 'decidida_por', 'label' => 'Decidida por', 'width' => 28],
            ],
            'filas' => $filas,
        ];
    }

    /**
     * @param  array<string, mixed>  $filtros
     * @return array<string, mixed>
     */
    private function sanciones(array $filtros): array
    {
        $query = Sancion::query()
            ->with(['incidencia.lector', 'decididoPor'])
            ->orderByDesc('aplicada_en')
            ->orderByDesc('id');

        $this->aplicarRangoFechas($query, 'aplicada_en', $filtros);

        $estado = $this->filtroTexto($filtros, 'estado');

        if ($estado !== null && array_key_exists($estado, Sancion::estados())) {
            $query->where('estado', $estado);
        }

        if ($entidad = $this->filtroEntero($filtros, 'entidad')) {
            $query->whereHas('incidencia', function (Builder $incidencia) use ($entidad): void {
                $incidencia->where('lector_id', $entidad);
            });
        }

        $filas = $query->get()->map(function (Sancion $sancion): array {
            return [
                'id' => $sancion->id,
                'lector' => $sancion->incidencia?->lector?->nombre_completo ?? '—',
                'conducta' => $sancion->conducta_instantanea,
                'gravedad' => $sancion->etiquetaGravedad(),
                'medida' => $sancion->etiquetaMedida(),
                'aplicada' => $this->fecha($sancion->aplicada_en),
                'vence' => $this->fecha($sancion->vence_en),
                'estado' => $sancion->etiquetaEstado(),
                'decidida_por' => $sancion->decididoPor?->nombre_completo ?? '—',
            ];
        })->all();

        return [
            'titulo' => 'Reporte de sanciones',
            'descripcion' => 'Sanciones aplicadas por el Director, con su medida y vigencia.',
            'filtros' => $this->resumenFiltros($filtros, Sancion::estados(), 'Lector'),
            'columnas' => [
                ['key' => 'id', 'label' => 'ID', 'width' => 8],
                ['key' => 'lector', 'label' => 'Lector', 'width' => 30],
                ['key' => 'conducta', 'label' => 'Conducta', 'width' => 40],
                ['key' => 'gravedad', 'label' => 'Gravedad', 'width' => 12],
                ['key' => 'medida', 'label' => 'Medida', 'width' => 22],
                ['key' => 'aplicada', 'label' => 'Aplicada', 'width' => 18],
                ['key' => 'vence', 'label' => 'Vence', 'width' => 18],
                ['key' => 'estado', 'label' => 'Estado', 'width' => 14],
                ['key' => 'decidida_por', 'label' => 'Decidida por', 'width' => 28],
            ],
            'filas' => $filas,
        ];
    }

    /**
     * @param Builder<*> $query
     * @param  array<string, mixed>  $filtros
     */
    private function aplicarRangoFechas(Builder $query, string $column, array $filtros): void
    {
        $desde = $this->filtroTexto($filtros, 'desde');
        $hasta = $this->filtroTexto($filtros, 'hasta');

        if ($desde !== null) {
            $query->where($column, '>=', Carbon::parse($desde)->startOfDay());
        }

        if ($hasta !== null) {
            $query->where($column, '<=', Carbon::parse($hasta)->endOfDay());
        }
    }

    /**
     * @param  array<string, mixed>  $filtros
     * @param  array<string, string>  $etiquetasEstado
     * @return array<int, array{etiqueta: string, valor: string}>
     */
    private function resumenFiltros(array $filtros, array $etiquetasEstado, string $etiquetaEntidad): array
    {
        $resumen = [];

        if ($desde = $this->filtroTexto($filtros, 'desde')) {
            $resumen[] = ['etiqueta' => 'Desde', 'valor' => Carbon::parse($desde)->format('d/m/Y')];
        }

        if ($hasta = $this->filtroTexto($filtros, 'hasta')) {
            $resumen[] = ['etiqueta' => 'Hasta', 'valor' => Carbon::parse($hasta)->format('d/m/Y')];
        }

        if ($estado = $this->filtroTexto($filtros, 'estado')) {
            $resumen[] = ['etiqueta' => 'Estado', 'valor' => $etiquetasEstado[$estado] ?? $estado];
        }

        if ($entidad = $this->filtroEntero($filtros, 'entidad')) {
            $resumen[] = ['etiqueta' => $etiquetaEntidad, 'valor' => '#'.$entidad];
        }

        return $resumen;
    }

    /**
     * @param  array<string, mixed>  $filtros
     */
    private function filtroTexto(array $filtros, string $key): ?string
    {
        $value = $filtros[$key] ?? null;

        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        return trim($value);
    }

    /**
     * @param  array<string, mixed>  $filtros
     */
    private function filtroEntero(array $filtros, string $key): ?int
    {
        $value = $filtros[$key] ?? null;

        if ($value === null || $value === '' || ! is_numeric($value) || (int) $value <= 0) {
            return null;
        }

        return (int) $value;
    }

    private function fecha(?Carbon $value): string
    {
        return $value?->format('d/m/Y H:i') ?? '—';
    }
}
