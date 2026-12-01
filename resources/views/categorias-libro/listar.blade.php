<x-app-layout>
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
                title="Gestión de Categorías"
                description="Administre las categorías bibliográficas registradas en la biblioteca.">
                @if (Auth::user()->tienePermiso('gestionar_categorias'))
                    <x-slot name="actions">
                        <a href="{{ route('categorias-libro.crear') }}"
                           class="inline-flex items-center justify-center gap-2 rounded-md bg-primary px-4 py-2.5 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 active:bg-primary-active">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                            </svg>
                            Nueva Categoría
                        </a>
                    </x-slot>
                @endif
            </x-encabezado-pagina>

            <x-panel>
                <form action="{{ route('categorias-libro.listar') }}" method="GET" class="flex flex-col gap-3 sm:flex-row">
                    <label for="categorias-libro-search" class="sr-only">Buscar categorías</label>
                    <input id="categorias-libro-search" type="text" name="search" value="{{ $search ?? request('search') }}"
                           placeholder="Buscar por nombre..."
                           class="w-full flex-1 rounded-md border-line-strong bg-parchment text-sm text-ink shadow-sm placeholder:text-muted focus:border-coffee focus:ring-coffee" />
                    <div class="flex gap-2">
                        <button type="submit"
                                class="inline-flex items-center justify-center rounded-md bg-primary px-4 py-2 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 active:bg-primary-active">
                            Buscar
                        </button>
                        @if(($search ?? request('search')) !== '' && ($search ?? request('search')) !== null)
                            <a href="{{ route('categorias-libro.listar') }}"
                               class="inline-flex items-center justify-center rounded-md border border-line-strong bg-parchment px-4 py-2 text-xs font-bold uppercase tracking-widest text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-surface-muted focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">
                                Limpiar
                            </a>
                        @endif
                    </div>
                </form>
            </x-panel>

            <x-panel :padded="false">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-ink">
                        <thead class="border-b border-line-strong bg-surface-muted text-xs font-bold uppercase tracking-wider text-primary">
                            <tr>
                                <th scope="col" class="whitespace-nowrap px-4 py-3">ID</th>
                                <th scope="col" class="whitespace-nowrap px-4 py-3">Nombre</th>
                                <th scope="col" class="whitespace-nowrap px-4 py-3">Descripción</th>
                                <th scope="col" class="whitespace-nowrap px-4 py-3 text-right">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @forelse ($categorias as $categoria)
                                <tr class="transition-colors duration-150 hover:bg-surface-muted/60">
                                    <td class="px-4 py-3 font-bold text-coffee">
                                        #{{ $categoria->id }}
                                    </td>
                                    <td class="px-4 py-3 font-semibold text-ink">
                                        {{ $categoria->nombre }}
                                    </td>
                                    <td class="px-4 py-3 text-coffee">
                                        {{ $categoria->descripcion ?? '—' }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="flex flex-wrap items-center justify-end gap-2">
                                            @if (Auth::user()->tienePermiso('gestionar_categorias'))
                                                <x-enlace-accion :href="route('categorias-libro.mostrar', $categoria)" variant="view">Ver</x-enlace-accion>
                                            @endif
                                            @if (Auth::user()->tienePermiso('gestionar_categorias'))
                                                <x-enlace-accion :href="route('categorias-libro.editar', $categoria)" variant="edit">Editar</x-enlace-accion>
                                            @endif
                                            @if (Auth::user()->tienePermiso('gestionar_categorias'))
                                                <x-enlace-accion :href="route('categorias-libro.eliminar', $categoria)" variant="delete"
                                                               method="DELETE" confirm="¿Está seguro de eliminar esta categoría?">Eliminar</x-enlace-accion>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="p-0">
                                        @if(($search ?? request('search')) !== '' && ($search ?? request('search')) !== null)
                                            <x-estado-vacio
                                                title="Sin categorías para esta búsqueda"
                                                description="No se encontraron categorías para «{{ $search ?? request('search') }}». Revise el término o limpie el filtro." />
                                        @else
                                            <x-estado-vacio
                                                title="Aún no hay categorías registradas"
                                                description="Cree la primera categoría bibliográfica para clasificar el acervo de la biblioteca.">
                                                @if (Auth::user()->tienePermiso('gestionar_categorias'))
                                                    <x-slot name="action">
                                                        <a href="{{ route('categorias-libro.crear') }}"
                                                           class="inline-flex items-center justify-center gap-2 rounded-md bg-primary px-4 py-2 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 active:bg-primary-active">
                                                            Crear categoría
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

                @if ($categorias->hasPages())
                    <x-slot name="footer">
                        {{ $categorias->links() }}
                    </x-slot>
                @endif
            </x-panel>

        </div>
    </div>
</x-app-layout>
