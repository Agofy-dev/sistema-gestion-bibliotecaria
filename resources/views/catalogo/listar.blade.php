<x-app-layout>
    @php
        $hasFilters = ($search ?? '') !== ''
            || ($authorId ?? null) !== null
            || ($categoryId ?? null) !== null
            || ($collectionId ?? null) !== null;
    @endphp

    <div class="min-h-screen bg-paper py-10">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

            <x-encabezado-pagina
                eyebrow="Acervo y catálogo"
                title="Catálogo"
                description="Consulte las obras registradas en la biblioteca y la disponibilidad actual de sus ejemplares. La consulta no autoriza por sí sola el uso del ejemplar." />

            <x-panel :padded="false" class="p-4">
                <form action="{{ route('catalog.index') }}" method="GET" class="space-y-3">
                    <div class="flex flex-col gap-3 sm:flex-row">
                        <div class="flex-1">
                            <label for="catalog-search" class="sr-only">Buscar obras</label>
                            <input type="text" id="catalog-search" name="search" value="{{ $search }}"
                                placeholder="Buscar por título o ISBN..."
                                class="w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm placeholder:text-muted focus:border-coffee focus:ring-2 focus:ring-coffee" />
                        </div>
                        <div class="flex gap-2">
                            <button type="submit"
                                class="inline-flex items-center rounded-md bg-primary px-4 py-2 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment active:bg-primary-active">
                                Buscar
                            </button>
                            @if ($hasFilters)
                                <a href="{{ route('catalog.index') }}"
                                    class="inline-flex items-center rounded-md border border-line-strong bg-parchment px-4 py-2 text-xs font-bold uppercase tracking-widest text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-surface-muted hover:text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment">
                                    Limpiar
                                </a>
                            @endif
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <div>
                            <label for="catalog-author" class="sr-only">Filtrar por autor</label>
                            <select id="catalog-author" name="autor_id"
                                class="w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee">
                                <option value="">Todos los autores</option>
                                @foreach ($authors as $author)
                                    <option value="{{ $author->id }}" @selected($authorId == $author->id)>{{ $author->nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="catalog-category" class="sr-only">Filtrar por categoría</label>
                            <select id="catalog-category" name="categoria_libro_id"
                                class="w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee">
                                <option value="">Todas las categorías</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}" @selected($categoryId == $category->id)>{{ $category->nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="catalog-collection" class="sr-only">Filtrar por colección</label>
                            <select id="catalog-collection" name="coleccion_libro_id"
                                class="w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee">
                                <option value="">Todas las colecciones</option>
                                @foreach ($collections as $collection)
                                    <option value="{{ $collection->id }}" @selected($collectionId == $collection->id)>{{ $collection->nombre }}</option>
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
                                @if ($canSeeAvailability)
                                    <th scope="col" class="px-6 py-4">Disponibles</th>
                                @endif
                                <th scope="col" class="px-6 py-4 text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @forelse ($books as $book)
                                <tr class="transition duration-150 hover:bg-paper">
                                    <td class="px-6 py-4">
                                        <div class="font-semibold text-primary-active">{{ $book->titulo }}</div>
                                        <div class="text-xs text-muted">{{ $book->isbn ? 'ISBN '.$book->isbn : 'Sin ISBN registrado' }}</div>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-ink">
                                        {{ $book->authors->isNotEmpty() ? $book->authors->pluck('nombre')->join(', ') : '—' }}
                                    </td>
                                    <td class="px-6 py-4 text-sm text-ink">
                                        <div>{{ $book->categories->isNotEmpty() ? $book->categories->pluck('nombre')->join(', ') : 'Sin categorías' }}</div>
                                        <div class="text-xs text-muted">{{ $book->collections->isNotEmpty() ? $book->collections->pluck('nombre')->join(', ') : 'Sin colecciones' }}</div>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-ink">{{ $book->copies_count }}</td>
                                    @if ($canSeeAvailability)
                                        <td class="px-6 py-4">
                                            @if ($book->copies_count === 0)
                                                <span class="text-xs text-muted">Sin ejemplares</span>
                                            @elseif (($book->available_copies_count ?? 0) > 0)
                                                <x-etiqueta-estado variant="success">{{ $book->available_copies_count }} disponible(s)</x-etiqueta-estado>
                                            @else
                                                <x-etiqueta-estado variant="warning">Sin disponibilidad</x-etiqueta-estado>
                                            @endif
                                        </td>
                                    @endif
                                    <td class="px-6 py-4 text-center">
                                        <x-enlace-accion :href="route('catalog.show', $book)">Ver ficha</x-enlace-accion>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $canSeeAvailability ? 6 : 5 }}" class="px-6 py-4">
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

            @if ($books->hasPages())
                <x-panel :padded="false" class="px-6 py-4">
                    {{ $books->links() }}
                </x-panel>
            @endif
        </div>
    </div>
</x-app-layout>
