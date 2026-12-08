<x-app-layout>
    @php
        $searchValue = $search ?? request('search');
        $hasFilters = $searchValue !== '' && $searchValue !== null;
    @endphp

    <div class="min-h-screen bg-paper py-10">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

            @if (session('success'))
                <x-alerta type="success" :message="session('success')" />
            @endif

            @if (session('error'))
                <x-alerta type="error" :message="session('error')" />
            @endif

            {{-- Encabezado de la página --}}
            <x-encabezado-pagina
                eyebrow="Acervo y catálogo"
                title="Gestión de autores"
                description="Administre el catálogo de autores registrados en la biblioteca.">
                @if (Auth::user()->tienePermiso('gestionar_libros'))
                    @slot('actions')
                        <a href="{{ route('autores.crear') }}"
                            class="inline-flex items-center gap-2 rounded-md bg-primary px-5 py-2.5 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment active:bg-primary-active">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                            </svg>
                            Nuevo autor
                        </a>
                    @endslot
                @endif
            </x-encabezado-pagina>

            {{-- Buscador de autores --}}
            <x-panel :padded="false" class="p-4">
                <form action="{{ route('autores.listar') }}" method="GET" class="flex flex-col gap-3 sm:flex-row">
                    <label for="autores-search" class="sr-only">Buscar autores</label>
                    <input type="text" id="autores-search" name="search" value="{{ $searchValue }}"
                        placeholder="Buscar por nombre o código..."
                        class="flex-1 rounded-md border-line-strong bg-input text-sm text-ink shadow-sm placeholder:text-muted focus:border-coffee focus:ring-2 focus:ring-coffee" />
                    <div class="flex gap-2">
                        <button type="submit"
                            class="inline-flex items-center rounded-md bg-primary px-4 py-2 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment active:bg-primary-active">
                            Buscar
                        </button>
                        @if ($hasFilters)
                            <a href="{{ route('autores.listar') }}"
                                class="inline-flex items-center rounded-md border border-line-strong bg-parchment px-4 py-2 text-xs font-bold uppercase tracking-widest text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-surface-muted hover:text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment">
                                Limpiar
                            </a>
                        @endif
                    </div>
                </form>
            </x-panel>

            {{-- Tabla de autores --}}
            <x-panel :padded="false">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-ink">
                        <caption class="sr-only">Listado de autores registrados en el catálogo</caption>
                        <thead class="border-b border-line-strong bg-surface-muted text-xs font-bold uppercase text-primary">
                            <tr>
                                <th scope="col" class="px-6 py-4">ID</th>
                                <th scope="col" class="px-6 py-4">Autor</th>
                                <th scope="col" class="px-6 py-4">Nacionalidad</th>
                                <th scope="col" class="px-6 py-4 text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @forelse ($autores as $autor)
                                <tr class="transition duration-150 hover:bg-paper">
                                    <td class="px-6 py-4 font-bold text-coffee">
                                        #{{ $autor->id }}
                                    </td>
                                    <td class="px-6 py-4 font-semibold text-primary-active">
                                        {{ trim($autor->nombre.' '.($autor->apellido ?? '')) }}
                                    </td>
                                    <td class="px-6 py-4 text-ink">
                                        {{ $autor->nacionalidad ?? '—' }}
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="flex flex-wrap items-center justify-center gap-2">
                                            @if(Auth::user()->tienePermiso('gestionar_libros'))
                                                <x-enlace-accion :href="route('autores.mostrar', $autor)">
                                                    Ver
                                                </x-enlace-accion>
                                            @endif

                                            @if(Auth::user()->tienePermiso('gestionar_libros'))
                                                <x-enlace-accion :href="route('autores.editar', $autor)" variant="edit">
                                                    Editar
                                                </x-enlace-accion>
                                            @endif

                                            @if(Auth::user()->tienePermiso('gestionar_libros'))
                                                <x-enlace-accion :href="route('autores.eliminar', $autor)" variant="delete"
                                                    method="DELETE" confirm="¿Está seguro de eliminar este autor?">
                                                    Eliminar
                                                </x-enlace-accion>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-6 py-4">
                                        @if ($hasFilters)
                                            <x-estado-vacio
                                                title="Sin resultados"
                                                :description="'No se encontraron autores para «'.$searchValue.'». Ajuste la búsqueda o límpiela para ver el directorio completo.'" />
                                        @else
                                            <x-estado-vacio
                                                title="Aún no hay autores registrados"
                                                description="No se encontraron autores registrados en la base de datos.">
                                                @if (Auth::user()->tienePermiso('gestionar_libros'))
                                                    @slot('action')
                                                        <a href="{{ route('autores.crear') }}"
                                                            class="inline-flex items-center rounded-md bg-primary px-5 py-2.5 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment active:bg-primary-active">
                                                            Registrar el primer autor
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

            {{-- Paginación --}}
            @if ($autores->hasPages())
                <x-panel :padded="false" class="px-6 py-4">
                    {{ $autores->links() }}
                </x-panel>
            @endif

        </div>
    </div>
</x-app-layout>
