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
                title="Gestión de Estantes"
                description="Administre los estantes registrados en las ubicaciones de la biblioteca.">
                @if (Auth::user()->hasPermission('book_cases', 'create'))
                    @slot('actions')
                        <a href="{{ route('book-cases.create') }}"
                            class="inline-flex items-center rounded-md bg-primary px-4 py-2.5 text-xs font-semibold uppercase tracking-widest text-parchment shadow transition ease-in-out duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">
                            <svg class="me-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                            </svg>
                            Nuevo Estante
                        </a>
                    @endslot
                @endif
            </x-page-header>

            <!-- Buscador de Estantes -->
            <x-panel :padded="false" class="p-4">
                <form action="{{ route('book-cases.index') }}" method="GET" class="flex flex-col gap-3 sm:flex-row">
                    <label for="book-cases-search" class="sr-only">Buscar estantes por nombre, código o tipo</label>
                    <input type="text" id="book-cases-search" name="search" value="{{ $search ?? request('search') }}" placeholder="Buscar por nombre, código o tipo..."
                        class="flex-1 rounded-md border-line-strong bg-parchment text-sm text-ink shadow-sm placeholder:text-muted focus:border-coffee focus:ring-coffee" />
                    <div class="flex gap-2">
                        <button type="submit"
                            class="inline-flex items-center rounded-md bg-primary px-4 py-2 text-xs font-semibold uppercase tracking-widest text-parchment shadow transition ease-in-out duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">
                            Buscar
                        </button>
                        @if(request()->filled('search'))
                            <a href="{{ route('book-cases.index') }}"
                                class="inline-flex items-center rounded-md border border-line-strong bg-parchment px-4 py-2 text-xs font-semibold uppercase tracking-widest text-coffee shadow-sm transition ease-in-out duration-150 hover:bg-guest-parchment focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">
                                Limpiar
                            </a>
                        @endif
                    </div>
                </form>
            </x-panel>

            <!-- Tabla de Estantes -->
            @if ($cases->isEmpty())
                <x-panel :padded="false">
                    <x-empty-state
                        title="Sin estantes registrados"
                        :description="request()->filled('search') ? 'No se encontraron estantes para «'.request('search').'».' : 'Aún no se han registrado estantes en la biblioteca.'">
                        @if (Auth::user()->hasPermission('book_cases', 'create'))
                            <x-slot:action>
                                <a href="{{ route('book-cases.create') }}"
                                    class="inline-flex items-center rounded-md bg-primary px-4 py-2 text-xs font-semibold uppercase tracking-widest text-parchment shadow transition hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">
                                    Nuevo Estante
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
                                    <th scope="col" class="px-6 py-4">Ubicación</th>
                                    <th scope="col" class="px-6 py-4">Tipo</th>
                                    <th scope="col" class="px-6 py-4">Estado</th>
                                    <th scope="col" class="px-6 py-4 text-center">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                @foreach ($cases as $case)
                                    <tr class="transition duration-150 hover:bg-paper">
                                        <td class="px-6 py-4 font-bold text-coffee">
                                            #{{ $case->id }}
                                        </td>
                                        <td class="px-6 py-4 font-semibold text-primary-active">
                                            {{ $case->name }}
                                        </td>
                                        <td class="px-6 py-4 text-sm text-coffee">
                                            {{ $case->code }}
                                        </td>
                                        <td class="px-6 py-4 text-sm text-ink">
                                            {{ $case->location?->name ?? '—' }}
                                            @if($case->location?->trashed())
                                                <x-status-badge variant="danger" class="ms-1">Eliminada</x-status-badge>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 text-sm text-ink">
                                            {{ $case->type }}
                                        </td>
                                        <td class="px-6 py-4">
                                            @if ($case->status)
                                                <x-status-badge variant="success">Activo</x-status-badge>
                                            @else
                                                <x-status-badge variant="neutral">Inactivo</x-status-badge>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 text-center">
                                            <div class="flex flex-wrap items-center justify-center gap-2">
                                                @if (Auth::user()->hasPermission('book_cases', 'read'))
                                                    <x-action-link :href="route('book-cases.show', $case)" variant="view">Ver</x-action-link>
                                                @endif
                                                @if (Auth::user()->hasPermission('book_cases', 'update'))
                                                    <x-action-link :href="route('book-cases.edit', $case)" variant="edit">Editar</x-action-link>
                                                @endif
                                                @if (Auth::user()->hasPermission('book_cases', 'delete'))
                                                    <x-action-link :href="route('book-cases.destroy', $case)" variant="delete"
                                                        method="DELETE" confirm="¿Está seguro de eliminar este estante?">Eliminar</x-action-link>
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
            @if ($cases->hasPages())
                <x-panel :padded="false" class="px-6 py-4">
                    {{ $cases->links() }}
                </x-panel>
            @endif

        </div>
    </div>
</x-app-layout>
