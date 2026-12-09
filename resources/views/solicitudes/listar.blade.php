<x-app-layout>
    @php
        $estado = $filtros['estado'] ?? '';
        $lector = $filtros['lector'] ?? '';
        $libro = $filtros['libro'] ?? '';
        $hayFiltros = $estado !== '' || $lector !== '' || $libro !== '';
    @endphp

    <div class="min-h-screen bg-paper py-8 sm:py-10">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

            @if (session('success'))
                <x-alerta type="success" :message="session('success')" />
            @endif

            @if (session('error'))
                <x-alerta type="error" :message="session('error')" />
            @endif

            <x-encabezado-pagina
                eyebrow="Circulación"
                title="Solicitudes de lectura en sala"
                description="El Lector solicita un ejemplar disponible desde el catálogo; aquí el Bibliotecario aprueba, rechaza con motivo o entrega el ejemplar.">
                <x-slot name="actions">
                    <a href="{{ route('lecturas.listar') }}"
                       class="inline-flex items-center justify-center rounded-md border border-line-strong bg-parchment px-4 py-2 text-xs font-bold uppercase tracking-widest text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-surface-muted focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">
                        Lecturas en sala
                    </a>
                </x-slot>
            </x-encabezado-pagina>

            <x-panel>
                <form action="{{ route('solicitudes.listar') }}" method="GET" class="space-y-3">
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        <div>
                            <label for="solicitudes-lector" class="sr-only">Filtrar por lector</label>
                            <input id="solicitudes-lector" type="text" name="lector" value="{{ $lector }}"
                                   placeholder="Filtrar por lector (nombre o cédula)"
                                   class="w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm placeholder:text-muted focus:border-coffee focus:ring-coffee" />
                        </div>
                        <div>
                            <label for="solicitudes-libro" class="sr-only">Filtrar por libro</label>
                            <input id="solicitudes-libro" type="text" name="libro" value="{{ $libro }}"
                                   placeholder="Filtrar por libro o cota"
                                   class="w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm placeholder:text-muted focus:border-coffee focus:ring-coffee" />
                        </div>
                        <div>
                            <label for="solicitudes-estado" class="sr-only">Filtrar por estado</label>
                            <select id="solicitudes-estado" name="estado"
                                class="w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee">
                                <option value="">Todas las solicitudes</option>
                                @foreach (\App\Models\SolicitudLectura::estados() as $valor => $etiqueta)
                                    <option value="{{ $valor }}" @selected($estado === $valor)>{{ $etiqueta }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <button type="submit"
                                class="inline-flex items-center justify-center rounded-md bg-primary px-4 py-2 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 active:bg-primary-active">
                            Filtrar
                        </button>
                        @if ($hayFiltros)
                            <a href="{{ route('solicitudes.listar') }}"
                               class="inline-flex items-center justify-center rounded-md border border-line-strong bg-parchment px-4 py-2 text-xs font-bold uppercase tracking-widest text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-surface-muted focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">
                                Limpiar
                            </a>
                        @endif
                    </div>
                </form>
            </x-panel>

            <x-panel :padded="false">
                @if ($solicitudes->isEmpty())
                    <x-estado-vacio
                        title="No hay solicitudes de lectura en sala"
                        description="Las solicitudes las registra el Lector desde la ficha de una obra del catálogo." />
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-line">
                            <thead class="bg-surface-muted">
                                <tr>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-bold uppercase tracking-wider text-coffee">Lector</th>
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
                                        <td class="px-6 py-4">
                                            <div class="text-sm font-semibold text-ink">{{ $solicitud->lector?->nombre_completo ?? '—' }}</div>
                                            <div class="text-xs text-muted">{{ $solicitud->lector?->cedula ?? '—' }}</div>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-ink">{{ $solicitud->libro?->titulo ?? '—' }}</td>
                                        <td class="px-6 py-4 text-sm font-semibold text-ink">{{ $solicitud->ejemplar?->cota ?? '—' }}</td>
                                        <td class="px-6 py-4 text-sm text-ink">{{ $solicitud->created_at?->format('d/m/Y H:i') ?? '—' }}</td>
                                        <td class="px-6 py-4">
                                            <x-etiqueta-estado :variant="$varianteEstado" dot>{{ $solicitud->etiquetaEstado() }}</x-etiqueta-estado>
                                        </td>
                                        <td class="px-6 py-4 text-right">
                                            <x-enlace-accion :href="route('solicitudes.mostrar', $solicitud)">Ver</x-enlace-accion>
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
