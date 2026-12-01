<?php

declare(strict_types=1);

namespace App\Services\History;

use App\Models\Donation;
use App\Models\Incident;
use App\Models\Inspection;
use App\Models\Permission;
use App\Models\Reading;
use App\Models\Sanction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Spatie\Activitylog\Models\Activity;

/**
 * CU-19 · Consulta histórica de solo lectura.
 *
 * La fuente principal es `activity_log` (Spatie). Las categorías de dominio
 * consultan las tablas de lecturas finalizadas, inspecciones, incidencias,
 * sanciones y donaciones decididas. Nunca escribe ni borra registros.
 */
final class HistoryService
{
    public const CATEGORIA_ACTIVITY = 'activity';

    public const CATEGORIA_READINGS = 'readings';

    public const CATEGORIA_INSPECTIONS = 'inspections';

    public const CATEGORIA_INCIDENTS = 'incidents';

    public const CATEGORIA_SANCTIONS = 'sanctions';

    public const CATEGORIA_DONATIONS = 'donations';

    /**
     * @var array<string, string>
     */
    public const CATEGORIAS = [
        self::CATEGORIA_ACTIVITY => 'Actividad administrativa',
        self::CATEGORIA_READINGS => 'Lecturas finalizadas',
        self::CATEGORIA_INSPECTIONS => 'Inspecciones',
        self::CATEGORIA_INCIDENTS => 'Incidencias',
        self::CATEGORIA_SANCTIONS => 'Sanciones',
        self::CATEGORIA_DONATIONS => 'Donaciones decididas',
    ];

    public const PER_PAGE = 20;

