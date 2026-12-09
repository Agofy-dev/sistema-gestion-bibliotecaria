<x-app-layout>
    @php
        $busqueda = $filtros['search'] ?? '';
        $estado = $filtros['estado'] ?? '';
        $lector = $filtros['lector'] ?? '';
        $obra = $filtros['obra'] ?? '';
        $hayFiltros = $busqueda !== '' || $estado !== '' || $lector !== '' || $obra !== '';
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
                    <a href="{{ route('lecturas.crear') }}"
                       class="inline-flex items-center justify-center gap-2 rounded-md bg-primary px-4 py-2.5 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 active:bg-primary-active">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                        </svg>
                        Registrar lectura
                    </a>
                </x-slot>
            </x-encabezado-pagina>

            <x-panel>
                <form action="{{ route('lecturas.listar') }}" method="GET" class="space-y-3">
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <div>
                            <label for="lecturas-search" class="sr-only">Buscar lecturas</label>
                            <input id="lecturas-search" type="text" name="search" value="{{ $busqueda }}"
                                   placeholder="Lector, obra o código de barras..."
                                   class="w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm placeholder:text-muted focus:border-coffee focus:ring-coffee" />
                        </div>
                        <div>
                            <label for="lecturas-lector" class="sr-only">Filtrar por lector</label>
                            <input id="lecturas-lector" type="text" name="lector" value="{{ $lector }}"
                                   placeholder="Filtrar por lector (nombre o cédula)"
                                   class="w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm placeholder:text-muted focus:border-coffee focus:ring-coffee" />
                        </div>
                        <div>
                            <label for="lecturas-obra" class="sr-only">Filtrar por obra</label>
                            <input id="lecturas-obra" type="text" name="obra" value="{{ $obra }}"
                                   placeholder="Filtrar por obra"
                                   class="w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm placeholder:text-muted focus:border-coffee focus:ring-coffee" />
                        </div>
                        <div>
                            <label for="lecturas-estado" class="sr-only">Filtrar por estado</label>
                            <select id="lecturas-estado" name="estado"
                                class="w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee">
                                <option value="">Todas las lecturas</option>
                                @foreach (\App\Models\Lectura::estados() as $valorEstado => $etiquetaEstado)
                                    <option value="{{ $valorEstado }}" @selected($estado === $valorEstado)>{{ $etiquetaEstado }}</option>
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
                            <a href="{{ route('lecturas.listar') }}"
                               class="inline-flex items-center justify-center rounded-md border border-line-strong bg-parchment px-4 py-2 text-xs font-bold uppercase tracking-widest text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-surface-muted focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">
                                Limpiar
                            </a>
                        @endif
                    </div>
                </form>
            </x-panel>

            <x-panel :padded="false">
                @if ($lecturas->isEmpty())
                    <x-estado-vacio
                        title="No hay lecturas registradas"
                        description="Registre la primera lectura en sala para comenzar el historial de circulación.">
                        <x-slot name="action">
                            <a href="{{ route('lecturas.crear') }}"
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
                                @foreach ($lecturas as $lectura)
                                    @php
                                        $inspeccion = $lectura->inspeccionValida();
                                    @endphp
                                    <tr class="transition-colors hover:bg-surface-muted/50">
                                        <td class="px-6 py-4">
                                            <div class="text-sm font-semibold text-ink">{{ $lectura->lector?->nombre_completo ?? '—' }}</div>
                                            <div class="text-xs text-muted">{{ $lectura->lector?->cedula ?? '—' }}</div>
                                        </td>
                                        <td class="px-6 py-4">
                                            <div class="text-sm font-semibold text-ink">{{ $lectura->ejemplar?->libro?->titulo ?? 'Ejemplar eliminado' }}</div>
                                            <div class="text-xs text-muted">
                                                {{ $lectura->ejemplar?->cota ?? '—' }}
                                                @if ($lectura->ejemplar?->es_restringido)
                                                    · <span class="font-bold text-warning">Restringido</span>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-ink">
                                            {{ $lectura->iniciada_en?->format('d/m/Y H:i') ?? '—' }}
                                        </td>
                                        <td class="px-6 py-4 text-sm text-ink">
                                            {{ $lectura->finalizada_en?->format('d/m/Y H:i') ?? '—' }}
                                        </td>
                                        <td class="px-6 py-4">
                                            @php
                                                $estadoLectura = $lectura->estado();
                                                $varianteEstado = match ($estadoLectura) {
                                                    \App\Models\Lectura::ESTADO_PAUSADA => 'warning',
                                                    \App\Models\Lectura::ESTADO_DEVOLUCION_PENDIENTE => 'danger',
                                                    \App\Models\Lectura::ESTADO_FINALIZADA => 'success',
                                                    default => 'info',
                                                };
                                                $reservaVencida = $lectura->estaPausada() && $lectura->reservaVencida();
                                            @endphp
                                            <x-etiqueta-estado :variant="$varianteEstado" dot>{{ $lectura->etiquetaEstado() }}</x-etiqueta-estado>

                                            @if ($lectura->estaPausada() && $lectura->reserva_vence_en)
                                                <p class="mt-1 text-xs {{ $reservaVencida ? 'font-bold text-danger' : 'text-muted' }}">
                                                    Reserva {{ $reservaVencida ? 'vencida el' : 'hasta el' }}
                                                    {{ $lectura->reserva_vence_en->format('d/m/Y H:i') }}
                                                </p>
                                            @endif

                                            @if ($estadoLectura === \App\Models\Lectura::ESTADO_FINALIZADA && $inspeccion)
                                                <div class="mt-1">
                                                    <x-etiqueta-estado :variant="$inspeccion->resultado === \App\Models\Inspeccion::RESULTADO_CON_DANOS ? 'danger' : 'success'">
                                                        {{ $inspeccion->etiquetaResultado() }}
                                                    </x-etiqueta-estado>
                                                </div>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 text-right">
                                            <div class="flex flex-wrap items-center justify-end gap-2">
                                                @if ($lectura->lector !== null)
                                                    <x-enlace-accion :href="route('lectores.estado', $lectura->lector)">Estado</x-enlace-accion>
                                                @endif
                                                <x-enlace-accion :href="route('lecturas.mostrar', $lectura)">Ver</x-enlace-accion>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="border-t border-line bg-parchment px-6 py-4">
                        {{ $lecturas->links() }}
                    </div>
                @endif
            </x-panel>
        </div>
    </div>
</x-app-layout>
