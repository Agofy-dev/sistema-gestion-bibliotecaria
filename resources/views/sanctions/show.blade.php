<x-app-layout>
    @php
        $variant = match ($sanction->estado) {
            \App\Models\Sanction::STATUS_VIGENTE => 'danger',
            \App\Models\Sanction::STATUS_LEVANTADA => 'warning',
            default => 'success',
        };
        $isBlocking = $sanction->medida_instantanea === \App\Models\SanctionRule::MEASURE_BLOQUEO_DEFINITIVO;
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
                description="{{ $sanction->conducta_instantanea }} · {{ $sanction->incident?->reader?->nombre_completo ?? 'Lector' }}">
                <x-slot name="breadcrumb">
                    <a href="{{ route('sanctions.index') }}" class="hover:text-coffee">← Volver a sanciones</a>
                </x-slot>
                <x-slot name="actions">
                    <x-etiqueta-estado :variant="$variant" dot>{{ $sanction->statusLabel() }}</x-etiqueta-estado>
                </x-slot>
            </x-encabezado-pagina>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <div class="space-y-6 lg:col-span-2">
                    <x-panel title="Instantánea de la regla aplicada"
                             description="Estos valores quedan congelados: los cambios posteriores de la regla no alteran esta sanción.">
                        <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Conducta</dt>
                                <dd class="mt-1 text-ink">{{ $sanction->conducta_instantanea }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Gravedad</dt>
                                <dd class="mt-1 text-ink">{{ $sanction->severityLabel() }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Medida</dt>
                                <dd class="mt-1 text-ink">{{ $sanction->measureLabel() }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Duración</dt>
                                <dd class="mt-1 text-ink">
                                    {{ $sanction->dias_duracion_instantanea !== null ? $sanction->dias_duracion_instantanea.' días' : 'No aplica' }}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Regla base</dt>
                                <dd class="mt-1 text-ink">#{{ $sanction->regla_sancion_id }} · {{ $sanction->rule?->conducta ?? 'Regla no disponible' }}</dd>
                            </div>
                        </dl>
                    </x-panel>

                    <x-panel title="Permisos restringidos">
                        @forelse ($sanction->permissions as $permission)
                            <span class="mr-2 mb-2 inline-flex rounded-full border border-line-strong bg-surface-muted px-3 py-1 text-xs font-bold text-ink">
                                {{ $permission->etiqueta() }}
                            </span>
                        @empty
                            <p class="text-sm text-muted">Esta regla no restringió permisos del Lector.</p>
                        @endforelse
                    </x-panel>

                    <x-panel title="Vigencia y cierre">
                        <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                            <div>
                                <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Aplicada</dt>
                                <dd class="mt-1 text-ink">{{ $sanction->aplicada_en?->format('d/m/Y H:i') ?? '—' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Vence</dt>
                                <dd class="mt-1 text-ink">{{ $sanction->vence_en?->format('d/m/Y H:i') ?? 'No vence' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Cierre</dt>
                                <dd class="mt-1 text-ink">{{ $sanction->cerrada_en?->format('d/m/Y H:i') ?? 'Sin cierre' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Cerrada por</dt>
                                <dd class="mt-1 text-ink">{{ $sanction->closedBy?->nombre_completo ?? '—' }}</dd>
                            </div>
                        </dl>
                    </x-panel>
                </div>

                <div class="space-y-6">
                    <x-panel title="Incidencia de origen">
                        <p class="text-sm text-ink">Incidencia #{{ $sanction->incidencia_id }}</p>
                        <p class="mt-1 text-sm text-muted">{{ $sanction->incident?->ocurrida_en?->format('d/m/Y H:i') ?? '—' }}</p>
                        <div class="mt-4">
                            <x-enlace-accion :href="route('incidents.show', $sanction->incidencia_id)">Ver incidencia</x-enlace-accion>
                        </div>
                    </x-panel>

                    <x-panel title="Decisión">
                        <p class="text-sm text-ink">{{ $sanction->decidedBy?->nombre_completo ?? '—' }}</p>
                        <p class="mt-1 text-xs text-muted">Director responsable de la sanción</p>
                    </x-panel>

                    @if ($sanction->isActive())
                        <x-panel title="Cerrar sanción" description="El cierre queda registrado con fecha y Director.">
                            @if ($sanction->isTemporarySuspension())
                                <p class="mb-3 text-xs text-muted">
                                    Esta suspensión también vence automáticamente el
                                    {{ $sanction->vence_en?->format('d/m/Y H:i') ?? '—' }}.
                                </p>
                            @endif

                            <form action="{{ route('sanctions.close', $sanction) }}" method="POST" class="space-y-3">
                                @csrf
                                @method('PATCH')

                                <button type="submit" name="outcome" value="{{ \App\Models\Sanction::STATUS_LEVANTADA }}"
                                        class="inline-flex w-full items-center justify-center rounded-md border border-line-strong bg-parchment px-4 py-2.5 text-xs font-bold uppercase tracking-widest text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-surface-muted">
                                    Levantar sanción
                                </button>

                                @unless ($isBlocking)
                                    <button type="submit" name="outcome" value="{{ \App\Models\Sanction::STATUS_CUMPLIDA }}"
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
