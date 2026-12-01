<x-app-layout>
    @php
        $searchValue = $filters['search'] ?? '';
        $stateValue = $filters['state'] ?? '';
        $readerValue = $filters['reader'] ?? '';
        $bookValue = $filters['book'] ?? '';
        $hasFilters = $searchValue !== '' || $stateValue !== '' || $readerValue !== '' || $bookValue !== '';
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
                title="Lecturas en sala"
                description="Una lectura vincula a un lector con un único ejemplar y permanece activa hasta su devolución con inspección física.">
                <x-slot name="actions">
                    <a href="{{ route('readings.create') }}"
                       class="inline-flex items-center justify-center gap-2 rounded-md bg-primary px-4 py-2.5 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 active:bg-primary-active">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                        </svg>
                        Registrar lectura
                    </a>
                </x-slot>
            </x-encabezado-pagina>

            <x-panel>
                <form action="{{ route('readings.index') }}" method="GET" class="space-y-3">
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <div>
                            <label for="readings-search" class="sr-only">Buscar lecturas</label>
                            <input id="readings-search" type="text" name="search" value="{{ $searchValue }}"
                                   placeholder="Lector, obra o código de barras..."
                                   class="w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm placeholder:text-muted focus:border-coffee focus:ring-coffee" />
                        </div>
                        <div>
                            <label for="readings-reader" class="sr-only">Filtrar por lector</label>
                            <input id="readings-reader" type="text" name="reader" value="{{ $readerValue }}"
                                   placeholder="Filtrar por lector (nombre o cédula)"
                                   class="w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm placeholder:text-muted focus:border-coffee focus:ring-coffee" />
                        </div>
                        <div>
                            <label for="readings-book" class="sr-only">Filtrar por obra</label>
                            <input id="readings-book" type="text" name="book" value="{{ $bookValue }}"
                                   placeholder="Filtrar por obra"
                                   class="w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm placeholder:text-muted focus:border-coffee focus:ring-coffee" />
                        </div>
                        <div>
                            <label for="readings-state" class="sr-only">Filtrar por estado</label>
                            <select id="readings-state" name="estado"
                                class="w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee">
                                <option value="">Todas las lecturas</option>
                                <option value="activa" @selected($stateValue === 'activa')>Activas</option>
                                <option value="finalizada" @selected($stateValue === 'finalizada')>Finalizadas</option>
                            </select>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <button type="submit"
                                class="inline-flex items-center justify-center rounded-md bg-primary px-4 py-2 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 active:bg-primary-active">
                            Filtrar
                        </button>
                        @if ($hasFilters)
                            <a href="{{ route('readings.index') }}"
                               class="inline-flex items-center justify-center rounded-md border border-line-strong bg-parchment px-4 py-2 text-xs font-bold uppercase tracking-widest text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-surface-muted focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">
                                Limpiar
                            </a>
                        @endif
                    </div>
                </form>
            </x-panel>

            <x-panel :padded="false">
                @if ($readings->isEmpty())
                    <x-estado-vacio
                        title="No hay lecturas registradas"
                        description="Registre la primera lectura en sala para comenzar el historial de circulación.">
                        <x-slot name="action">
                            <a href="{{ route('readings.create') }}"
                               class="inline-flex items-center justify-center gap-2 rounded-md bg-primary px-4 py-2 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 active:bg-primary-active">
                                Registrar lectura
                            </a>
                        </x-slot>
                    </x-estado-vacio>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-line">
                            <thead class="bg-surface-muted">
                                <tr>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-bold uppercase tracking-wider text-coffee">Lector</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-bold uppercase tracking-wider text-coffee">Ejemplar</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-bold uppercase tracking-wider text-coffee">Inicio</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-bold uppercase tracking-wider text-coffee">Finalización</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-bold uppercase tracking-wider text-coffee">Estado</th>
                                    <th scope="col" class="px-6 py-3 text-right text-xs font-bold uppercase tracking-wider text-coffee">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line bg-parchment">
                                @foreach ($readings as $reading)
                                    @php
                                        $inspection = $reading->inspeccionValida();
                                    @endphp
                                    <tr class="transition-colors hover:bg-surface-muted/50">
                                        <td class="px-6 py-4">
                                            <div class="text-sm font-semibold text-ink">{{ $reading->lector?->nombre_completo ?? '—' }}</div>
                                            <div class="text-xs text-muted">{{ $reading->lector?->cedula ?? '—' }}</div>
                                        </td>
                                        <td class="px-6 py-4">
                                            <div class="text-sm font-semibold text-ink">{{ $reading->ejemplar?->libro?->titulo ?? 'Ejemplar eliminado' }}</div>
                                            <div class="text-xs text-muted">
                                                {{ $reading->ejemplar?->codigo_barras ?? '—' }}
                                                @if ($reading->ejemplar?->es_restringido)
                                                    · <span class="font-bold text-warning">Restringido</span>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-ink">
                                            {{ $reading->iniciada_en?->format('d/m/Y H:i') ?? '—' }}
                                        </td>
                                        <td class="px-6 py-4 text-sm text-ink">
                                            {{ $reading->finalizada_en?->format('d/m/Y H:i') ?? '—' }}
                                        </td>
                                        <td class="px-6 py-4">
                                            @if ($reading->estaActiva())
                                                <x-etiqueta-estado variant="info" dot>Activa</x-etiqueta-estado>
                                            @else
                                                <div class="space-y-1">
                                                    <x-etiqueta-estado variant="success" dot>Finalizada</x-etiqueta-estado>
                                                    @if ($inspection)
                                                        <x-etiqueta-estado :variant="$inspection->resultado === \App\Models\Inspeccion::RESULTADO_CON_DANOS ? 'danger' : 'success'">
                                                            {{ $inspection->etiquetaResultado() }}
                                                        </x-etiqueta-estado>
                                                    @endif
                                                </div>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 text-right">
                                            <div class="flex flex-wrap items-center justify-end gap-2">
                                                @if ($reading->lector !== null)
                                                    <x-enlace-accion :href="route('readers.status', $reading->lector)">Estado</x-enlace-accion>
                                                @endif
                                                <x-enlace-accion :href="route('readings.show', $reading)">Ver</x-enlace-accion>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="border-t border-line bg-parchment px-6 py-4">
                        {{ $readings->links() }}
                    </div>
                @endif
            </x-panel>
        </div>
    </div>
</x-app-layout>
