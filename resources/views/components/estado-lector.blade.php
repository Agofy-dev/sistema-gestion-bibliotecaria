{{--
    Estado del lector (CU-07), reutilizado por «Mi estado» y por la ficha que
    consulta el personal. Todos los datos llegan resueltos en `$estado`.
--}}
@props(['estado'])

@php
    $usuario = $estado->usuario;
    $iniciales = mb_strtoupper(mb_substr((string) $usuario->primer_nombre, 0, 1).mb_substr((string) $usuario->primer_apellido, 0, 1));
    $nombreRol = $usuario->rol?->nombre ?? 'Sin rol';
    $etiquetaRol = match ($nombreRol) {
        'director' => 'Director',
        'bibliotecario' => 'Bibliotecario',
        'lector' => 'Lector',
        default => $nombreRol,
    };
@endphp

<div class="space-y-6">
    <x-panel>
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex min-w-0 items-center gap-4">
                <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-primary font-serif text-xl font-bold text-parchment" aria-hidden="true">
                    {{ $iniciales !== '' ? $iniciales : 'L' }}
                </span>
                <div class="min-w-0">
                    <h2 class="truncate font-serif text-xl font-bold text-ink">{{ $usuario->nombre_completo }}</h2>
                    <p class="truncate text-sm text-muted">{{ $usuario->email }} · {{ $etiquetaRol }}</p>
                    <p class="text-xs text-muted">Cédula: {{ $usuario->cedula ?? '—' }}</p>
                </div>
            </div>

            <div class="shrink-0">
                <x-etiqueta-estado :variant="$estado->estaCuentaActiva() ? 'success' : 'danger'" dot>
                    Cuenta {{ $estado->estaCuentaActiva() ? 'ACTIVA' : 'DESHABILITADA' }}
                </x-etiqueta-estado>
            </div>
        </div>
    </x-panel>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <x-panel title="Sanciones vigentes" description="Medida, motivo y vigencia de las sanciones que producen efectos ahora.">
            @if (! $estado->tieneSancionesActivas())
                <p class="rounded-md border border-success-line bg-success-soft px-4 py-3 text-sm font-semibold text-success">
                    Sin sanciones vigentes.
                </p>
            @else
                <ul class="space-y-3">
                    @foreach ($estado->sancionesActivas as $sancion)
                        <li class="rounded-md border border-danger-line bg-danger-soft/40 p-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <x-etiqueta-estado variant="danger" dot>{{ $sancion->etiquetaEstado() }}</x-etiqueta-estado>
                                <span class="text-xs text-muted">
                                    Aplicada: {{ $sancion->aplicada_en?->format('d/m/Y') ?? '—' }}
                                </span>
                            </div>
                            <p class="mt-2 text-sm font-bold text-ink">{{ $sancion->etiquetaMedida() }}</p>
                            <p class="mt-1 text-sm text-ink">Motivo: {{ $sancion->conducta_instantanea }}</p>
                            <p class="mt-1 text-xs text-muted">
                                Vigencia:
                                @if ($sancion->vence_en !== null)
                                    hasta {{ $sancion->vence_en->format('d/m/Y') }}
                                @else
                                    sin vencimiento registrado
                                @endif
                            </p>
                        </li>
                    @endforeach
                </ul>
            @endif

            <div class="mt-4 border-t border-line pt-4">
                <h3 class="text-xs font-bold uppercase tracking-wider text-coffee">Permisos restringidos actualmente</h3>
                @if ($estado->restricciones->isEmpty())
                    <p class="mt-1 text-sm text-muted">Sin restricciones activas.</p>
                @else
                    <ul class="mt-2 list-disc space-y-1 pl-5 text-sm text-ink">
                        @foreach ($estado->restricciones as $permiso)
                            <li>{{ $permiso->descripcion }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </x-panel>

        <x-panel title="Lectura activa" description="Lectura en sala sin devolución definitiva registrada.">
            @if ($estado->lecturaActiva === null)
                <p class="rounded-md border border-line bg-surface-muted px-4 py-3 text-sm text-muted">
                    Sin lectura activa en sala.
                </p>
            @else
                @php
                    $ejemplar = $estado->lecturaActiva->ejemplar;
                @endphp
                <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Obra</dt>
                        <dd class="mt-1 text-sm font-semibold text-ink">{{ $ejemplar?->libro?->titulo ?? 'Obra no disponible' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Ejemplar</dt>
                        <dd class="mt-1 text-sm text-ink">#{{ $ejemplar?->id ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Inicio</dt>
                        <dd class="mt-1 text-sm text-ink">{{ $estado->lecturaActiva->iniciada_en?->format('d/m/Y H:i') ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Registrada por</dt>
                        <dd class="mt-1 text-sm text-ink">{{ $estado->lecturaActiva->registradoPor?->nombre_completo ?? '—' }}</dd>
                    </div>
                    @if ($ejemplar?->es_restringido)
                        <div class="flex items-end">
                            <x-etiqueta-estado variant="warning">Ejemplar restringido</x-etiqueta-estado>
                        </div>
                    @endif
                </dl>
            @endif
        </x-panel>
    </div>

    <x-panel :padded="false" title="Últimas lecturas finalizadas" description="Máximo cinco registros, del más reciente al más antiguo.">
        @if ($estado->lecturasRecientes->isEmpty())
            <p class="px-6 py-5 text-sm text-muted">Sin lecturas finalizadas registradas.</p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-line text-left text-sm text-ink">
                    <caption class="sr-only">Últimas lecturas finalizadas del lector</caption>
                    <thead class="bg-surface-muted text-xs font-bold uppercase text-primary">
                        <tr>
                            <th scope="col" class="px-6 py-3">Obra</th>
                            <th scope="col" class="px-6 py-3">Ejemplar</th>
                            <th scope="col" class="px-6 py-3">Inicio</th>
                            <th scope="col" class="px-6 py-3">Fin</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($estado->lecturasRecientes as $lectura)
                            <tr class="transition hover:bg-paper">
                                <td class="px-6 py-3">{{ $lectura->ejemplar?->libro?->titulo ?? 'Obra no disponible' }}</td>
                                <td class="px-6 py-3 text-muted">#{{ $lectura->ejemplar?->id ?? '—' }}</td>
                                <td class="px-6 py-3 text-muted">{{ $lectura->iniciada_en?->format('d/m/Y H:i') ?? '—' }}</td>
                                <td class="px-6 py-3 text-muted">{{ $lectura->finalizada_en?->format('d/m/Y H:i') ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-panel>

    @if ($estado->historialSanciones->isNotEmpty())
        <x-panel :padded="false" title="Antecedentes de sanciones" description="Sanciones levantadas o cumplidas que se conservan como historial.">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-line text-left text-sm text-ink">
                    <caption class="sr-only">Antecedentes de sanciones del lector</caption>
                    <thead class="bg-surface-muted text-xs font-bold uppercase text-primary">
                        <tr>
                            <th scope="col" class="px-6 py-3">Conducta</th>
                            <th scope="col" class="px-6 py-3">Medida</th>
                            <th scope="col" class="px-6 py-3">Estado</th>
                            <th scope="col" class="px-6 py-3">Aplicada</th>
                            <th scope="col" class="px-6 py-3">Cerrada</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($estado->historialSanciones as $sancion)
                            <tr class="transition hover:bg-paper">
                                <td class="px-6 py-3">{{ $sancion->conducta_instantanea }}</td>
                                <td class="px-6 py-3 text-muted">{{ $sancion->etiquetaMedida() }}</td>
                                <td class="px-6 py-3">
                                    <x-etiqueta-estado :variant="$sancion->estado === \App\Models\Sancion::ESTADO_LEVANTADA ? 'warning' : 'success'">
                                        {{ $sancion->etiquetaEstado() }}
                                    </x-etiqueta-estado>
                                </td>
                                <td class="px-6 py-3 text-muted">{{ $sancion->aplicada_en?->format('d/m/Y') ?? '—' }}</td>
                                <td class="px-6 py-3 text-muted">{{ $sancion->cerrada_en?->format('d/m/Y') ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-panel>
    @endif
</div>
