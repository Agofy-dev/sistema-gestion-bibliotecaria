<x-app-layout>
    @php
        $searchValue = $search ?? request('search');
        $selectedAutor = $autorId ?? request('autor_id');
        $categoriaSeleccionada = $categoriaId ?? request('categoria_libro_id');
        $coleccionSeleccionada = $coleccionId ?? request('coleccion_libro_id');

        $hasFilters = ($searchValue !== '' && $searchValue !== null)
            || $selectedAutor
            || $categoriaSeleccionada
            || $coleccionSeleccionada;

        $chipsFiltros = array_values(array_filter([
            ($searchValue !== '' && $searchValue !== null) ? 'Búsqueda: «'.$searchValue.'»' : null,
            $selectedAutor ? 'Autor: '.($autores->firstWhere('id', $selectedAutor)?->nombre ?? $selectedAutor) : null,
            $categoriaSeleccionada ? 'Categoría: '.($categorias->firstWhere('id', $categoriaSeleccionada)?->nombre ?? $categoriaSeleccionada) : null,
            $coleccionSeleccionada ? 'Colección: '.($colecciones->firstWhere('id', $coleccionSeleccionada)?->nombre ?? $coleccionSeleccionada) : null,
        ]));
    @endphp

    <div class="min-h-screen bg-paper py-10">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

            @if (session('success'))
                <x-alerta type="success" :message="session('success')" />
            @endif

            @if (session('error'))
                <x-alerta type="error" :message="session('error')" />
            @endif

            <x-encabezado-pagina
                eyebrow="Acervo y catálogo"
                title="Gestión de libros"
                description="Administre la ficha bibliográfica de las obras registradas en la biblioteca.">
                @if (Auth::user()->tienePermiso('gestionar_libros'))
                    @slot('actions')
                        <a href="{{ route('libros.crear') }}"
                            class="inline-flex items-center gap-2 rounded-md bg-primary px-5 py-2.5 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment active:bg-primary-active">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                            </svg>
                            Nuevo libro
                        </a>
                    @endslot
                @endif
            </x-encabezado-pagina>

            <x-panel-filtros
                titulo="Buscar libros"
                boton="Buscar"
                :accion="route('libros.listar')"
                :hay-filtros="$hasFilters"
                :limpiar="route('libros.listar')"
                :chips="$chipsFiltros">
                <div>
                    <x-input-label for="libros-search" value="Título o ISBN" />
                    <input type="text" id="libros-search" name="search" value="{{ $searchValue }}"
                        placeholder="Buscar por título o ISBN..."
                        class="w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm placeholder:text-muted focus:border-coffee focus:ring-2 focus:ring-coffee" />
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <x-input-label for="libros-autor" value="Autor" />
                        <select id="libros-autor" name="autor_id"
                            class="w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee">
                            <option value="">Todos los autores</option>
                            @foreach ($autores as $autor)
                                <option value="{{ $autor->id }}" @selected($selectedAutor == $autor->id)>
                                    {{ $autor->nombre }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <x-input-label for="libros-categoria" value="Categoría" />
                        <select id="libros-categoria" name="categoria_libro_id"
                            class="w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee">
                            <option value="">Todas las categorías</option>
                            @foreach ($categorias as $categoria)
                                <option value="{{ $categoria->id }}" @selected($categoriaSeleccionada == $categoria->id)>
                                    {{ $categoria->nombre }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <x-input-label for="libros-coleccion" value="Colección" />
                        <select id="libros-coleccion" name="coleccion_libro_id"
                            class="w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee">
                            <option value="">Todas las colecciones</option>
                            @foreach ($colecciones as $coleccion)
                                <option value="{{ $coleccion->id }}" @selected($coleccionSeleccionada == $coleccion->id)>
                                    {{ $coleccion->nombre }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </x-panel-filtros>

            <x-panel :padded="false">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-ink">
                        <caption class="sr-only">Listado de obras registradas en el catálogo</caption>
                        <thead class="border-b border-line-strong bg-surface-muted text-xs font-bold uppercase text-primary">
                            <tr>
                                <th scope="col" class="px-6 py-4">ID</th>
                                <th scope="col" class="px-6 py-4">Título</th>
                                <th scope="col" class="px-6 py-4">ISBN</th>
                                <th scope="col" class="px-6 py-4">Autores</th>
                                <th scope="col" class="px-6 py-4">Ejemplares</th>
                                <th scope="col" class="px-6 py-4 text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @forelse ($libros as $libro)
                                <tr class="transition duration-150 hover:bg-paper">
                                    <td class="px-6 py-4 font-bold text-coffee">
                                        #{{ $libro->id }}
                                    </td>
                                    <td class="px-6 py-4 font-semibold text-primary-active">
                                        {{ $libro->titulo }}
                                    </td>
                                    <td class="px-6 py-4 text-sm text-coffee">
                                        {{ $libro->isbn ?? '—' }}
                                    </td>
                                    <td class="px-6 py-4 text-sm text-ink">
                                        {{ $libro->autores->isNotEmpty() ? $libro->autores->pluck('nombre')->join(', ') : '—' }}
                                    </td>
                                    <td class="px-6 py-4 text-sm text-ink">
                                        {{ $libro->ejemplares_count }}
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="flex flex-wrap items-center justify-center gap-2">
                                            @if(Auth::user()->tienePermiso('gestionar_libros'))
                                                <x-enlace-accion :href="route('libros.mostrar', $libro)">
                                                    Ver
                                                </x-enlace-accion>

                                                <x-enlace-accion :href="route('libros.editar', $libro)" variant="edit">
                                                    Editar
                                                </x-enlace-accion>

                                                <x-enlace-accion :href="route('libros.eliminar', $libro)" variant="delete"
                                                    method="DELETE" confirm="¿Está seguro de eliminar este libro?">
                                                    Eliminar
                                                </x-enlace-accion>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-4">
                                        @if ($hasFilters)
                                            <x-estado-vacio
                                                title="Sin resultados"
                                                description="No se encontraron obras para los filtros aplicados. Ajuste la búsqueda o límpiela para ver todo el catálogo." />
                                        @else
                                            <x-estado-vacio
                                                title="Aún no hay libros registrados"
                                                description="No se encontraron obras registradas en la base de datos.">
                                                @if (Auth::user()->tienePermiso('gestionar_libros'))
                                                    @slot('action')
                                                        <a href="{{ route('libros.crear') }}"
                                                            class="inline-flex items-center rounded-md bg-primary px-5 py-2.5 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment active:bg-primary-active">
                                                            Registrar el primer libro
                                                        </a>
                                                    @endslot
                                                @endif
                                            </x-estado-vacio>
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
