<?php

declare(strict_types=1);

namespace App\Services\Reports;

use App\Models\BookCopy;
use App\Models\Donation;
use App\Models\Inspection;
use App\Models\Reading;
use App\Models\Sanction;
use App\Services\History\HistoryService;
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
    public const TIPO_READINGS = 'readings';

    public const TIPO_INVENTORY = 'inventory';

    public const TIPO_DONATIONS = 'donations';

    public const TIPO_SANCTIONS = 'sanctions';

    public const TIPO_HISTORY = 'history';

    /**
     * Tipos visibles en la pantalla de reportes (CU-18).
     *
     * `history` es un tipo de exportación interno de CU-19: reutiliza el mismo
     * generador pero no aparece en el selector de reportes.
     *
     * @var array<string, string>
     */
    public const TIPOS = [
        self::TIPO_READINGS => 'Lecturas en sala',
        self::TIPO_INVENTORY => 'Estado del acervo',
        self::TIPO_DONATIONS => 'Donaciones',
        self::TIPO_SANCTIONS => 'Sanciones',
    ];

    /**
     * @var array<string, string>
     */
    private const READING_STATUSES = [
        'active' => 'En sala',
        'finalized' => 'Finalizada',
    ];

    /**
     * @var array<string, string>
     */
    private const INVENTORY_STATUSES = [
        BookCopy::STATUS_ACTIVO => 'Activo',
        BookCopy::STATUS_PERDIDO => 'Perdido',
        BookCopy::STATUS_DE_BAJA => 'De baja',
    ];

    public function __construct(private ?HistoryService $history = null) {}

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
            self::TIPO_READINGS => $this->readings($filtros),
            self::TIPO_INVENTORY => $this->inventory($filtros),
            self::TIPO_DONATIONS => $this->donations($filtros),
            self::TIPO_SANCTIONS => $this->sanctions($filtros),
            self::TIPO_HISTORY => $this->historyService()->exportData($filtros),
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
            self::TIPO_READINGS => self::READING_STATUSES,
            self::TIPO_INVENTORY => self::INVENTORY_STATUSES,
            self::TIPO_DONATIONS => Donation::statuses(),
            self::TIPO_SANCTIONS => Sanction::statuses(),
            default => [],
        };
    }

    private function historyService(): HistoryService
    {
        return $this->history ??= app(HistoryService::class);
    }

    /**
     * @param  array<string, mixed>  $filtros
     * @return array<string, mixed>
     */
    private function readings(array $filtros): array
    {
        $query = Reading::query()
            ->with(['reader', 'bookCopy.book', 'registeredBy'])
            ->orderByDesc('started_at')
            ->orderByDesc('id');

        $this->applyDateRange($query, 'started_at', $filtros);

        $estado = $this->stringFilter($filtros, 'estado');

        if ($estado === 'active') {
            $query->whereNull('finalized_at');
        } elseif ($estado === 'finalized') {
            $query->whereNotNull('finalized_at');
        }

        if ($entidad = $this->intFilter($filtros, 'entidad')) {
            $query->where('reader_user_id', $entidad);
        }

        $filas = $query->get()->map(function (Reading $reading): array {
            return [
                'id' => $reading->id,
                'lector' => $reading->reader?->full_name ?? '—',
                'obra' => $reading->bookCopy?->book?->title ?? '—',
                'ejemplar' => $reading->bookCopy !== null ? '#'.$reading->bookCopy->id : '—',
                'inicio' => $this->date($reading->started_at),
                'fin' => $this->date($reading->finalized_at),
                'estado' => $reading->isActive() ? 'En sala' : 'Finalizada',
                'registrada_por' => $reading->registeredBy?->full_name ?? '—',
            ];
        })->all();

        return [
            'titulo' => 'Reporte de lecturas en sala',
            'descripcion' => 'Lecturas registradas, con su lector, ejemplar y estado actual.',
            'filtros' => $this->filterSummary($filtros, self::READING_STATUSES, 'Lector'),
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
    private function inventory(array $filtros): array
    {
        $activeReading = Reading::query()
            ->select('id')
            ->whereColumn('readings.book_copy_id', 'book_copies.id')
            ->whereNull('finalized_at')
            ->limit(1);

        $lastInspection = Inspection::query()
            ->from('inspections as i')
            ->select('i.result')
            ->join('readings as r', 'r.id', '=', 'i.reading_id')
            ->whereColumn('r.book_copy_id', 'book_copies.id')
            ->whereNotExists(function (QueryBuilder $correction): void {
                $correction->select(DB::raw('1'))
                    ->from('inspections as c')
                    ->whereColumn('c.corrects_inspection_id', 'i.id');
            })
            ->orderByDesc('i.inspected_at')
            ->orderByDesc('i.id')
            ->limit(1);

        $query = BookCopy::query()
            ->with(['book', 'donation'])
            ->addSelect([
                'active_reading_id' => $activeReading,
                'last_inspection_result' => $lastInspection,
            ])
            ->orderBy('book_copies.id');

        $this->applyDateRange($query, 'book_copies.created_at', $filtros);

        $estado = $this->stringFilter($filtros, 'estado');

        if ($estado !== null && array_key_exists($estado, self::INVENTORY_STATUSES)) {
            $query->where('book_copies.operational_status', $estado);
        }

        if ($entidad = $this->intFilter($filtros, 'entidad')) {
            $query->where('book_copies.book_id', $entidad);
        }

        $filas = $query->get()->map(function (BookCopy $copy): array {
            $available = $copy->operational_status === BookCopy::STATUS_ACTIVO
                && $copy->active_reading_id === null
                && ($copy->last_inspection_result === null
                    || $copy->last_inspection_result === Inspection::RESULT_BUENAS_CONDICIONES);

            return [
                'id' => $copy->id,
                'obra' => $copy->book?->title ?? '—',
                'estado' => self::INVENTORY_STATUSES[$copy->operational_status] ?? $copy->operational_status,
                'restringido' => $copy->is_restricted ? 'Sí' : 'No',
                'en_sala' => $copy->active_reading_id !== null ? 'Sí' : 'No',
                'disponible' => $available ? 'Sí' : 'No',
                'donacion' => $copy->donation !== null ? '#'.$copy->donation->id : '—',
            ];
        })->all();

        return [
            'titulo' => 'Reporte del estado del acervo',
            'descripcion' => 'Ejemplares registrados, su estado operativo y disponibilidad derivada.',
            'filtros' => $this->filterSummary($filtros, self::INVENTORY_STATUSES, 'Obra'),
            'columnas' => [
                ['key' => 'id', 'label' => 'ID', 'width' => 8],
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
    private function donations(array $filtros): array
    {
        $query = Donation::query()
            ->with(['donor', 'decidedBy'])
            ->orderByDesc('received_at')
            ->orderByDesc('id');

        $this->applyDateRange($query, 'received_at', $filtros);

        $estado = $this->stringFilter($filtros, 'estado');

        if ($estado !== null && array_key_exists($estado, Donation::statuses())) {
            $query->where('status', $estado);
        }

        if ($entidad = $this->intFilter($filtros, 'entidad')) {
            $query->where('donor_id', $entidad);
        }

        $filas = $query->get()->map(function (Donation $donation): array {
            return [
                'id' => $donation->id,
                'donante' => $donation->donor?->name ?? '—',
                'tipo' => $donation->typeLabel(),
                'estado' => $donation->statusLabel(),
                'moneda' => $donation->currencyLabel() ?? '—',
                'monto' => $donation->amount !== null
                    ? number_format((float) $donation->amount, 2, ',', '.')
                    : '—',
                'recibida' => $this->date($donation->received_at),
                'decidida' => $this->date($donation->decided_at),
                'decidida_por' => $donation->decidedBy?->full_name ?? '—',
            ];
        })->all();

        return [
            'titulo' => 'Reporte de donaciones',
            'descripcion' => 'Donaciones recibidas y su decisión, con importes separados por moneda.',
            'filtros' => $this->filterSummary($filtros, Donation::statuses(), 'Donante'),
            'columnas' => [
                ['key' => 'id', 'label' => 'ID', 'width' => 8],
                ['key' => 'donante', 'label' => 'Donante', 'width' => 32],
                ['key' => 'tipo', 'label' => 'Tipo', 'width' => 16],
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
    private function sanctions(array $filtros): array
    {
        $query = Sanction::query()
            ->with(['incident.reader', 'decidedBy'])
            ->orderByDesc('applied_at')
            ->orderByDesc('id');

        $this->applyDateRange($query, 'applied_at', $filtros);

        $estado = $this->stringFilter($filtros, 'estado');

        if ($estado !== null && array_key_exists($estado, Sanction::statuses())) {
            $query->where('status', $estado);
        }

        if ($entidad = $this->intFilter($filtros, 'entidad')) {
            $query->whereHas('incident', function (Builder $incident) use ($entidad): void {
                $incident->where('reader_user_id', $entidad);
            });
        }

        $filas = $query->get()->map(function (Sanction $sanction): array {
            return [
                'id' => $sanction->id,
                'lector' => $sanction->incident?->reader?->full_name ?? '—',
                'conducta' => $sanction->conduct_snapshot,
                'gravedad' => $sanction->severityLabel(),
                'medida' => $sanction->measureLabel(),
                'aplicada' => $this->date($sanction->applied_at),
                'vence' => $this->date($sanction->expires_at),
                'estado' => $sanction->statusLabel(),
                'decidida_por' => $sanction->decidedBy?->full_name ?? '—',
            ];
        })->all();

        return [
            'titulo' => 'Reporte de sanciones',
            'descripcion' => 'Sanciones aplicadas por el Director, con su medida y vigencia.',
            'filtros' => $this->filterSummary($filtros, Sanction::statuses(), 'Lector'),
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
    private function applyDateRange(Builder $query, string $column, array $filtros): void
    {
        $desde = $this->stringFilter($filtros, 'desde');
        $hasta = $this->stringFilter($filtros, 'hasta');

        if ($desde !== null) {
            $query->where($column, '>=', Carbon::parse($desde)->startOfDay());
        }

        if ($hasta !== null) {
            $query->where($column, '<=', Carbon::parse($hasta)->endOfDay());
        }
    }

    /**
     * @param  array<string, mixed>  $filtros
     * @param  array<string, string>  $statusLabels
     * @return array<int, array{etiqueta: string, valor: string}>
     */
    private function filterSummary(array $filtros, array $statusLabels, string $entityLabel): array
    {
        $summary = [];

        if ($desde = $this->stringFilter($filtros, 'desde')) {
            $summary[] = ['etiqueta' => 'Desde', 'valor' => Carbon::parse($desde)->format('d/m/Y')];
        }

        if ($hasta = $this->stringFilter($filtros, 'hasta')) {
            $summary[] = ['etiqueta' => 'Hasta', 'valor' => Carbon::parse($hasta)->format('d/m/Y')];
        }

        if ($estado = $this->stringFilter($filtros, 'estado')) {
            $summary[] = ['etiqueta' => 'Estado', 'valor' => $statusLabels[$estado] ?? $estado];
        }

        if ($entidad = $this->intFilter($filtros, 'entidad')) {
            $summary[] = ['etiqueta' => $entityLabel, 'valor' => '#'.$entidad];
        }

        return $summary;
    }

    /**
     * @param  array<string, mixed>  $filtros
     */
    private function stringFilter(array $filtros, string $key): ?string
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
    private function intFilter(array $filtros, string $key): ?int
    {
        $value = $filtros[$key] ?? null;

        if ($value === null || $value === '' || ! is_numeric($value) || (int) $value <= 0) {
            return null;
        }

        return (int) $value;
    }

    private function date(?Carbon $value): string
    {
        return $value?->format('d/m/Y H:i') ?? '—';
    }
}
