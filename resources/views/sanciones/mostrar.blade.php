<x-app-layout>
    @php
        $variante = match ($sancion->estado) {
            \App\Models\Sancion::ESTADO_VIGENTE => 'danger',
            \App\Models\Sancion::ESTADO_LEVANTADA => 'warning',
            default => 'success',
        };
        $esBloqueante = $sancion->medida_instantanea === \App\Models\ReglaSancion::MEDIDA_BLOQUEO_DEFINITIVO;
    @endphp

    <div class="min-h-screen bg-paper py-8 sm:py-10">
        <div class="mx-auto max-w-5xl space-y-6 px-4 sm:px-6 lg:px-8">

            @if (session('success'))
                <x-alerta type="success" :message="session('success')" />
            @endif

            @if ($errors->any())
                <x-alerta type="error" message="No se pudo completar la operación." />
            @endif

            <x-encabezado-pagina
                eyebrow="Circulación"
                title="Detalle de la sanción"
                description="{{ $sancion->conducta_instantanea }} · {{ $sancion->incidencia?->lector?->nombre_completo ?? 'Lector' }}">
                <x-slot name="breadcrumb">
                    <a href="{{ route('sanciones.listar') }}" class="hover:text-coffee">← Volver a sanciones</a>
                </x-slot>
                <x-slot name="actions">
                    <x-etiqueta-estado :variant="$variante" dot>{{ $sancion->etiquetaEstado() }}</x-etiqueta-estado>
                </x-slot>
            </x-encabezado-pagina>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <div class="space-y-6 lg:col-span-2">
                    <x-panel title="Instantánea de la regla aplicada"
                             description="Estos valores quedan congelados: los cambios posteriores de la regla no alteran esta sanción.">
                        <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Conducta</dt>
                                <dd class="mt-1 text-ink">{{ $sancion->conducta_instantanea }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Gravedad</dt>
                                <dd class="mt-1 text-ink">{{ $sancion->etiquetaGravedad() }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Medida</dt>
                                <dd class="mt-1 text-ink">{{ $sancion->etiquetaMedida() }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Duración</dt>
                                <dd class="mt-1 text-ink">
                                    {{ $sancion->dias_duracion_instantanea !== null ? $sancion->dias_duracion_instantanea.' días' : 'No aplica' }}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Regla base</dt>
                                <dd class="mt-1 text-ink">#{{ $sancion->regla_sancion_id }} · {{ $sancion->reglaSancion?->conducta ?? 'Regla no disponible' }}</dd>
                            </div>
                        </dl>
                    </x-panel>

                    <x-panel title="Permisos restringidos">
                        @forelse ($sancion->permisos as $permiso)
                            <span class="mr-2 mb-2 inline-flex rounded-full border border-line-strong bg-surface-muted px-3 py-1 text-xs font-bold text-ink">
                                {{ $permiso->etiqueta() }}
                            </span>
                        @empty
                            <p class="text-sm text-muted">Esta regla no restringió permisos del Lector.</p>
                        @endforelse
                    </x-panel>

                    <x-panel title="Vigencia y cierre">
                        <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                            <div>
                                <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Aplicada</dt>
                                <dd class="mt-1 text-ink">{{ $sancion->aplicada_en?->format('d/m/Y H:i') ?? '—' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Vence</dt>
                                <dd class="mt-1 text-ink">{{ $sancion->vence_en?->format('d/m/Y H:i') ?? 'No vence' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Cierre</dt>
                                <dd class="mt-1 text-ink">{{ $sancion->cerrada_en?->format('d/m/Y H:i') ?? 'Sin cierre' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Cerrada por</dt>
                                <dd class="mt-1 text-ink">{{ $sancion->cerradoPor?->nombre_completo ?? '—' }}</dd>
                            </div>
                        </dl>
                    </x-panel>
                </div>

                <div class="space-y-6">
                    <x-panel title="Incidencia de origen">
                        <p class="text-sm text-ink">Incidencia #{{ $sancion->incidencia_id }}</p>
                        <p class="mt-1 text-sm text-muted">{{ $sancion->incidencia?->ocurrida_en?->format('d/m/Y H:i') ?? '—' }}</p>
                        <div class="mt-4">
                            <x-enlace-accion :href="route('incidencias.mostrar', $sancion->incidencia_id)">Ver incidencia</x-enlace-accion>
                        </div>
                    </x-panel>

                    <x-panel title="Decisión">
                        <p class="text-sm text-ink">{{ $sancion->decididoPor?->nombre_completo ?? '—' }}</p>
                        <p class="mt-1 text-xs text-muted">Director responsable de la sanción</p>
                    </x-panel>

                    @if ($sancion->estaActiva())
                        <x-panel title="Cerrar sanción" description="El cierre queda registrado con fecha y Director.">
                            @if ($sancion->esSuspensionTemporal())
                                <p class="mb-3 text-xs text-muted">
                                    Esta suspensión también vence automáticamente el
                                    {{ $sancion->vence_en?->format('d/m/Y H:i') ?? '—' }}.
                                </p>
                            @endif

                            <form action="{{ route('sanciones.cerrar', $sancion) }}" method="POST" class="space-y-3">
                                @csrf
                                @method('PATCH')

                                <button type="submit" name="resultado" value="{{ \App\Models\Sancion::ESTADO_LEVANTADA }}"
                                        class="inline-flex w-full items-center justify-center rounded-md border border-line-strong bg-parchment px-4 py-2.5 text-xs font-bold uppercase tracking-widest text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-surface-muted">
                                    Levantar sanción
                                </button>

                                @unless ($esBloqueante)
                                    <button type="submit" name="resultado" value="{{ \App\Models\Sancion::ESTADO_CUMPLIDA }}"
                                            class="inline-flex w-full items-center justify-center rounded-md bg-primary px-4 py-2.5 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover">
                                        Marcar como cumplida
                                    </button>
                                @else
                                    <p class="text-xs text-muted">El bloqueo definitivo solo puede terminar mediante «Levantar sanción».</p>
                                @endunless
                            </form>
                        </x-panel>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
