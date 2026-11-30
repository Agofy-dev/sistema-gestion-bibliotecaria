<x-app-layout>
    <div class="min-h-screen bg-paper py-8 sm:py-10">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

            @if (session('success'))
                <x-alert type="success" :message="session('success')" />
            @endif

            @if (session('error'))
                <x-alert type="error" :message="session('error')" />
            @endif

            <x-page-header
                eyebrow="Infraestructura"
                title="Gestión de Ubicaciones"
                description="Administre las ubicaciones registradas en la biblioteca.">
                @if (Auth::user()->hasPermission('locations', 'create'))
                    @slot('actions')
                        <a href="{{ route('locations.create') }}"
                            class="inline-flex items-center rounded-md bg-primary px-4 py-2.5 text-xs font-semibold uppercase tracking-widest text-parchment shadow transition ease-in-out duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">
                            <svg class="me-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                            </svg>
                            Nueva Ubicación
                        </a>
                    @endslot
                @endif
            </x-page-header>

            <!-- Buscador de Ubicaciones -->
            <x-panel :padded="false" class="p-4">
                <form action="{{ route('locations.index') }}" method="GET" class="flex flex-col gap-3 sm:flex-row">
                    <label for="locations-search" class="sr-only">Buscar ubicaciones por nombre o código</label>
                    <input type="text" id="locations-search" name="search" value="{{ $search ?? request('search') }}" placeholder="Buscar por nombre o código..."
                        class="flex-1 rounded-md border-line-strong bg-parchment text-sm text-ink shadow-sm placeholder:text-muted focus:border-coffee focus:ring-coffee" />
                    <div class="flex gap-2">
                        <button type="submit"
                            class="inline-flex items-center rounded-md bg-primary px-4 py-2 text-xs font-semibold uppercase tracking-widest text-parchment shadow transition ease-in-out duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">
                            Buscar
                        </button>
                        @if(request()->filled('search'))
                            <a href="{{ route('locations.index') }}"
                                class="inline-flex items-center rounded-md border border-line-strong bg-parchment px-4 py-2 text-xs font-semibold uppercase tracking-widest text-coffee shadow-sm transition ease-in-out duration-150 hover:bg-guest-parchment focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">
                                Limpiar
                            </a>
                        @endif
                    </div>
                </form>
            </x-panel>

            <!-- Tabla de Ubicaciones -->
            @if ($locations->isEmpty())
                <x-panel :padded="false">
                    <x-empty-state
                        title="Sin ubicaciones registradas"
                        :description="request()->filled('search') ? 'No se encontraron ubicaciones para «'.request('search').'».' : 'Aún no se han registrado ubicaciones en la biblioteca.'">
                        @if (Auth::user()->hasPermission('locations', 'create'))
                            <x-slot:action>
                                <a href="{{ route('locations.create') }}"
                                    class="inline-flex items-center rounded-md bg-primary px-4 py-2 text-xs font-semibold uppercase tracking-widest text-parchment shadow transition hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">
                                    Nueva Ubicación
                                </a>
                            </x-slot:action>
                        @endif
                    </x-empty-state>
                </x-panel>
            @else
                <x-panel :padded="false">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm text-ink">
                            <thead class="border-b border-line-strong bg-guest-parchment text-xs font-bold uppercase text-primary">
                                <tr>
                                    <th scope="col" class="px-6 py-4">ID</th>
                                    <th scope="col" class="px-6 py-4">Nombre</th>
                                    <th scope="col" class="px-6 py-4">Código</th>
                                    <th scope="col" class="px-6 py-4">Estado</th>
                                    <th scope="col" class="px-6 py-4 text-center">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                @foreach ($locations as $location)
                                    <tr class="transition duration-150 hover:bg-paper">
                                        <td class="px-6 py-4 font-bold text-coffee">
                                            #{{ $location->id }}
                                        </td>
                                        <td class="px-6 py-4 font-semibold text-primary-active">
                                            {{ $location->name }}
                                        </td>
                                        <td class="px-6 py-4 text-sm text-coffee">
                                            {{ $location->code }}
                                        </td>
                                        <td class="px-6 py-4">
                                            @if ($location->status)
                                                <x-status-badge variant="success">Activo</x-status-badge>
                                            @else
                                                <x-status-badge variant="neutral">Inactivo</x-status-badge>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 text-center">
                                            <div class="flex flex-wrap items-center justify-center gap-2">
                                                @if (Auth::user()->hasPermission('locations', 'read'))
                                                    <x-action-link :href="route('locations.show', $location)" variant="view">Ver</x-action-link>
                                                @endif
                                                @if (Auth::user()->hasPermission('locations', 'update'))
                                                    <x-action-link :href="route('locations.edit', $location)" variant="edit">Editar</x-action-link>
                                                @endif
                                                @if (Auth::user()->hasPermission('locations', 'delete'))
                                                    <x-action-link :href="route('locations.destroy', $location)" variant="delete"
                                                        method="DELETE" confirm="¿Está seguro de eliminar esta ubicación?">Eliminar</x-action-link>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </x-panel>
            @endif

            <!-- Paginación -->
            @if ($locations->hasPages())
                <x-panel :padded="false" class="px-6 py-4">
                    {{ $locations->links() }}
                </x-panel>
            @endif

        </div>
    </div>
</x-app-layout>
