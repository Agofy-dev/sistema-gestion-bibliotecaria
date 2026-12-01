<?php

declare(strict_types=1);

namespace App\Services\Historial;

use App\Models\Donacion;
use App\Models\Incidencia;
use App\Models\Inspeccion;
use App\Models\Permiso;
use App\Models\Lectura;
use App\Models\Sancion;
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
final class ServicioHistorial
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
        'rol_id' => 'Rol',
        'primer_nombre' => 'Nombre',
        'segundo_nombre' => 'Segundo nombre',
        'primer_apellido' => 'Apellido',
        'segundo_apellido' => 'Segundo apellido',
        'cedula' => 'Cédula',
        'email' => 'Correo',
        'estado' => 'Estado',
        'titulo' => 'Título',
        'isbn' => 'ISBN',
        'descripcion' => 'Descripción',
        'monto' => 'Monto',
        'moneda' => 'Moneda',
        'observaciones_decision' => 'Observaciones de la decisión',
        'estado_operativo' => 'Estado operativo',
        'es_restringido' => 'Restringido',
        'resultado' => 'Resultado',
        'observaciones' => 'Observaciones',
        'tipo' => 'Tipo',
        'formato' => 'Formato',
        'filtros' => 'Filtros',
        'categoria' => 'Categoría',
        'donante_id' => 'Donante',
        'tipo_donante' => 'Tipo de donante',
        'telefono' => 'Teléfono',
        'correo' => 'Correo',
        'registrado_por_id' => 'Registrado por',
        'tipo_donacion' => 'Tipo de donación',
        'recibida_en' => 'Fecha de recepción',
        'decidido_por_id' => 'Decidido por',
        'decidida_en' => 'Fecha de decisión',
        'libro_id' => 'Obra',
        'donacion_id' => 'Donación',
        'lector_id' => 'Lector',
        'lectura_id' => 'Lectura',
        'ejemplar_id' => 'Ejemplar',
        'inspeccion_id' => 'Inspección',
        'inspeccionada_en' => 'Fecha de inspección',
        'ocurrida_en' => 'Fecha del hecho',
        'incidencia_id' => 'Incidencia',
        'regla_sancion_id' => 'Regla de sanción',
        'conducta' => 'Conducta',
        'gravedad' => 'Gravedad',
        'medida' => 'Medida',
        'tipo_medida' => 'Tipo de medida',
        'dias_duracion' => 'Duración (días)',
        'vence_en' => 'Vence',
        'cerrada_en' => 'Fecha de cierre',
        'cerrado_por_id' => 'Cerrado por',
        'aplicada_en' => 'Fecha de aplicación',
        'permisos' => 'Permisos',
        'permisos_restringidos' => 'Permisos restringidos',
        'conducta_instantanea' => 'Conducta registrada',
        'gravedad_instantanea' => 'Gravedad registrada',
        'medida_instantanea' => 'Medida registrada',
        'dias_duracion_instantanea' => 'Duración registrada (días)',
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
        'Usuario' => 'Usuario',
        'Libro' => 'Obra',
        'Ejemplar' => 'Ejemplar',
        'Autor' => 'Autor',
        'CategoriaLibro' => 'Categoría',
        'ColeccionLibro' => 'Colección',
        'Donante' => 'Donante',
        'Donacion' => 'Donación',
        'Lectura' => 'Lectura',
        'Inspeccion' => 'Inspección',
        'Incidencia' => 'Incidencia',
        'Sancion' => 'Sanción',
        'ReglaSancion' => 'Regla de sanción',
        'Rol' => 'Rol',
        'Permiso' => 'Permiso',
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
     * @return LengthAwarePaginator<int, EntradaHistorial>
     */
    public function paginate(array $filtros): LengthAwarePaginator
    {
        $categoria = $this->categoria($filtros);

        return $this->query($categoria, $filtros)
            ->paginate(self::PER_PAGE)
            ->withQueryString()
            ->through(fn (Model $model): EntradaHistorial => $this->map($categoria, $model));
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
            ->map(fn (Model $model): EntradaHistorial => $this->map($categoria, $model))
            ->map(fn (EntradaHistorial $entry): array => [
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
     * @return Builder<Lectura>
     */
    private function readingsQuery(array $filtros): Builder
    {
        $query = Lectura::query()
            ->finalizadas()
            ->with(['lector', 'ejemplar.libro', 'registradoPor'])
            ->orderByDesc('finalizada_en')
            ->orderByDesc('id');

        $this->applyDateRange($query, 'finalizada_en', $filtros);

        if ($usuario = $this->intFilter($filtros, 'usuario')) {
            $query->where('lector_id', $usuario);
        }

        if ($entidad = $this->intFilter($filtros, 'entidad')) {
            $query->whereKey($entidad);
        }

        return $query;
    }

    /**
     * @param  array<string, mixed>  $filtros
     * @return Builder<Inspeccion>
     */
    private function inspectionsQuery(array $filtros): Builder
    {
        $query = Inspeccion::query()
            ->with(['lectura.lector', 'lectura.ejemplar.libro', 'inspeccionadoPor', 'corrige'])
            ->orderByDesc('inspeccionada_en')
            ->orderByDesc('id');

        $this->applyDateRange($query, 'inspeccionada_en', $filtros);

        if ($usuario = $this->intFilter($filtros, 'usuario')) {
            $query->where('inspeccionado_por_id', $usuario);
        }

        if ($entidad = $this->intFilter($filtros, 'entidad')) {
            $query->whereKey($entidad);
        }

        return $query;
    }

    /**
     * @param  array<string, mixed>  $filtros
     * @return Builder<Incidencia>
     */
    private function incidentsQuery(array $filtros): Builder
    {
        $query = Incidencia::query()
            ->with(['lector', 'registradoPor', 'sancion'])
            ->orderByDesc('ocurrida_en')
            ->orderByDesc('id');

        $this->applyDateRange($query, 'ocurrida_en', $filtros);

        if ($usuario = $this->intFilter($filtros, 'usuario')) {
            $query->where('lector_id', $usuario);
        }

        if ($entidad = $this->intFilter($filtros, 'entidad')) {
            $query->whereKey($entidad);
        }

        return $query;
    }

    /**
     * @param  array<string, mixed>  $filtros
     * @return Builder<Sancion>
     */
    private function sanctionsQuery(array $filtros): Builder
    {
        $query = Sancion::query()
            ->with(['incidencia.lector', 'decididoPor'])
            ->orderByDesc('aplicada_en')
            ->orderByDesc('id');

        $this->applyDateRange($query, 'aplicada_en', $filtros);

        if ($usuario = $this->intFilter($filtros, 'usuario')) {
            $query->whereHas('incidencia', function (Builder $incidencia) use ($usuario): void {
                $incidencia->where('lector_id', $usuario);
            });
        }

        if ($entidad = $this->intFilter($filtros, 'entidad')) {
            $query->whereKey($entidad);
        }

        return $query;
    }

    /**
     * @param  array<string, mixed>  $filtros
     * @return Builder<Donacion>
     */
    private function donationsQuery(array $filtros): Builder
    {
        $query = Donacion::query()
            ->whereNotNull('decidida_en')
            ->with(['donante', 'decididoPor'])
            ->orderByDesc('decidida_en')
            ->orderByDesc('id');

        $this->applyDateRange($query, 'decidida_en', $filtros);

        if ($usuario = $this->intFilter($filtros, 'usuario')) {
            $query->where('decidido_por_id', $usuario);
        }

        if ($entidad = $this->intFilter($filtros, 'entidad')) {
            $query->whereKey($entidad);
        }

        return $query;
    }

    private function map(string $categoria, Model $model): EntradaHistorial
    {
        return match ($categoria) {
            self::CATEGORIA_READINGS => $this->mapReading($model),
            self::CATEGORIA_INSPECTIONS => $this->mapInspection($model),
            self::CATEGORIA_INCIDENTS => $this->mapIncident($model),
            self::CATEGORIA_SANCTIONS => $this->mapSanction($model),
            self::CATEGORIA_DONATIONS => $this->mapDonacion($model),
            default => $this->mapActivity($model),
        };
    }

    private function mapActivity(Activity $activity): EntradaHistorial
    {
        $event = (string) ($activity->event ?? 'updated');
        $label = self::EVENT_LABELS[$event] ?? ucfirst($event);
        $subject = $this->subjectLabel($activity);
        $description = (string) $activity->description;

        return new EntradaHistorial(
            fecha: $this->date($activity->created_at),
            categoria: self::CATEGORIAS[self::CATEGORIA_ACTIVITY],
            titulo: $subject !== '' ? $label.' · '.$subject : $label,
            detalle: in_array($description, ['created', 'updated', 'deleted', 'restored'], true)
                ? $label.' del registro'
                : $description,
            actor: $activity->causer?->nombre_completo ?? 'Sistema',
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

    private function mapReading(Lectura $reading): EntradaHistorial
    {
        $libro = $reading->ejemplar?->libro?->titulo ?? 'Obra no disponible';

        return new EntradaHistorial(
            fecha: $this->date($reading->finalizada_en),
            categoria: self::CATEGORIAS[self::CATEGORIA_READINGS],
            titulo: 'Lectura #'.$reading->id.' finalizada',
            detalle: ($reading->lector?->nombre_completo ?? 'Lector no disponible').' · '.$libro.' · Ejemplar #'.($reading->ejemplar?->id ?? '—'),
            actor: $reading->registradoPor?->nombre_completo ?? '—',
            url: route('lecturas.mostrar', $reading),
            badgeVariant: 'success',
            badgeLabel: 'Finalizada',
        );
    }

    private function mapInspection(Inspeccion $inspection): EntradaHistorial
    {
        $reading = $inspection->lectura;
        $libro = $reading?->ejemplar?->libro?->titulo ?? 'Obra no disponible';

        return new EntradaHistorial(
            fecha: $this->date($inspection->inspeccionada_en),
            categoria: self::CATEGORIAS[self::CATEGORIA_INSPECTIONS],
            titulo: ($inspection->esCorreccion() ? 'Corrección de inspección #' : 'Inspección #').$inspection->id,
            detalle: $inspection->etiquetaResultado().' · '.($reading?->lector?->nombre_completo ?? 'Lector no disponible').' · '.$libro,
            actor: $inspection->inspeccionadoPor?->nombre_completo ?? '—',
            url: $reading !== null ? route('lecturas.mostrar', $reading) : null,
            badgeVariant: $inspection->resultado === Inspeccion::RESULTADO_CON_DANOS ? 'warning' : 'success',
            badgeLabel: $inspection->etiquetaResultado(),
        );
    }

    private function mapIncident(Incidencia $incidencia): EntradaHistorial
    {
        $descripcion = mb_strimwidth($incidencia->descripcion, 0, 120, '…');

        return new EntradaHistorial(
            fecha: $this->date($incidencia->ocurrida_en),
            categoria: self::CATEGORIAS[self::CATEGORIA_INCIDENTS],
            titulo: 'Incidencia #'.$incidencia->id.' · '.$incidencia->etiquetaEstado(),
            detalle: $descripcion.' · '.($incidencia->lector?->nombre_completo ?? 'Lector no disponible'),
            actor: $incidencia->registradoPor?->nombre_completo ?? '—',
            url: route('incidencias.mostrar', $incidencia),
            badgeVariant: match ($incidencia->estado) {
                Incidencia::ESTADO_SANCIONADA => 'danger',
                Incidencia::ESTADO_PENDIENTE => 'warning',
                default => 'neutral',
            },
            badgeLabel: $incidencia->etiquetaEstado(),
        );
    }

    private function mapSanction(Sancion $sancion): EntradaHistorial
    {
        return new EntradaHistorial(
            fecha: $this->date($sancion->aplicada_en),
            categoria: self::CATEGORIAS[self::CATEGORIA_SANCTIONS],
            titulo: 'Sanción #'.$sancion->id.' · '.$sancion->etiquetaEstado(),
            detalle: ($sancion->incidencia?->lector?->nombre_completo ?? 'Lector no disponible')
                .' · '.$sancion->conducta_instantanea
                .' · '.$sancion->etiquetaMedida(),
            actor: $sancion->decididoPor?->nombre_completo ?? '—',
            url: route('sanciones.mostrar', $sancion),
            badgeVariant: $sancion->estaActiva() ? 'danger' : 'neutral',
            badgeLabel: $sancion->etiquetaEstado(),
        );
    }

    private function mapDonacion(Donacion $donacion): EntradaHistorial
    {
        $monto = $donacion->monto !== null
            ? number_format((float) $donacion->monto, 2, ',', '.').' '.($donacion->etiquetaMoneda() ?? '')
            : $donacion->etiquetaTipo();

        return new EntradaHistorial(
            fecha: $this->date($donacion->decidida_en),
            categoria: self::CATEGORIAS[self::CATEGORIA_DONATIONS],
            titulo: 'Donación #'.$donacion->id.' · '.$donacion->etiquetaEstado(),
            detalle: ($donacion->donante?->nombre ?? 'Donante no disponible').' · '.$donacion->etiquetaTipo().' · '.$monto,
            actor: $donacion->decididoPor?->nombre_completo ?? '—',
            url: route('donaciones.mostrar', $donacion),
            badgeVariant: $donacion->estaAceptada() ? 'success' : 'danger',
            badgeLabel: $donacion->etiquetaEstado(),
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
            'Usuario' => $subject?->nombre_completo,
            'Libro' => $subject?->titulo,
            'Donacion' => $subject?->descripcion,
            'Incidencia' => $subject?->descripcion,
            'Sancion' => $subject?->conducta_instantanea,
            'ReglaSancion' => $subject?->conducta,
            'Rol' => $subject?->nombre,
            'Permiso' => $subject?->codigo,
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

        if (is_array($value) && in_array($key, ['permisos', 'permisos_restringidos'], true)) {
            $labels = Permiso::query()
                ->whereIn('codigo', array_filter($value, 'is_string'))
                ->get()
                ->map(static fn (Permiso $permiso): string => $permiso->etiqueta())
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
