<x-app-layout>
    @php
        $statusValue = $filters['estado'] ?? '';
        $measureValue = $filters['medida'] ?? '';
        $readerValue = $filters['reader'] ?? '';
        $hasFilters = $statusValue !== '' || $measureValue !== '' || $readerValue !== '';
    @endphp

    <div class="min-h-screen bg-paper py-8 sm:py-10">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

            @if (session('success'))
                <x-alerta type="success" :message="session('success')" />
            @endif

            <x-encabezado-pagina
                eyebrow="Circulación"
                title="Sanciones"
                description="Sanciones aplicadas por el Director. Cada registro conserva la regla que se usó al momento de sancionar.">
                <x-slot name="actions">
                    <a href="{{ route('incidents.index') }}"
                       class="inline-flex items-center justify-center gap-2 rounded-md border border-line-strong bg-parchment px-4 py-2.5 text-xs font-bold uppercase tracking-widest text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-surface-muted focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">
                        Ver incidencias
                    </a>
                </x-slot>
            </x-encabezado-pagina>

            <x-panel>
                <form action="{{ route('sanctions.index') }}" method="GET" class="space-y-3">
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <div>
                            <label for="sanctions-reader" class="sr-only">Buscar por lector</label>
                            <input id="sanctions-reader" type="text" name="reader" value="{{ $readerValue }}"
                                   placeholder="Lector (nombre o cédula)"
                                   class="w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm placeholder:text-muted focus:border-coffee focus:ring-coffee" />
                        </div>
                        <div>
                            <label for="sanctions-measure" class="sr-only">Filtrar por medida</label>
                            <select id="sanctions-measure" name="medida"
                                class="w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee">
                                <option value="">Todas las medidas</option>
                                @foreach (\App\Models\SanctionRule::measures() as $value => $label)
                                    <option value="{{ $value }}" @selected($measureValue === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="sanctions-status" class="sr-only">Filtrar por estado</label>
                            <select id="sanctions-status" name="estado"
                                class="w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee">
                                <option value="">Todos los estados</option>
                                @foreach (\App\Models\Sanction::statuses() as $value => $label)
                                    <option value="{{ $value }}" @selected($statusValue === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <button type="submit"
                                class="inline-flex items-center justify-center rounded-md bg-primary px-4 py-2 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 active:bg-primary-active">
                            Filtrar
                        </button>
                        @if ($hasFilters)
                            <a href="{{ route('sanctions.index') }}"
                               class="inline-flex items-center justify-center rounded-md border border-line-strong bg-parchment px-4 py-2 text-xs font-bold uppercase tracking-widest text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-surface-muted">
                                Limpiar
                            </a>
                        @endif
                    </div>
                </form>
            </x-panel>

            <x-panel :padded="false">
                @if ($sanctions->isEmpty())
                    <x-estado-vacio
                        title="No hay sanciones registradas"
                        description="Las sanciones se aplican desde una incidencia pendiente, con una regla activa.">
                        <x-slot name="action">
                            <a href="{{ route('incidents.index') }}"
                               class="inline-flex items-center justify-center gap-2 rounded-md bg-primary px-4 py-2 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover">
                                Ver incidencias
                            </a>
                        </x-slot>
                    </x-estado-vacio>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-line">
                            <thead class="bg-surface-muted">
                                <tr>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-bold uppercase tracking-wider text-coffee">Lector</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-bold uppercase tracking-wider text-coffee">Conducta</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-bold uppercase tracking-wider text-coffee">Medida</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-bold uppercase tracking-wider text-coffee">Aplicada</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-bold uppercase tracking-wider text-coffee">Estado</th>
                                    <th scope="col" class="px-6 py-3 text-right text-xs font-bold uppercase tracking-wider text-coffee">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line bg-parchment">
                                @foreach ($sanctions as $sanction)
                                    <tr class="transition-colors hover:bg-surface-muted/50">
                                        <td class="px-6 py-4">
                                            <div class="text-sm font-semibold text-ink">{{ $sanction->incident?->reader?->nombre_completo ?? '—' }}</div>
                                            <div class="text-xs text-muted">{{ $sanction->incident?->reader?->cedula ?? '—' }}</div>
                                        </td>
                                        <td class="px-6 py-4">
                                            <div class="text-sm text-ink">{{ $sanction->conducta_instantanea }}</div>
                                            <div class="text-xs text-muted">Incidencia #{{ $sanction->incidencia_id }}</div>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-ink">
                                            {{ $sanction->measureLabel() }}
                                            @if ($sanction->dias_duracion_instantanea !== null)
                                                <span class="text-muted">· {{ $sanction->dias_duracion_instantanea }} días</span>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 text-sm text-ink">{{ $sanction->aplicada_en?->format('d/m/Y H:i') ?? '—' }}</td>
                                        <td class="px-6 py-4">
                                            @php
                                                $variant = match ($sanction->estado) {
                                                    \App\Models\Sanction::STATUS_VIGENTE => 'danger',
                                                    \App\Models\Sanction::STATUS_LEVANTADA => 'warning',
                                                    default => 'success',
                                                };
                                            @endphp
                                            <x-etiqueta-estado :variant="$variant" dot>{{ $sanction->statusLabel() }}</x-etiqueta-estado>
                                        </td>
                                        <td class="px-6 py-4 text-right">
                                            <x-enlace-accion :href="route('sanctions.show', $sanction)">Ver</x-enlace-accion>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="border-t border-line bg-parchment px-6 py-4">
                        {{ $sanctions->links() }}
                    </div>
                @endif
            </x-panel>
        </div>
    </div>
</x-app-layout>
