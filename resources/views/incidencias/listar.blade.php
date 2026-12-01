<x-app-layout>
    @php
        $estadoValor = $filtros['estado'] ?? '';
        $lectorValor = $filtros['lector'] ?? '';
        $hayFiltros = $estadoValor !== '' || $lectorValor !== '';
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
                title="Incidencias"
                description="Registro de hechos ocurridos en la biblioteca. Una incidencia no genera sanción automáticamente: el Director decide.">
                <x-slot name="actions">
                    <a href="{{ route('incidencias.crear') }}"
                       class="inline-flex items-center justify-center gap-2 rounded-md bg-primary px-4 py-2.5 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 active:bg-primary-active">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                        </svg>
                        Registrar incidencia
                    </a>
                </x-slot>
            </x-encabezado-pagina>

            <x-panel>
                <form action="{{ route('incidencias.listar') }}" method="GET" class="space-y-3">
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label for="incidencias-lector" class="sr-only">Buscar por lector</label>
                            <input id="incidencias-lector" type="text" name="lector" value="{{ $lectorValor }}"
                                   placeholder="Lector (nombre o cédula)"
                                   class="w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm placeholder:text-muted focus:border-coffee focus:ring-coffee" />
                        </div>
                        <div>
                            <label for="incidencias-estado" class="sr-only">Filtrar por estado</label>
                            <select id="incidencias-estado" name="estado"
                                class="w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee">
                                <option value="">Todas las incidencias</option>
                                @foreach (\App\Models\Incidencia::estados() as $value => $label)
                                    <option value="{{ $value }}" @selected($estadoValor === $value)>{{ $label }}</option>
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
                            <a href="{{ route('incidencias.listar') }}"
                               class="inline-flex items-center justify-center rounded-md border border-line-strong bg-parchment px-4 py-2 text-xs font-bold uppercase tracking-widest text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-surface-muted focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">
                                Limpiar
                            </a>
                        @endif
                    </div>
                </form>
            </x-panel>

            <x-panel :padded="false">
                @if ($incidencias->isEmpty())
                    <x-estado-vacio
                        title="No hay incidencias registradas"
                        description="Registre la primera incidencia cuando el Director detecte un hecho relevante.">
                        <x-slot name="action">
                            <a href="{{ route('incidencias.crear') }}"
                               class="inline-flex items-center justify-center gap-2 rounded-md bg-primary px-4 py-2 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 active:bg-primary-active">
                                Registrar incidencia
                            </a>
                        </x-slot>
                    </x-estado-vacio>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-line">
                            <thead class="bg-surface-muted">
                                <tr>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-bold uppercase tracking-wider text-coffee">Lector</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-bold uppercase tracking-wider text-coffee">Ocurrencia</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-bold uppercase tracking-wider text-coffee">Descripción</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-bold uppercase tracking-wider text-coffee">Estado</th>
                                    <th scope="col" class="px-6 py-3 text-right text-xs font-bold uppercase tracking-wider text-coffee">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line bg-parchment">
                                @foreach ($incidencias as $incidencia)
                                    <tr class="transition-colors hover:bg-surface-muted/50">
                                        <td class="px-6 py-4">
                                            <div class="text-sm font-semibold text-ink">{{ $incidencia->lector?->nombre_completo ?? '—' }}</div>
                                            <div class="text-xs text-muted">{{ $incidencia->lector?->cedula ?? '—' }}</div>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-ink">
                                            {{ $incidencia->ocurrida_en?->format('d/m/Y H:i') ?? '—' }}
                                        </td>
                                        <td class="max-w-md px-6 py-4 text-sm text-ink">
                                            {{ \Illuminate\Support\Str::limit($incidencia->descripcion, 90) }}
                                        </td>
                                        <td class="px-6 py-4">
                                            @php
                                                $variant = match ($incidencia->estado) {
                                                    \App\Models\Incidencia::ESTADO_SANCIONADA => 'danger',
                                                    \App\Models\Incidencia::ESTADO_SIN_SANCION => 'success',
                                                    default => 'warning',
                                                };
                                            @endphp
                                            <x-etiqueta-estado :variant="$variant" dot>{{ $incidencia->etiquetaEstado() }}</x-etiqueta-estado>
                                        </td>
                                        <td class="px-6 py-4 text-right">
                                            <x-enlace-accion :href="route('incidencias.mostrar', $incidencia)">Ver</x-enlace-accion>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="border-t border-line bg-parchment px-6 py-4">
                        {{ $incidencias->links() }}
                    </div>
                @endif
            </x-panel>
        </div>
    </div>
</x-app-layout>
