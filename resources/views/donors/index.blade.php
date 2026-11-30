<x-app-layout>
    @php
        $searchValue = $search ?? request('search');
        $hasFilters = $searchValue !== '' && $searchValue !== null;
    @endphp

    <div class="min-h-screen bg-paper py-8 sm:py-10">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

            @if (session('success'))
                <x-alert type="success" :message="session('success')" />
            @endif

            @if (session('error'))
                <x-alert type="error" :message="session('error')" />
            @endif

            <x-page-header
                eyebrow="Administración"
                title="Gestión de Donantes"
                description="Administre los donantes registrados en la biblioteca.">
                @if (Auth::user()->hasPermission('register_donations'))
                    @slot('actions')
                        <a href="{{ route('donors.create') }}"
                            class="inline-flex items-center gap-2 rounded-md bg-primary px-4 py-2.5 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment active:bg-primary-active">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                            </svg>
                            Nuevo Donante
                        </a>
                    @endslot
                @endif
            </x-page-header>

            {{-- Buscador de donantes --}}
            <x-panel :padded="false" class="p-4">
                <form action="{{ route('donors.index') }}" method="GET" class="flex flex-col gap-3 sm:flex-row">
                    <label for="donors-search" class="sr-only">Buscar donantes por nombre</label>
                    <input type="text" id="donors-search" name="search" value="{{ $searchValue }}"
                        placeholder="Buscar por nombre..."
                        class="flex-1 rounded-md border-line-strong bg-parchment text-sm text-ink shadow-sm placeholder:text-muted focus:border-coffee focus:ring-coffee" />
                    <div class="flex gap-2">
                        <button type="submit"
                            class="inline-flex items-center rounded-md bg-primary px-4 py-2 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment active:bg-primary-active">
                            Buscar
                        </button>
                        @if ($hasFilters)
                            <a href="{{ route('donors.index') }}"
                                class="inline-flex items-center rounded-md border border-line-strong bg-parchment px-4 py-2 text-xs font-bold uppercase tracking-widest text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-surface-muted hover:text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment">
                                Limpiar
                            </a>
                        @endif
                    </div>
                </form>
            </x-panel>

            <x-panel :padded="false">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-ink">
                        <caption class="sr-only">Listado de donantes registrados en la biblioteca</caption>
                        <thead class="border-b border-line-strong bg-surface-muted text-xs font-bold uppercase text-primary">
                            <tr>
                                <th scope="col" class="px-6 py-4">ID</th>
                                <th scope="col" class="px-6 py-4">Nombre</th>
                                <th scope="col" class="px-6 py-4">Estado</th>
                                <th scope="col" class="px-6 py-4 text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @forelse ($donors as $donor)
                                <tr class="transition duration-150 hover:bg-paper">
                                    <td class="px-6 py-4 font-bold text-coffee">
                                        #{{ $donor->id }}
                                    </td>
                                    <td class="px-6 py-4 font-semibold text-primary-active">
                                        {{ $donor->name }}
                                    </td>
                                    <td class="px-6 py-4">
                                        <x-status-badge :variant="$donor->status ? 'success' : 'neutral'">
                                            {{ $donor->status ? 'Activo' : 'Inactivo' }}
                                        </x-status-badge>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="flex flex-wrap items-center justify-center gap-2">
                                            @if (Auth::user()->hasPermission('register_donations'))
                                                <x-action-link :href="route('donors.show', $donor)">
                                                    Ver
                                                </x-action-link>
                                            @endif

                                            @if (Auth::user()->hasPermission('register_donations'))
                                                <x-action-link :href="route('donors.edit', $donor)" variant="edit">
                                                    Editar
                                                </x-action-link>
                                            @endif

                                            @if (Auth::user()->hasPermission('register_donations'))
                                                <x-action-link :href="route('donors.destroy', $donor)" variant="delete"
                                                    method="DELETE" confirm="¿Está seguro de eliminar este donante?">
                                                    Eliminar
                                                </x-action-link>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-6 py-4">
                                        @if ($hasFilters)
                                            <x-empty-state
                                                title="Sin resultados"
                                                :description="'No se encontraron donantes para «'.$searchValue.'». Ajuste la búsqueda o límpiela para ver el directorio completo.'">
                                                <x-slot:action>
                                                    <a href="{{ route('donors.index') }}"
                                                        class="inline-flex items-center rounded-md border border-line-strong bg-parchment px-4 py-2 text-xs font-bold uppercase tracking-widest text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-surface-muted hover:text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment">
                                                        Limpiar búsqueda
                                                    </a>
                                                </x-slot:action>
                                            </x-empty-state>
                                        @else
                                            <x-empty-state
                                                title="Aún no hay donantes registrados"
                                                description="No se encontraron donantes registrados en la base de datos.">
                                                @if (Auth::user()->hasPermission('register_donations'))
                                                    <x-slot:action>
                                                        <a href="{{ route('donors.create') }}"
                                                            class="inline-flex items-center rounded-md bg-primary px-5 py-2.5 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment active:bg-primary-active">
                                                            Registrar el primer donante
                                                        </a>
                                                    </x-slot:action>
                                                @endif
                                            </x-empty-state>
                                        @endif
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-panel>

            @if ($donors->hasPages())
                <x-panel :padded="false" class="px-6 py-4">
                    {{ $donors->links() }}
                </x-panel>
            @endif

        </div>
    </div>
</x-app-layout>