    /**
     * Claves que jamás se muestran ni se exportan.
     *
     * @var array<int, string>
     */
    private const SENSITIVE_KEYS = [
        'password',
        'password_confirmation',
        'remember_token',
        'token',
        'api_token',
        'secret',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    /**
     * @var array<string, string>
     */
    private const FIELD_LABELS = [
        'role_id' => 'Rol',
        'first_name' => 'Nombre',
        'middle_name' => 'Segundo nombre',
        'first_surname' => 'Apellido',
        'second_surname' => 'Segundo apellido',
        'identification_number' => 'Cédula',
        'email' => 'Correo',
        'status' => 'Estado',
        'title' => 'Título',
        'isbn' => 'ISBN',
        'description' => 'Descripción',
        'amount' => 'Monto',
        'currency' => 'Moneda',
        'decision_observations' => 'Observaciones de la decisión',
        'operational_status' => 'Estado operativo',
        'is_restricted' => 'Restringido',
        'result' => 'Resultado',
        'observations' => 'Observaciones',
        'tipo' => 'Tipo',
        'formato' => 'Formato',
        'filtros' => 'Filtros',
        'categoria' => 'Categoría',
        'donor_id' => 'Donante',
        'donor_type' => 'Tipo de donante',
        'phone' => 'Teléfono',
        'registered_by_user_id' => 'Registrado por',
        'donation_type' => 'Tipo de donación',
        'received_at' => 'Fecha de recepción',
        'decided_by_user_id' => 'Decidido por',
        'decided_at' => 'Fecha de decisión',
        'book_id' => 'Obra',
        'donation_id' => 'Donación',
        'reader_user_id' => 'Lector',
        'reading_id' => 'Lectura',
        'book_copy_id' => 'Ejemplar',
        'inspection_id' => 'Inspección',
        'inspected_at' => 'Fecha de inspección',
        'occurred_at' => 'Fecha del hecho',
        'incident_id' => 'Incidencia',
        'sanction_rule_id' => 'Regla de sanción',
        'conduct' => 'Conducta',
        'severity' => 'Gravedad',
        'measure' => 'Medida',
        'measure_type' => 'Tipo de medida',
        'duration_days' => 'Duración (días)',
        'expires_at' => 'Vence',
        'closed_at' => 'Fecha de cierre',
        'closed_by_user_id' => 'Cerrado por',
        'applied_at' => 'Fecha de aplicación',
        'permissions' => 'Permisos',
        'restricted_permissions' => 'Permisos restringidos',
        'conduct_snapshot' => 'Conducta registrada',
        'severity_snapshot' => 'Gravedad registrada',
        'measure_snapshot' => 'Medida registrada',
        'duration_days_snapshot' => 'Duración registrada (días)',
    ];

    /**
     * @var array<string, string>
     */
    private const EVENT_LABELS = [
        'created' => 'Alta',
        'updated' => 'Modificación',
        'deleted' => 'Baja',
        'export' => 'Exportación',
        'restored' => 'Restauración',
    ];

    /**
     * Nombres en español de los modelos que aparecen en `activity_log`.
     *
     * @var array<string, string>
     */
    private const SUBJECT_LABELS = [
        'User' => 'Usuario',
        'Book' => 'Obra',
        'BookCopy' => 'Ejemplar',
        'Author' => 'Autor',
        'BookCategory' => 'Categoría',
        'BookCollection' => 'Colección',
        'Donor' => 'Donante',
        'Donation' => 'Donación',
        'Reading' => 'Lectura',
        'Inspection' => 'Inspección',
        'Incident' => 'Incidencia',
        'Sanction' => 'Sanción',
        'SanctionRule' => 'Regla de sanción',
        'Role' => 'Rol',
        'Permission' => 'Permiso',
    ];

    /**
     * @param  array<string, mixed>  $filtros
     */
    public function categoria(array $filtros): string
    {
        $categoria = $filtros['categoria'] ?? self::CATEGORIA_ACTIVITY;

        return is_string($categoria) && array_key_exists($categoria, self::CATEGORIAS)
            ? $categoria
            : self::CATEGORIA_ACTIVITY;
    }

    /**
     * @param  array<string, mixed>  $filtros
     * @return LengthAwarePaginator<int, HistoryEntry>
     */
    public function paginate(array $filtros): LengthAwarePaginator
    {
        $categoria = $this->categoria($filtros);

        return $this->query($categoria, $filtros)
            ->paginate(self::PER_PAGE)
            ->withQueryString()
            ->through(fn (Model $model): HistoryEntry => $this->map($categoria, $model));
    }

    /**
     * Datos completos para exportar con `GeneradorReportes`.
     *
     * @param  array<string, mixed>  $filtros
     * @return array<string, mixed>
     */
    public function exportData(array $filtros): array
    {
        $categoria = $this->categoria($filtros);

        $filas = $this->query($categoria, $filtros)
            ->get()
            ->map(fn (Model $model): HistoryEntry => $this->map($categoria, $model))
            ->map(fn (HistoryEntry $entry): array => [
                'fecha' => $entry->fecha,
                'categoria' => $entry->categoria,
                'evento' => $entry->badgeLabel,
                'detalle' => trim($entry->titulo.' — '.$entry->detalle),
                'actor' => $entry->actor,
                'cambios' => $this->changesAsText($entry->cambios),
            ])
            ->all();

        return [
            'titulo' => 'Historial · '.self::CATEGORIAS[$categoria],
            'descripcion' => 'Consulta histórica de solo lectura (CU-19). No se editan ni borran registros desde este reporte.',
            'filtros' => $this->filterSummary($filtros, $categoria),
            'columnas' => [
                ['key' => 'fecha', 'label' => 'Fecha', 'width' => 18],
                ['key' => 'categoria', 'label' => 'Categoría', 'width' => 24],
                ['key' => 'evento', 'label' => 'Evento', 'width' => 16],
                ['key' => 'detalle', 'label' => 'Detalle', 'width' => 52],
                ['key' => 'actor', 'label' => 'Responsable', 'width' => 26],
                ['key' => 'cambios', 'label' => 'Cambios', 'width' => 52],
            ],
            'filas' => $filas,
        ];
    }

    /**
     * @param  array<string, mixed>  $filtros
     * @return Builder<Model>
     */
    private function query(string $categoria, array $filtros): Builder
    {
        return match ($categoria) {
            self::CATEGORIA_READINGS => $this->readingsQuery($filtros),
            self::CATEGORIA_INSPECTIONS => $this->inspectionsQuery($filtros),
            self::CATEGORIA_INCIDENTS => $this->incidentsQuery($filtros),
            self::CATEGORIA_SANCTIONS => $this->sanctionsQuery($filtros),
            self::CATEGORIA_DONATIONS => $this->donationsQuery($filtros),
            default => $this->activityQuery($filtros),
        };
    }

    /**
     * @param  array<string, mixed>  $filtros
     * @return Builder<Activity>
     */
    private function activityQuery(array $filtros): Builder
    {
        $query = Activity::query()
            ->with(['causer', 'subject'])
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        $this->applyDateRange($query, 'created_at', $filtros);

        if ($usuario = $this->intFilter($filtros, 'usuario')) {
            $query->where('causer_id', $usuario);
        }

        if ($evento = $this->stringFilter($filtros, 'evento')) {
            $query->where('event', $evento);
        }

        if ($entidad = $this->stringFilter($filtros, 'entidad')) {
            if (ctype_digit($entidad)) {
                $query->where('subject_id', (int) $entidad);
            } else {
                $query->where('subject_type', 'like', '%'.$entidad.'%');
            }
        }

        return $query;
    }

    /**
     * @param  array<string, mixed>  $filtros
     * @return Builder<Reading>
     */
    private function readingsQuery(array $filtros): Builder
    {
        $query = Reading::query()
            ->finalized()
            ->with(['reader', 'bookCopy.book', 'registeredBy'])
            ->orderByDesc('finalized_at')
            ->orderByDesc('id');

        $this->applyDateRange($query, 'finalized_at', $filtros);

        if ($usuario = $this->intFilter($filtros, 'usuario')) {
            $query->where('reader_user_id', $usuario);
        }

        if ($entidad = $this->intFilter($filtros, 'entidad')) {
            $query->whereKey($entidad);
        }

        return $query;
    }

    /**
     * @param  array<string, mixed>  $filtros
     * @return Builder<Inspection>
     */
    private function inspectionsQuery(array $filtros): Builder
    {
        $query = Inspection::query()
            ->with(['reading.reader', 'reading.bookCopy.book', 'inspectedBy', 'corrects'])
            ->orderByDesc('inspected_at')
            ->orderByDesc('id');

        $this->applyDateRange($query, 'inspected_at', $filtros);

        if ($usuario = $this->intFilter($filtros, 'usuario')) {
            $query->where('inspected_by_user_id', $usuario);
        }

        if ($entidad = $this->intFilter($filtros, 'entidad')) {
            $query->whereKey($entidad);
        }

        return $query;
    }

    /**
     * @param  array<string, mixed>  $filtros
     * @return Builder<Incident>
     */
    private function incidentsQuery(array $filtros): Builder
    {
        $query = Incident::query()
            ->with(['reader', 'registeredBy', 'sanction'])
            ->orderByDesc('occurred_at')
            ->orderByDesc('id');

        $this->applyDateRange($query, 'occurred_at', $filtros);

        if ($usuario = $this->intFilter($filtros, 'usuario')) {
            $query->where('reader_user_id', $usuario);
        }

        if ($entidad = $this->intFilter($filtros, 'entidad')) {
            $query->whereKey($entidad);
        }

        return $query;
    }

    /**
     * @param  array<string, mixed>  $filtros
     * @return Builder<Sanction>
     */
    private function sanctionsQuery(array $filtros): Builder
    {
        $query = Sanction::query()
            ->with(['incident.reader', 'decidedBy'])
            ->orderByDesc('applied_at')
            ->orderByDesc('id');

        $this->applyDateRange($query, 'applied_at', $filtros);

        if ($usuario = $this->intFilter($filtros, 'usuario')) {
            $query->whereHas('incident', function (Builder $incident) use ($usuario): void {
                $incident->where('reader_user_id', $usuario);
            });
        }

        if ($entidad = $this->intFilter($filtros, 'entidad')) {
            $query->whereKey($entidad);
        }

        return $query;
    }

    /**
     * @param  array<string, mixed>  $filtros
     * @return Builder<Donation>
     */
    private function donationsQuery(array $filtros): Builder
    {
        $query = Donation::query()
            ->whereNotNull('decided_at')
            ->with(['donor', 'decidedBy'])
            ->orderByDesc('decided_at')
            ->orderByDesc('id');

        $this->applyDateRange($query, 'decided_at', $filtros);

        if ($usuario = $this->intFilter($filtros, 'usuario')) {
            $query->where('decided_by_user_id', $usuario);
        }

        if ($entidad = $this->intFilter($filtros, 'entidad')) {
            $query->whereKey($entidad);
        }

        return $query;
    }

    private function map(string $categoria, Model $model): HistoryEntry
    {
        return match ($categoria) {
            self::CATEGORIA_READINGS => $this->mapReading($model),
            self::CATEGORIA_INSPECTIONS => $this->mapInspection($model),
            self::CATEGORIA_INCIDENTS => $this->mapIncident($model),
            self::CATEGORIA_SANCTIONS => $this->mapSanction($model),
            self::CATEGORIA_DONATIONS => $this->mapDonation($model),
            default => $this->mapActivity($model),
        };
    }

    private function mapActivity(Activity $activity): HistoryEntry
    {
        $event = (string) ($activity->event ?? 'updated');
        $label = self::EVENT_LABELS[$event] ?? ucfirst($event);
        $subject = $this->subjectLabel($activity);
        $description = (string) $activity->description;

        return new HistoryEntry(
            fecha: $this->date($activity->created_at),
            categoria: self::CATEGORIAS[self::CATEGORIA_ACTIVITY],
            titulo: $subject !== '' ? $label.' · '.$subject : $label,
            detalle: in_array($description, ['created', 'updated', 'deleted', 'restored'], true)
                ? $label.' del registro'
                : $description,
            actor: $activity->causer?->full_name ?? 'Sistema',
            url: null,
            badgeVariant: match ($event) {
                'created' => 'success',
                'deleted' => 'danger',
                'export' => 'info',
                default => 'neutral',
            },
            badgeLabel: $label,
            cambios: $this->changes($activity),
        );
    }

    private function mapReading(Reading $reading): HistoryEntry
    {
        $book = $reading->bookCopy?->book?->title ?? 'Obra no disponible';

        return new HistoryEntry(
            fecha: $this->date($reading->finalized_at),
            categoria: self::CATEGORIAS[self::CATEGORIA_READINGS],
            titulo: 'Lectura #'.$reading->id.' finalizada',
            detalle: ($reading->reader?->full_name ?? 'Lector no disponible').' · '.$book.' · Ejemplar #'.($reading->bookCopy?->id ?? '—'),
            actor: $reading->registeredBy?->full_name ?? '—',
            url: route('readings.show', $reading),
            badgeVariant: 'success',
            badgeLabel: 'Finalizada',
        );
    }

    private function mapInspection(Inspection $inspection): HistoryEntry
    {
        $reading = $inspection->reading;
        $book = $reading?->bookCopy?->book?->title ?? 'Obra no disponible';

        return new HistoryEntry(
            fecha: $this->date($inspection->inspected_at),
            categoria: self::CATEGORIAS[self::CATEGORIA_INSPECTIONS],
            titulo: ($inspection->isCorrection() ? 'Corrección de inspección #' : 'Inspección #').$inspection->id,
            detalle: $inspection->resultLabel().' · '.($reading?->reader?->full_name ?? 'Lector no disponible').' · '.$book,
            actor: $inspection->inspectedBy?->full_name ?? '—',
            url: $reading !== null ? route('readings.show', $reading) : null,
            badgeVariant: $inspection->result === Inspection::RESULT_CON_DANOS ? 'warning' : 'success',
            badgeLabel: $inspection->resultLabel(),
        );
    }

    private function mapIncident(Incident $incident): HistoryEntry
    {
        $descripcion = mb_strimwidth($incident->description, 0, 120, '…');

        return new HistoryEntry(
            fecha: $this->date($incident->occurred_at),
            categoria: self::CATEGORIAS[self::CATEGORIA_INCIDENTS],
            titulo: 'Incidencia #'.$incident->id.' · '.$incident->statusLabel(),
            detalle: $descripcion.' · '.($incident->reader?->full_name ?? 'Lector no disponible'),
            actor: $incident->registeredBy?->full_name ?? '—',
            url: route('incidents.show', $incident),
            badgeVariant: match ($incident->status) {
                Incident::STATUS_SANCIONADA => 'danger',
                Incident::STATUS_PENDIENTE => 'warning',
                default => 'neutral',
            },
            badgeLabel: $incident->statusLabel(),
        );
    }

    private function mapSanction(Sanction $sanction): HistoryEntry
    {
        return new HistoryEntry(
            fecha: $this->date($sanction->applied_at),
            categoria: self::CATEGORIAS[self::CATEGORIA_SANCTIONS],
            titulo: 'Sanción #'.$sanction->id.' · '.$sanction->statusLabel(),
            detalle: ($sanction->incident?->reader?->full_name ?? 'Lector no disponible')
                .' · '.$sanction->conduct_snapshot
                .' · '.$sanction->measureLabel(),
            actor: $sanction->decidedBy?->full_name ?? '—',
            url: route('sanctions.show', $sanction),
            badgeVariant: $sanction->isActive() ? 'danger' : 'neutral',
            badgeLabel: $sanction->statusLabel(),
        );
    }

    private function mapDonation(Donation $donation): HistoryEntry
    {
        $amount = $donation->amount !== null
            ? number_format((float) $donation->amount, 2, ',', '.').' '.($donation->currencyLabel() ?? '')
            : $donation->typeLabel();

        return new HistoryEntry(
            fecha: $this->date($donation->decided_at),
            categoria: self::CATEGORIAS[self::CATEGORIA_DONATIONS],
            titulo: 'Donación #'.$donation->id.' · '.$donation->statusLabel(),
            detalle: ($donation->donor?->name ?? 'Donante no disponible').' · '.$donation->typeLabel().' · '.$amount,
            actor: $donation->decidedBy?->full_name ?? '—',
            url: route('donations.show', $donation),
            badgeVariant: $donation->isAccepted() ? 'success' : 'danger',
            badgeLabel: $donation->statusLabel(),
        );
    }

    private function subjectLabel(Activity $activity): string
    {
        if ($activity->subject_type === null) {
            return '';
        }

        $type = class_basename((string) $activity->subject_type);
        $subject = $activity->subject;

        $description = match ($type) {
            'User' => $subject?->full_name,
            'Book' => $subject?->title,
            'Donation' => $subject?->description,
            'Incident' => $subject?->description,
            'Sanction' => $subject?->conduct_snapshot,
            'SanctionRule' => $subject?->conduct,
            'Role', 'Permission' => $subject?->name,
            default => null,
        };

        $base = self::SUBJECT_LABELS[$type] ?? 'Registro';
        $id = $activity->subject_id !== null ? '#'.$activity->subject_id : '';

        return $description !== null && $description !== ''
            ? trim($base.' '.$id.' · '.mb_strimwidth((string) $description, 0, 80, '…'))
            : trim($base.' '.$id);
    }

    /**
     * Diferencias legibles y sin datos sensibles.
     *
     * @return array<int, array{campo: string, etiqueta: string, antiguo: string, nuevo: string}>
     */
    private function changes(Activity $activity): array
    {
        $properties = $this->sanitize($activity->properties->toArray());

        $old = is_array($properties['old'] ?? null) ? $properties['old'] : [];
        $new = is_array($properties['attributes'] ?? null) ? $properties['attributes'] : [];

        $keys = array_unique(array_merge(array_keys($old), array_keys($new)));
        $changes = [];

        if ($keys === []) {
            // Eventos personalizados (p. ej. exportaciones): sus propiedades son
            // el detalle del suceso, no un diff.
            foreach ($properties as $key => $value) {
                if (in_array($key, ['old', 'attributes'], true)) {
                    continue;
                }

                $changes[] = [
                    'campo' => (string) $key,
                    'etiqueta' => self::FIELD_LABELS[$key] ?? (string) $key,
                    'antiguo' => '—',
                    'nuevo' => $this->stringify($value, (string) $key),
                ];
            }

            return $changes;
        }

        foreach ($keys as $key) {
            $before = $this->stringify($old[$key] ?? null, (string) $key);
            $after = $this->stringify($new[$key] ?? null, (string) $key);

            if ($before === $after) {
                continue;
            }

            $changes[] = [
                'campo' => (string) $key,
                'etiqueta' => self::FIELD_LABELS[$key] ?? (string) $key,
                'antiguo' => $before,
                'nuevo' => $after,
            ];
        }

        return $changes;
    }

    /**
     * Elimina recursivamente claves sensibles.
     */
    private function sanitize(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        $clean = [];

        foreach ($value as $key => $item) {
            if (is_string($key) && $this->isSensitive($key)) {
                continue;
            }

            $clean[$key] = $this->sanitize($item);
        }

        return $clean;
    }

    private function isSensitive(string $key): bool
    {
        $normalized = strtolower($key);

        foreach (self::SENSITIVE_KEYS as $sensitive) {
            if ($normalized === $sensitive || str_contains($normalized, 'password') || str_contains($normalized, 'token')) {
                return true;
            }
        }

        return false;
    }

    private function stringify(mixed $value, ?string $key = null): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        if (is_bool($value)) {
            return $value ? 'Sí' : 'No';
        }

        if (is_array($value) && in_array($key, ['permissions', 'restricted_permissions'], true)) {
            $labels = Permission::query()
                ->whereIn('name', array_filter($value, 'is_string'))
                ->get()
                ->map(static fn (Permission $permission): string => $permission->label())
                ->all();

            return $labels === [] ? '—' : implode(', ', $labels);
        }

        if (is_scalar($value)) {
            return (string) $value;
        }

        $encoded = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return $encoded === false ? '—' : mb_strimwidth($encoded, 0, 300, '…');
    }

