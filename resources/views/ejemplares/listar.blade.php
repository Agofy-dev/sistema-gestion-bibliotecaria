<x-app-layout>
    @php
        $searchValue = $search ?? request('search');
        $estadoSeleccionado = $estadoOperativo ?? request('estado_operativo');
        $restringidoSeleccionado = $restringido ?? request('es_restringido');

        $hasFilters = ($searchValue !== '' && $searchValue !== null)
            || $estadoSeleccionado
            || ($restringidoSeleccionado !== null && $restringidoSeleccionado !== '');

        $variantesEstado = [
            \App\Models\Ejemplar::ESTADO_ACTIVO => 'success',
            \App\Models\Ejemplar::ESTADO_PERDIDO => 'danger',
            \App\Models\Ejemplar::ESTADO_DE_BAJA => 'neutral',
        ];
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
                eyebrow="Acervo y catálogo"
                title="Gestión de Ejemplares"
                description="Administre los ejemplares físicos del acervo y su estado operativo.">
                @if (Auth::user()->tienePermiso('gestionar_ejemplares'))
                    <x-slot name="actions">
                        <a href="{{ route('ejemplares.crear') }}"
                           class="inline-flex items-center justify-center gap-2 rounded-md bg-primary px-4 py-2.5 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 active:bg-primary-active">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                            </svg>
                            Nuevo Ejemplar
                        </a>
                    </x-slot>
                @endif
            </x-encabezado-pagina>

            <x-panel>
                <form action="{{ route('ejemplares.listar') }}" method="GET" class="flex flex-col gap-3">
                    <div class="flex flex-col gap-3 sm:flex-row">
                        <label for="ejemplares-search" class="sr-only">Buscar ejemplares</label>
                        <input id="ejemplares-search" type="text" name="search" value="{{ $searchValue }}"
                               placeholder="Buscar por código de barras o título de la obra..."
                               class="w-full flex-1 rounded-md border-line-strong bg-input text-sm text-ink shadow-sm placeholder:text-muted focus:border-coffee focus:ring-coffee" />
                        <div class="flex gap-2">
                            <button type="submit"
                                    class="inline-flex items-center justify-center rounded-md bg-primary px-4 py-2 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 active:bg-primary-active">
                                Buscar
                            </button>
                            @if ($hasFilters)
                                <a href="{{ route('ejemplares.listar') }}"
                                   class="inline-flex items-center justify-center rounded-md border border-line-strong bg-parchment px-4 py-2 text-xs font-bold uppercase tracking-widest text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-surface-muted focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">
                                    Limpiar
                                </a>
                            @endif
                        </div>
                    </div>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label for="ejemplares-status" class="sr-only">Filtrar por estado operativo</label>
                            <select id="ejemplares-status" name="estado_operativo"
                                class="w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee">
                                <option value="">Todos los estados operativos</option>
                                @foreach ([\App\Models\Ejemplar::ESTADO_ACTIVO, \App\Models\Ejemplar::ESTADO_PERDIDO, \App\Models\Ejemplar::ESTADO_DE_BAJA] as $estado)
                                    <option value="{{ $estado }}" @selected($estadoSeleccionado === $estado)>{{ $estado }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="ejemplares-restricted" class="sr-only">Filtrar por restricción</label>
                            <select id="ejemplares-restricted" name="es_restringido"
                                class="w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee">
                                <option value="">Todos los ejemplares</option>
                                <option value="1" @selected((string) $restringidoSeleccionado === '1')>Solo restringidos</option>
                                <option value="0" @selected((string) $restringidoSeleccionado === '0')>Solo no restringidos</option>
                            </select>
                        </div>
                    </div>
                </form>
            </x-panel>

            <x-panel :padded="false">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-ink">
                        <caption class="sr-only">Listado de ejemplares físicos del acervo</caption>
                        <thead class="border-b border-line-strong bg-surface-muted text-xs font-bold uppercase tracking-wider text-primary">
                            <tr>
                                <th scope="col" class="whitespace-nowrap px-4 py-3">ID</th>
                                <th scope="col" class="whitespace-nowrap px-4 py-3">Obra</th>
                                <th scope="col" class="whitespace-nowrap px-4 py-3">Cota</th>
                                <th scope="col" class="whitespace-nowrap px-4 py-3">Restringido</th>
                                <th scope="col" class="whitespace-nowrap px-4 py-3">Estado operativo</th>
                                <th scope="col" class="whitespace-nowrap px-4 py-3">Disponibilidad</th>
                                <th scope="col" class="whitespace-nowrap px-4 py-3 text-right">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @forelse ($ejemplares as $ejemplar)
                                <tr class="transition-colors duration-150 hover:bg-surface-muted/60">
                                    <td class="px-4 py-3 font-bold text-coffee">
                                        #{{ $ejemplar->id }}
                                    </td>
                                    <td class="px-4 py-3 font-semibold text-ink">
                                        {{ $ejemplar->libro?->titulo ?? '—' }}
                                    </td>
                                    <td class="px-4 py-3 text-coffee">
                                        {{ $ejemplar->cota }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <x-etiqueta-estado :variant="$ejemplar->es_restringido ? 'warning' : 'neutral'">
                                            {{ $ejemplar->es_restringido ? 'Sí' : 'No' }}
                                        </x-etiqueta-estado>
                                    </td>
                                    <td class="px-4 py-3">
                                        <x-etiqueta-estado :variant="$variantesEstado[$ejemplar->estado_operativo] ?? 'neutral'" dot>
                                            {{ $ejemplar->estado_operativo }}
                                        </x-etiqueta-estado>
                                    </td>
                                    <td class="px-4 py-3">
                                        <x-etiqueta-estado :variant="$ejemplar->esta_disponible ? 'success' : 'neutral'" dot>
                                            {{ $ejemplar->esta_disponible ? 'Disponible' : 'No disponible' }}
                                        </x-etiqueta-estado>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="flex flex-wrap items-center justify-end gap-2">
                                            @if (Auth::user()->tienePermiso('gestionar_ejemplares'))
                                                <x-enlace-accion :href="route('ejemplares.mostrar', $ejemplar)" variant="view">Ver</x-enlace-accion>
                                                <x-enlace-accion :href="route('ejemplares.editar', $ejemplar)" variant="edit">Editar</x-enlace-accion>
                                                @if (Auth::user()->tieneRol('director'))
                                                    <x-enlace-accion
                                                        :href="route('ejemplares.restriccion', $ejemplar)"
                                                        variant="edit"
                                                        method="PATCH"
                                                        confirm="{{ $ejemplar->es_restringido ? '¿Quitar la restricción de este ejemplar?' : '¿Marcar este ejemplar como restringido?' }}">
                                                        {{ $ejemplar->es_restringido ? 'Quitar restricción' : 'Restringir' }}
                                                        <x-slot name="form">
                                                            <input type="hidden" name="es_restringido" value="{{ $ejemplar->es_restringido ? '0' : '1' }}">
                                                        </x-slot>
                                                    </x-enlace-accion>
                                                @endif
                                                <x-enlace-accion :href="route('ejemplares.eliminar', $ejemplar)" variant="delete"
                                                               method="DELETE" confirm="¿Está seguro de eliminar este ejemplar?">Eliminar</x-enlace-accion>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="p-0">
                                        @if ($hasFilters)
                                            <x-estado-vacio
                                                title="Sin ejemplares para esta búsqueda"
                                                description="No se encontraron ejemplares con los filtros aplicados. Revise el término o limpie los filtros." />
                                        @else
                                            <x-estado-vacio
                                                title="Aún no hay ejemplares registrados"
                                                description="Registre el primer ejemplar físico para comenzar a controlar el acervo de la biblioteca.">
                                                @if (Auth::user()->tienePermiso('gestionar_ejemplares'))
                                                    <x-slot name="action">
                                                        <a href="{{ route('ejemplares.crear') }}"
                                                           class="inline-flex items-center justify-center gap-2 rounded-md bg-primary px-4 py-2 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 active:bg-primary-active">
                                                            Registrar ejemplar
                                                        </a>
                                                    </x-slot>
                                                @endif
                                            </x-estado-vacio>
                                        @endif
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($ejemplares->hasPages())
                    <x-slot name="footer">
                        {{ $ejemplares->links() }}
                    </x-slot>
                @endif
            </x-panel>

        </div>
    </div>
</x-app-layout>
