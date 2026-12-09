<x-app-layout>
    @php
        $hasFilters = ($search ?? '') !== ''
            || ($autorId ?? null) !== null
            || ($categoriaId ?? null) !== null
            || ($coleccionId ?? null) !== null;
    @endphp

    <div class="min-h-screen bg-paper py-10">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

            <x-encabezado-pagina
                eyebrow="Acervo y catálogo"
                title="Catálogo"
                description="Consulte las obras registradas en la biblioteca y la disponibilidad actual de sus ejemplares. La consulta no autoriza por sí sola el uso del ejemplar." />

            @if ($solicitar)
                <div role="status" class="flex items-start gap-3 rounded-lg border border-info-line bg-info-soft p-4 shadow-sm">
                    <svg class="mt-0.5 h-5 w-5 shrink-0 text-info" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <p class="text-sm text-ink">
                        <span class="font-semibold">Solicitar lectura en sala:</span>
                        seleccione una obra con <span class="font-semibold">«Ver ficha»</span> y elija un ejemplar disponible en buen estado para registrar su solicitud.
                    </p>
                </div>
            @endif

            <x-panel :padded="false" class="p-4">
                <form action="{{ route('catalogo.listar') }}" method="GET" class="space-y-3">
                    <div class="flex flex-col gap-3 sm:flex-row">
                        <div class="flex-1">
                            <label for="catalogo-search" class="sr-only">Buscar obras</label>
                            <input type="text" id="catalogo-search" name="search" value="{{ $search }}"
                                placeholder="Buscar por título o ISBN..."
                                class="w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm placeholder:text-muted focus:border-coffee focus:ring-2 focus:ring-coffee" />
                        </div>
                        <div class="flex gap-2">
                            <button type="submit"
                                class="inline-flex items-center rounded-md bg-primary px-4 py-2 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment active:bg-primary-active">
                                Buscar
                            </button>
                            @if ($hasFilters)
                                <a href="{{ route('catalogo.listar') }}"
                                    class="inline-flex items-center rounded-md border border-line-strong bg-parchment px-4 py-2 text-xs font-bold uppercase tracking-widest text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-surface-muted hover:text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment">
                                    Limpiar
                                </a>
                            @endif
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <div>
                            <label for="catalogo-autor" class="sr-only">Filtrar por autor</label>
                            <select id="catalogo-autor" name="autor_id"
                                class="w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee">
                                <option value="">Todos los autores</option>
                                @foreach ($autores as $autor)
                                    <option value="{{ $autor->id }}" @selected($autorId == $autor->id)>{{ $autor->nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="catalogo-categoria" class="sr-only">Filtrar por categoría</label>
                            <select id="catalogo-categoria" name="categoria_libro_id"
                                class="w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee">
                                <option value="">Todas las categorías</option>
                                @foreach ($categorias as $categoria)
                                    <option value="{{ $categoria->id }}" @selected($categoriaId == $categoria->id)>{{ $categoria->nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="catalogo-coleccion" class="sr-only">Filtrar por colección</label>
                            <select id="catalogo-coleccion" name="coleccion_libro_id"
                                class="w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee">
                                <option value="">Todas las colecciones</option>
                                @foreach ($colecciones as $coleccion)
                                    <option value="{{ $coleccion->id }}" @selected($coleccionId == $coleccion->id)>{{ $coleccion->nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </form>
            </x-panel>

            <x-panel :padded="false">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-ink">
                        <caption class="sr-only">Obras registradas en el catálogo bibliográfico</caption>
                        <thead class="border-b border-line-strong bg-surface-muted text-xs font-bold uppercase text-primary">
                            <tr>
                                <th scope="col" class="px-6 py-4">Obra</th>
                                <th scope="col" class="px-6 py-4">Autores</th>
                                <th scope="col" class="px-6 py-4">Categorías / Colecciones</th>
                                <th scope="col" class="px-6 py-4">Ejemplares</th>
                                @if ($puedeVerDisponibilidad)
                                    <th scope="col" class="px-6 py-4">Disponibles</th>
                                @endif
                                <th scope="col" class="px-6 py-4 text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @forelse ($libros as $libro)
                                <tr class="transition duration-150 hover:bg-paper">
                                    <td class="px-6 py-4">
                                        <div class="font-semibold text-primary-active">{{ $libro->titulo }}</div>
                                        <div class="text-xs text-muted">{{ $libro->isbn ? 'ISBN '.$libro->isbn : 'Sin ISBN registrado' }}</div>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-ink">
                                        {{ $libro->autores->isNotEmpty() ? $libro->autores->pluck('nombre')->join(', ') : '—' }}
                                    </td>
                                    <td class="px-6 py-4 text-sm text-ink">
                                        <div>{{ $libro->categorias->isNotEmpty() ? $libro->categorias->pluck('nombre')->join(', ') : 'Sin categorías' }}</div>
                                        <div class="text-xs text-muted">{{ $libro->colecciones->isNotEmpty() ? $libro->colecciones->pluck('nombre')->join(', ') : 'Sin colecciones' }}</div>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-ink">
                                        <div>{{ $libro->ejemplares_count }}</div>
                                        <div class="text-xs text-muted">
                                            {{ $libro->ejemplares->isNotEmpty() ? 'Cotas: '.$libro->ejemplares->pluck('cota')->join(', ') : 'Sin cotas' }}
                                        </div>
                                    </td>
                                    @if ($puedeVerDisponibilidad)
                                        <td class="px-6 py-4">
                                            @if ($libro->ejemplares_count === 0)
                                                <span class="text-xs text-muted">Sin ejemplares</span>
                                            @elseif (($libro->ejemplares_disponibles_count ?? 0) > 0)
                                                <x-etiqueta-estado variant="success">{{ $libro->ejemplares_disponibles_count }} disponible(s)</x-etiqueta-estado>
                                            @else
                                                <x-etiqueta-estado variant="warning">Sin disponibilidad</x-etiqueta-estado>
                                            @endif
                                        </td>
                                    @endif
                                    <td class="px-6 py-4 text-center">
                                        <x-enlace-accion :href="route('catalogo.mostrar', $libro)">Ver ficha</x-enlace-accion>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $puedeVerDisponibilidad ? 6 : 5 }}" class="px-6 py-4">
                                        @if ($hasFilters)
                                            <x-estado-vacio
                                                title="Sin resultados"
                                                description="No se encontraron obras para los filtros aplicados. Ajuste la búsqueda o límpiela para ver todo el catálogo." />
                                        @else
                                            <x-estado-vacio
                                                title="Aún no hay obras registradas"
                                                description="El catálogo bibliográfico está vacío." />
                                        @endif
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-panel>

            @if ($libros->hasPages())
                <x-panel :padded="false" class="px-6 py-4">
                    {{ $libros->links() }}
                </x-panel>
            @endif
        </div>
    </div>
</x-app-layout>
