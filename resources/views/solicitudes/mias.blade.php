<x-app-layout>
    <div class="min-h-screen bg-paper py-8 sm:py-10">
        <div class="mx-auto max-w-6xl space-y-6 px-4 sm:px-6 lg:px-8">

            @if (session('success'))
                <x-alerta type="success" :message="session('success')" />
            @endif

            @php
                $ultimaRechazada = $solicitudes->getCollection()
                    ->first(fn (\App\Models\SolicitudLectura $solicitud): bool => $solicitud->estaRechazada());
            @endphp

            @if ($ultimaRechazada)
                <div class="rounded-lg border border-danger-line bg-danger-soft px-4 py-3 text-sm text-danger shadow-sm" role="status" aria-live="polite">
                    <p class="font-bold">
                        Su solicitud de «{{ $ultimaRechazada->libro?->titulo ?? 'obra eliminada' }}» fue rechazada.
                    </p>
                    <p class="mt-1">
                        Motivo: {{ $ultimaRechazada->motivo_rechazo ?? 'no indicado' }}
                    </p>
                </div>
            @endif

            <x-encabezado-pagina
                eyebrow="Circulación"
                title="Mis solicitudes de lectura"
                description="Solicitudes de lectura en sala registradas con su cuenta. El Bibliotecario las revisa y aquí verá el estado y el motivo de un rechazo.">
                <x-slot name="actions">
                    <a href="{{ route('catalogo.listar') }}"
                       class="inline-flex items-center justify-center rounded-md border border-line-strong bg-parchment px-4 py-2 text-xs font-bold uppercase tracking-widest text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-surface-muted focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">
                        Ir al catálogo
                    </a>
                </x-slot>
            </x-encabezado-pagina>

            <x-panel :padded="false">
                @if ($solicitudes->isEmpty())
                    <x-estado-vacio
                        title="Todavía no tiene solicitudes"
                        description="Abra la ficha de una obra en el catálogo y pulse «Solicitar» sobre un ejemplar disponible.">
                        <x-slot name="action">
                            <a href="{{ route('catalogo.listar') }}"
                               class="inline-flex items-center justify-center gap-2 rounded-md bg-primary px-4 py-2 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 active:bg-primary-active">
                                Consultar catálogo
                            </a>
                        </x-slot>
                    </x-estado-vacio>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-line">
                            <thead class="bg-surface-muted">
                                <tr>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-bold uppercase tracking-wider text-coffee">Libro</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-bold uppercase tracking-wider text-coffee">Cota</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-bold uppercase tracking-wider text-coffee">Fecha y hora</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-bold uppercase tracking-wider text-coffee">Estado</th>
                                    <th scope="col" class="px-6 py-3 text-right text-xs font-bold uppercase tracking-wider text-coffee">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line bg-parchment">
                                @foreach ($solicitudes as $solicitud)
                                    @php
                                        $varianteEstado = match ($solicitud->estado) {
                                            \App\Models\SolicitudLectura::ESTADO_EN_REVISION => 'warning',
                                            \App\Models\SolicitudLectura::ESTADO_APROBADA => 'info',
                                            \App\Models\SolicitudLectura::ESTADO_ENTREGADA => 'success',
                                            default => 'danger',
                                        };
                                    @endphp
                                    <tr class="transition-colors hover:bg-surface-muted/50">
                                        <td class="px-6 py-4 text-sm font-semibold text-ink">{{ $solicitud->libro?->titulo ?? 'Libro eliminado' }}</td>
                                        <td class="px-6 py-4 text-sm text-ink">{{ $solicitud->ejemplar?->cota ?? '—' }}</td>
                                        <td class="px-6 py-4 text-sm text-ink">{{ $solicitud->created_at?->format('d/m/Y H:i') ?? '—' }}</td>
                                        <td class="px-6 py-4">
                                            <x-etiqueta-estado :variant="$varianteEstado" dot>{{ $solicitud->etiquetaEstado() }}</x-etiqueta-estado>
                                            @if ($solicitud->estaRechazada() && $solicitud->motivo_rechazo)
                                                <p class="mt-1 max-w-xs text-xs font-semibold text-danger">{{ $solicitud->motivo_rechazo }}</p>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 text-right">
                                            <x-enlace-accion :href="route('solicitudes.mia', $solicitud)">Ver</x-enlace-accion>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="border-t border-line bg-parchment px-6 py-4">
                        {{ $solicitudes->links() }}
                    </div>
                @endif
            </x-panel>
        </div>
    </div>
</x-app-layout>
