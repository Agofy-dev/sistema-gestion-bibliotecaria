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
    public const CATEGORIA_ACTIVIDAD = 'actividad';

    public const CATEGORIA_LECTURAS = 'lecturas';

    public const CATEGORIA_INSPECCIONES = 'inspecciones';

    public const CATEGORIA_INCIDENCIAS = 'incidencias';

    public const CATEGORIA_SANCIONES = 'sanciones';

    public const CATEGORIA_DONACIONES = 'donaciones';

    /**
     * @var array<string, string>
     */
    public const CATEGORIAS = [
        self::CATEGORIA_ACTIVIDAD => 'Actividad administrativa',
        self::CATEGORIA_LECTURAS => 'Lecturas finalizadas',
        self::CATEGORIA_INSPECCIONES => 'Inspecciones',
        self::CATEGORIA_INCIDENCIAS => 'Incidencias',
        self::CATEGORIA_SANCIONES => 'Sanciones',
        self::CATEGORIA_DONACIONES => 'Donaciones decididas',
    ];

    public const POR_PAGINA = 20;

    /**
     * Claves que jamás se muestran ni se exportan.
     *
     * @var array<int, string>
     */
    private const CLAVES_SENSIBLES = [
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
    private const ETIQUETAS_CAMPOS = [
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
        'cota' => 'Cota',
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
    private const ETIQUETAS_EVENTOS = [
        'created' => 'Alta',
        'updated' => 'Modificación',
        'deleted' => 'Baja',
        'exportacion' => 'Exportación',
        'restored' => 'Restauración',
    ];

    /**
     * Nombres en español de los modelos que aparecen en `activity_log`.
     *
     * @var array<string, string>
     */
    private const ETIQUETAS_SUJETOS = [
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
        $categoria = $filtros['categoria'] ?? self::CATEGORIA_ACTIVIDAD;

        return is_string($categoria) && array_key_exists($categoria, self::CATEGORIAS)
            ? $categoria
            : self::CATEGORIA_ACTIVIDAD;
    }

    /**
     * @param  array<string, mixed>  $filtros
     * @return LengthAwarePaginator<int, EntradaHistorial>
     */
    public function paginar(array $filtros): LengthAwarePaginator
    {
        $categoria = $this->categoria($filtros);

        return $this->consulta($categoria, $filtros)
            ->paginate(self::POR_PAGINA)
            ->withQueryString()
            ->through(fn (Model $model): EntradaHistorial => $this->mapear($categoria, $model));
    }

    /**
     * Datos completos para exportar con `GeneradorReportes`.
     *
     * @param  array<string, mixed>  $filtros
     * @return array<string, mixed>
     */
    public function datosExportacion(array $filtros): array
    {
        $categoria = $this->categoria($filtros);

        $filas = $this->consulta($categoria, $filtros)
            ->get()
            ->map(fn (Model $model): EntradaHistorial => $this->mapear($categoria, $model))
            ->map(fn (EntradaHistorial $entrada): array => [
                'fecha' => $entrada->fecha,
                'categoria' => $entrada->categoria,
                'evento' => $entrada->etiqueta,
                'detalle' => trim($entrada->titulo.' — '.$entrada->detalle),
                'actor' => $entrada->actor,
                'cambios' => $this->cambiosComoTexto($entrada->cambios),
            ])
            ->all();

        return [
            'titulo' => 'Historial · '.self::CATEGORIAS[$categoria],
            'descripcion' => 'Consulta histórica de solo lectura (CU-19). No se editan ni borran registros desde este reporte.',
            'filtros' => $this->resumenFiltros($filtros, $categoria),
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
    private function consulta(string $categoria, array $filtros): Builder
    {
        return match ($categoria) {
            self::CATEGORIA_LECTURAS => $this->consultaLecturas($filtros),
            self::CATEGORIA_INSPECCIONES => $this->consultaInspecciones($filtros),
            self::CATEGORIA_INCIDENCIAS => $this->consultaIncidencias($filtros),
            self::CATEGORIA_SANCIONES => $this->consultaSanciones($filtros),
            self::CATEGORIA_DONACIONES => $this->consultaDonaciones($filtros),
            default => $this->consultaActividad($filtros),
        };
    }

    /**
     * @param  array<string, mixed>  $filtros
     * @return Builder<Activity>
     */
    private function consultaActividad(array $filtros): Builder
    {
        $query = Activity::query()
            ->with(['causer', 'subject'])
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        $this->aplicarRangoFechas($query, 'created_at', $filtros);

        if ($usuario = $this->filtroEntero($filtros, 'usuario')) {
            $query->where('causer_id', $usuario);
        }

        if ($evento = $this->filtroTexto($filtros, 'evento')) {
            $query->where('event', $evento);
        }

        if ($entidad = $this->filtroTexto($filtros, 'entidad')) {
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
    private function consultaLecturas(array $filtros): Builder
    {
        $query = Lectura::query()
            ->finalizadas()
            ->with(['lector', 'ejemplar.libro', 'registradoPor'])
            ->orderByDesc('finalizada_en')
            ->orderByDesc('id');

        $this->aplicarRangoFechas($query, 'finalizada_en', $filtros);

        if ($usuario = $this->filtroEntero($filtros, 'usuario')) {
            $query->where('lector_id', $usuario);
        }

        if ($entidad = $this->filtroEntero($filtros, 'entidad')) {
            $query->whereKey($entidad);
        }

        return $query;
    }

    /**
     * @param  array<string, mixed>  $filtros
     * @return Builder<Inspeccion>
     */
    private function consultaInspecciones(array $filtros): Builder
    {
        $query = Inspeccion::query()
            ->with(['lectura.lector', 'lectura.ejemplar.libro', 'inspeccionadoPor', 'corrige'])
            ->orderByDesc('inspeccionada_en')
            ->orderByDesc('id');

        $this->aplicarRangoFechas($query, 'inspeccionada_en', $filtros);

        if ($usuario = $this->filtroEntero($filtros, 'usuario')) {
            $query->where('inspeccionado_por_id', $usuario);
        }

        if ($entidad = $this->filtroEntero($filtros, 'entidad')) {
            $query->whereKey($entidad);
        }

        return $query;
    }

    /**
     * @param  array<string, mixed>  $filtros
     * @return Builder<Incidencia>
     */
    private function consultaIncidencias(array $filtros): Builder
    {
        $query = Incidencia::query()
            ->with(['lector', 'registradoPor', 'sancion'])
            ->orderByDesc('ocurrida_en')
            ->orderByDesc('id');

        $this->aplicarRangoFechas($query, 'ocurrida_en', $filtros);

        if ($usuario = $this->filtroEntero($filtros, 'usuario')) {
            $query->where('lector_id', $usuario);
        }

        if ($entidad = $this->filtroEntero($filtros, 'entidad')) {
            $query->whereKey($entidad);
        }

        return $query;
    }

    /**
     * @param  array<string, mixed>  $filtros
     * @return Builder<Sancion>
     */
    private function consultaSanciones(array $filtros): Builder
    {
        $query = Sancion::query()
            ->with(['incidencia.lector', 'decididoPor'])
            ->orderByDesc('aplicada_en')
            ->orderByDesc('id');

        $this->aplicarRangoFechas($query, 'aplicada_en', $filtros);

        if ($usuario = $this->filtroEntero($filtros, 'usuario')) {
            $query->whereHas('incidencia', function (Builder $incidencia) use ($usuario): void {
                $incidencia->where('lector_id', $usuario);
            });
        }

        if ($entidad = $this->filtroEntero($filtros, 'entidad')) {
            $query->whereKey($entidad);
        }

        return $query;
    }

    /**
     * @param  array<string, mixed>  $filtros
     * @return Builder<Donacion>
     */
    private function consultaDonaciones(array $filtros): Builder
    {
        $query = Donacion::query()
            ->whereNotNull('decidida_en')
            ->with(['donante', 'decididoPor'])
            ->orderByDesc('decidida_en')
            ->orderByDesc('id');

        $this->aplicarRangoFechas($query, 'decidida_en', $filtros);

        if ($usuario = $this->filtroEntero($filtros, 'usuario')) {
            $query->where('decidido_por_id', $usuario);
        }

        if ($entidad = $this->filtroEntero($filtros, 'entidad')) {
            $query->whereKey($entidad);
        }

        return $query;
    }

    private function mapear(string $categoria, Model $model): EntradaHistorial
    {
        return match ($categoria) {
            self::CATEGORIA_LECTURAS => $this->mapearLectura($model),
            self::CATEGORIA_INSPECCIONES => $this->mapearInspeccion($model),
            self::CATEGORIA_INCIDENCIAS => $this->mapearIncidencia($model),
            self::CATEGORIA_SANCIONES => $this->mapearSancion($model),
            self::CATEGORIA_DONACIONES => $this->mapearDonacion($model),
            default => $this->mapearActividad($model),
        };
    }

    private function mapearActividad(Activity $actividad): EntradaHistorial
    {
        $evento = (string) ($actividad->event ?? 'updated');
        $etiqueta = self::ETIQUETAS_EVENTOS[$evento] ?? ucfirst($evento);
        $sujeto = $this->etiquetaSujeto($actividad);
        $descripcion = (string) $actividad->description;

        return new EntradaHistorial(
            fecha: $this->fecha($actividad->created_at),
            categoria: self::CATEGORIAS[self::CATEGORIA_ACTIVIDAD],
            titulo: $sujeto !== '' ? $etiqueta.' · '.$sujeto : $etiqueta,
            detalle: in_array($descripcion, ['created', 'updated', 'deleted', 'restored'], true)
                ? $etiqueta.' del registro'
                : $descripcion,
            actor: $actividad->causer?->nombre_completo ?? 'Sistema',
            url: null,
            varianteEtiqueta: match ($evento) {
                'created' => 'success',
                'deleted' => 'danger',
                'exportacion' => 'info',
                default => 'neutral',
            },
            etiqueta: $etiqueta,
            cambios: $this->cambios($actividad),
        );
    }

    private function mapearLectura(Lectura $lectura): EntradaHistorial
    {
        $libro = $lectura->ejemplar?->libro?->titulo ?? 'Obra no disponible';

        return new EntradaHistorial(
            fecha: $this->fecha($lectura->finalizada_en),
            categoria: self::CATEGORIAS[self::CATEGORIA_LECTURAS],
            titulo: 'Lectura #'.$lectura->id.' finalizada',
            detalle: ($lectura->lector?->nombre_completo ?? 'Lector no disponible').' · '.$libro.' · Ejemplar #'.($lectura->ejemplar?->id ?? '—'),
            actor: $lectura->registradoPor?->nombre_completo ?? '—',
            url: route('lecturas.mostrar', $lectura),
            varianteEtiqueta: 'success',
            etiqueta: 'Finalizada',
        );
    }

    private function mapearInspeccion(Inspeccion $inspeccion): EntradaHistorial
    {
        $lectura = $inspeccion->lectura;
        $libro = $lectura?->ejemplar?->libro?->titulo ?? 'Obra no disponible';

        return new EntradaHistorial(
            fecha: $this->fecha($inspeccion->inspeccionada_en),
            categoria: self::CATEGORIAS[self::CATEGORIA_INSPECCIONES],
            titulo: ($inspeccion->esCorreccion() ? 'Corrección de inspección #' : 'Inspección #').$inspeccion->id,
            detalle: $inspeccion->etiquetaResultado().' · '.($lectura?->lector?->nombre_completo ?? 'Lector no disponible').' · '.$libro,
            actor: $inspeccion->inspeccionadoPor?->nombre_completo ?? '—',
            url: $lectura !== null ? route('lecturas.mostrar', $lectura) : null,
            varianteEtiqueta: $inspeccion->resultado === Inspeccion::RESULTADO_CON_DANOS ? 'warning' : 'success',
            etiqueta: $inspeccion->etiquetaResultado(),
        );
    }

    private function mapearIncidencia(Incidencia $incidencia): EntradaHistorial
    {
        $descripcion = mb_strimwidth($incidencia->descripcion, 0, 120, '…');

        return new EntradaHistorial(
            fecha: $this->fecha($incidencia->ocurrida_en),
            categoria: self::CATEGORIAS[self::CATEGORIA_INCIDENCIAS],
            titulo: 'Incidencia #'.$incidencia->id.' · '.$incidencia->etiquetaEstado(),
            detalle: $descripcion.' · '.($incidencia->lector?->nombre_completo ?? 'Lector no disponible'),
            actor: $incidencia->registradoPor?->nombre_completo ?? '—',
            url: route('incidencias.mostrar', $incidencia),
            varianteEtiqueta: match ($incidencia->estado) {
                Incidencia::ESTADO_SANCIONADA => 'danger',
                Incidencia::ESTADO_PENDIENTE => 'warning',
                default => 'neutral',
            },
            etiqueta: $incidencia->etiquetaEstado(),
        );
    }

    private function mapearSancion(Sancion $sancion): EntradaHistorial
    {
        return new EntradaHistorial(
            fecha: $this->fecha($sancion->aplicada_en),
            categoria: self::CATEGORIAS[self::CATEGORIA_SANCIONES],
            titulo: 'Sanción #'.$sancion->id.' · '.$sancion->etiquetaEstado(),
            detalle: ($sancion->incidencia?->lector?->nombre_completo ?? 'Lector no disponible')
                .' · '.$sancion->conducta_instantanea
                .' · '.$sancion->etiquetaMedida(),
            actor: $sancion->decididoPor?->nombre_completo ?? '—',
            url: route('sanciones.mostrar', $sancion),
            varianteEtiqueta: $sancion->estaActiva() ? 'danger' : 'neutral',
            etiqueta: $sancion->etiquetaEstado(),
        );
    }

    private function mapearDonacion(Donacion $donacion): EntradaHistorial
    {
        $monto = $donacion->monto !== null
            ? number_format((float) $donacion->monto, 2, ',', '.').' '.($donacion->etiquetaMoneda() ?? '')
            : $donacion->etiquetaTipo();

        return new EntradaHistorial(
            fecha: $this->fecha($donacion->decidida_en),
            categoria: self::CATEGORIAS[self::CATEGORIA_DONACIONES],
            titulo: 'Donación #'.$donacion->id.' · '.$donacion->etiquetaEstado(),
            detalle: ($donacion->donante?->nombre ?? 'Donante no disponible').' · '.$donacion->etiquetaTipo().' · '.$monto,
            actor: $donacion->decididoPor?->nombre_completo ?? '—',
            url: route('donaciones.mostrar', $donacion),
            varianteEtiqueta: $donacion->estaAceptada() ? 'success' : 'danger',
            etiqueta: $donacion->etiquetaEstado(),
        );
    }

    private function etiquetaSujeto(Activity $actividad): string
    {
        if ($actividad->subject_type === null) {
            return '';
        }

        $tipo = class_basename((string) $actividad->subject_type);
        $sujeto = $actividad->subject;

        $descripcion = match ($tipo) {
            'Usuario' => $sujeto?->nombre_completo,
            'Libro' => $sujeto?->titulo,
            'Donacion' => $sujeto?->descripcion,
            'Incidencia' => $sujeto?->descripcion,
            'Sancion' => $sujeto?->conducta_instantanea,
            'ReglaSancion' => $sujeto?->conducta,
            'Rol' => $sujeto?->nombre,
            'Permiso' => $sujeto?->codigo,
            default => null,
        };

        $base = self::ETIQUETAS_SUJETOS[$tipo] ?? 'Registro';
        $id = $actividad->subject_id !== null ? '#'.$actividad->subject_id : '';

        return $descripcion !== null && $descripcion !== ''
            ? trim($base.' '.$id.' · '.mb_strimwidth((string) $descripcion, 0, 80, '…'))
            : trim($base.' '.$id);
    }

    /**
     * Diferencias legibles y sin datos sensibles.
     *
     * @return array<int, array{campo: string, etiqueta: string, antiguo: string, nuevo: string}>
     */
    private function cambios(Activity $actividad): array
    {
        $propiedades = $this->sanear($actividad->properties->toArray());

        $antiguos = is_array($propiedades['old'] ?? null) ? $propiedades['old'] : [];
        $nuevos = is_array($propiedades['attributes'] ?? null) ? $propiedades['attributes'] : [];

        $claves = array_unique(array_merge(array_keys($antiguos), array_keys($nuevos)));
        $cambios = [];

        if ($claves === []) {
            // Eventos personalizados (p. ej. exportaciones): sus propiedades son
            // el detalle del suceso, no un diff.
            foreach ($propiedades as $clave => $valor) {
                if (in_array($clave, ['old', 'attributes'], true)) {
                    continue;
                }

                $cambios[] = [
                    'campo' => (string) $clave,
                    'etiqueta' => self::ETIQUETAS_CAMPOS[$clave] ?? (string) $clave,
                    'antiguo' => '—',
                    'nuevo' => $this->formatearValor($valor, (string) $clave),
                ];
            }

            return $cambios;
        }

        foreach ($claves as $clave) {
            $anterior = $this->formatearValor($antiguos[$clave] ?? null, (string) $clave);
            $nuevo = $this->formatearValor($nuevos[$clave] ?? null, (string) $clave);

            if ($anterior === $nuevo) {
                continue;
            }

            $cambios[] = [
                'campo' => (string) $clave,
                'etiqueta' => self::ETIQUETAS_CAMPOS[$clave] ?? (string) $clave,
                'antiguo' => $anterior,
                'nuevo' => $nuevo,
            ];
        }

        return $cambios;
    }

    /**
     * Elimina recursivamente claves sensibles.
     */
    private function sanear(mixed $valor): mixed
    {
        if (! is_array($valor)) {
            return $valor;
        }

        $limpio = [];

        foreach ($valor as $clave => $elemento) {
            if (is_string($clave) && $this->esSensible($clave)) {
                continue;
            }

            $limpio[$clave] = $this->sanear($elemento);
        }

        return $limpio;
    }

    private function esSensible(string $clave): bool
    {
        $normalizado = strtolower($clave);

        foreach (self::CLAVES_SENSIBLES as $sensible) {
            if ($normalizado === $sensible || str_contains($normalizado, 'password') || str_contains($normalizado, 'token')) {
                return true;
            }
        }

        return false;
    }

    private function formatearValor(mixed $valor, ?string $clave = null): string
    {
        if ($valor === null || $valor === '') {
            return '—';
        }

        if (is_bool($valor)) {
            return $valor ? 'Sí' : 'No';
        }

        if (is_array($valor) && in_array($clave, ['permisos', 'permisos_restringidos'], true)) {
            $etiquetas = Permiso::query()
                ->whereIn('codigo', array_filter($valor, 'is_string'))
                ->get()
                ->map(static fn (Permiso $permiso): string => $permiso->etiqueta())
                ->all();

            return $etiquetas === [] ? '—' : implode(', ', $etiquetas);
        }

        if (is_scalar($valor)) {
            return (string) $valor;
        }

        $codificado = json_encode($valor, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return $codificado === false ? '—' : mb_strimwidth($codificado, 0, 300, '…');
    }

    /**
     * @param  array<int, array{campo: string, etiqueta: string, antiguo: string, nuevo: string}>  $cambios
     */
    private function cambiosComoTexto(array $cambios): string
    {
        return (new Collection($cambios))
            ->map(fn (array $cambio): string => $cambio['etiqueta'].': '.$cambio['antiguo'].' → '.$cambio['nuevo'])
            ->implode('; ');
    }

    /**
     * @param  array<string, mixed>  $filtros
     * @return array<int, array{etiqueta: string, valor: string}>
     */
    private function resumenFiltros(array $filtros, string $categoria): array
    {
        $resumen = [
            ['etiqueta' => 'Categoría', 'valor' => self::CATEGORIAS[$categoria]],
        ];

        if ($desde = $this->filtroTexto($filtros, 'desde')) {
            $resumen[] = ['etiqueta' => 'Desde', 'valor' => Carbon::parse($desde)->format('d/m/Y')];
        }

        if ($hasta = $this->filtroTexto($filtros, 'hasta')) {
            $resumen[] = ['etiqueta' => 'Hasta', 'valor' => Carbon::parse($hasta)->format('d/m/Y')];
        }

        if ($usuario = $this->filtroEntero($filtros, 'usuario')) {
            $resumen[] = ['etiqueta' => 'Usuario', 'valor' => '#'.$usuario];
        }

        if ($evento = $this->filtroTexto($filtros, 'evento')) {
            $resumen[] = ['etiqueta' => 'Evento', 'valor' => self::ETIQUETAS_EVENTOS[$evento] ?? $evento];
        }

        if ($entidad = $this->filtroTexto($filtros, 'entidad')) {
            $resumen[] = ['etiqueta' => 'Entidad', 'valor' => $entidad];
        }

        return $resumen;
    }

    /**
     * @param Builder<*> $query
     * @param  array<string, mixed>  $filtros
     */
    private function aplicarRangoFechas(Builder $query, string $columna, array $filtros): void
    {
        if ($desde = $this->filtroTexto($filtros, 'desde')) {
            $query->where($columna, '>=', Carbon::parse($desde)->startOfDay());
        }

        if ($hasta = $this->filtroTexto($filtros, 'hasta')) {
            $query->where($columna, '<=', Carbon::parse($hasta)->endOfDay());
        }
    }

    /**
     * @param  array<string, mixed>  $filtros
     */
    private function filtroTexto(array $filtros, string $clave): ?string
    {
        $valor = $filtros[$clave] ?? null;

        if (! is_string($valor) || trim($valor) === '') {
            return null;
        }

        return trim($valor);
    }

    /**
     * @param  array<string, mixed>  $filtros
     */
    private function filtroEntero(array $filtros, string $clave): ?int
    {
        $valor = $filtros[$clave] ?? null;

        if ($valor === null || $valor === '' || ! is_numeric($valor) || (int) $valor <= 0) {
            return null;
        }

        return (int) $valor;
    }

    private function fecha(?Carbon $valor): string
    {
        return $valor?->format('d/m/Y H:i') ?? '—';
    }
}
