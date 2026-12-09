<x-app-layout>
    @php
        $varianteEstado = match ($solicitud->estado) {
            \App\Models\SolicitudLectura::ESTADO_EN_REVISION => 'warning',
            \App\Models\SolicitudLectura::ESTADO_APROBADA => 'info',
            \App\Models\SolicitudLectura::ESTADO_ENTREGADA => 'success',
            default => 'danger',
        };
    @endphp

    <div class="min-h-screen bg-paper py-8 sm:py-10">
        <div class="mx-auto max-w-4xl space-y-6 px-4 sm:px-6 lg:px-8">

            @if ($solicitud->estaRechazada())
                <div class="rounded-lg border border-danger-line bg-danger-soft px-4 py-3 text-sm text-danger shadow-sm" role="alert">
                    <p class="font-bold">Su solicitud fue rechazada.</p>
                    <p class="mt-1">Motivo: {{ $solicitud->motivo_rechazo ?? 'no indicado' }}</p>
                </div>
            @endif

            <x-encabezado-pagina
                eyebrow="Circulación"
                title="Mi solicitud de lectura"
                :description="'Solicitud #'.$solicitud->id.' · '.($solicitud->libro?->titulo ?? 'Libro eliminado')">
                <x-slot name="actions">
                    <x-etiqueta-estado :variant="$varianteEstado" dot>{{ $solicitud->etiquetaEstado() }}</x-etiqueta-estado>

                    <a href="{{ route('solicitudes.mias') }}"
                       class="inline-flex items-center rounded-md border border-line-strong bg-parchment px-4 py-2 text-xs font-bold uppercase tracking-wider text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-surface-muted hover:text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">
                        Volver a mis solicitudes
                    </a>
                </x-slot>
            </x-encabezado-pagina>

            <x-panel title="Detalle" :padded="false">
                <dl class="divide-y divide-line">
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Fecha y hora</dt>
                        <dd class="text-sm text-ink sm:col-span-2">{{ $solicitud->created_at?->format('d/m/Y H:i') ?? '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Título</dt>
                        <dd class="text-sm font-semibold text-ink sm:col-span-2">{{ $solicitud->libro?->titulo ?? 'Libro eliminado' }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Cota</dt>
                        <dd class="text-sm font-semibold text-ink sm:col-span-2">{{ $solicitud->ejemplar?->cota ?? '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Estado</dt>
                        <dd class="sm:col-span-2">
                            <x-etiqueta-estado :variant="$varianteEstado" dot>{{ $solicitud->etiquetaEstado() }}</x-etiqueta-estado>
                        </dd>
                    </div>
                    @if ($solicitud->estaRechazada())
                        <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                            <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Motivo del rechazo</dt>
                            <dd class="text-sm font-semibold text-danger sm:col-span-2">{{ $solicitud->motivo_rechazo ?? '—' }}</dd>
                        </div>
                    @endif
                    @if ($solicitud->revisada_en)
                        <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                            <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Revisada el</dt>
                            <dd class="text-sm text-ink sm:col-span-2">{{ $solicitud->revisada_en?->format('d/m/Y H:i') }}</dd>
                        </div>
                    @endif
                    @if ($solicitud->entregada_en)
                        <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                            <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Entregada el</dt>
                            <dd class="text-sm text-ink sm:col-span-2">{{ $solicitud->entregada_en?->format('d/m/Y H:i') }}</dd>
                        </div>
                    @endif
                </dl>
            </x-panel>

            @if ($solicitud->lectura_id)
                <x-panel title="Lectura en sala" description="Puede consultar el detalle de su lectura activa.">
                    <a href="{{ route('mi-estado') }}"
                       class="inline-flex items-center justify-center rounded-md border border-line-strong bg-parchment px-4 py-2 text-xs font-bold uppercase tracking-widest text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-surface-muted focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">
                        Ver mi estado
                    </a>
                </x-panel>
            @endif
        </div>
    </div>
</x-app-layout>