    /**
     * @param  array<int, array{campo: string, etiqueta: string, antiguo: string, nuevo: string}>  $changes
     */
    private function changesAsText(array $changes): string
    {
        return (new Collection($changes))
            ->map(fn (array $change): string => $change['etiqueta'].': '.$change['antiguo'].' → '.$change['nuevo'])
            ->implode('; ');
    }

    /**
     * @param  array<string, mixed>  $filtros
     * @return array<int, array{etiqueta: string, valor: string}>
     */
    private function filterSummary(array $filtros, string $categoria): array
    {
        $summary = [
            ['etiqueta' => 'Categoría', 'valor' => self::CATEGORIAS[$categoria]],
        ];

        if ($desde = $this->stringFilter($filtros, 'desde')) {
            $summary[] = ['etiqueta' => 'Desde', 'valor' => Carbon::parse($desde)->format('d/m/Y')];
        }

        if ($hasta = $this->stringFilter($filtros, 'hasta')) {
            $summary[] = ['etiqueta' => 'Hasta', 'valor' => Carbon::parse($hasta)->format('d/m/Y')];
        }

        if ($usuario = $this->intFilter($filtros, 'usuario')) {
            $summary[] = ['etiqueta' => 'Usuario', 'valor' => '#'.$usuario];
        }

        if ($evento = $this->stringFilter($filtros, 'evento')) {
            $summary[] = ['etiqueta' => 'Evento', 'valor' => self::EVENT_LABELS[$evento] ?? $evento];
        }

        if ($entidad = $this->stringFilter($filtros, 'entidad')) {
            $summary[] = ['etiqueta' => 'Entidad', 'valor' => $entidad];
        }

        return $summary;
    }

    /**
     * @param Builder<*> $query
     * @param  array<string, mixed>  $filtros
     */
    private function applyDateRange(Builder $query, string $column, array $filtros): void
    {
        if ($desde = $this->stringFilter($filtros, 'desde')) {
            $query->where($column, '>=', Carbon::parse($desde)->startOfDay());
        }

        if ($hasta = $this->stringFilter($filtros, 'hasta')) {
            $query->where($column, '<=', Carbon::parse($hasta)->endOfDay());
        }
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
