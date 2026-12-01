<x-app-layout>
    @php
        $searchValue = $search ?? request('search');
        $selectedType = $tipoDonante ?? request('tipo_donante');
        $types = $tiposDonante ?? \App\Models\Donante::tipos();
        $hasFilters = ($searchValue !== '' && $searchValue !== null) || $selectedType;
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
                eyebrow="Administración"
                title="Gestión de Donantes"
                description="Administre las personas naturales y jurídicas que realizan donaciones a la biblioteca.">
                @if (Auth::user()->tienePermiso('registrar_donaciones'))
                    @slot('actions')
                        <a href="{{ route('donantes.crear') }}"
                            class="inline-flex items-center gap-2 rounded-md bg-primary px-4 py-2.5 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment active:bg-primary-active">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                            </svg>
                            Nuevo Donante
                        </a>
                    @endslot
                @endif
            </x-encabezado-pagina>

            <x-panel>
                <form action="{{ route('donantes.listar') }}" method="GET" class="flex flex-col gap-3">
                    <div class="flex flex-col gap-3 sm:flex-row">
                        <label for="donantes-search" class="sr-only">Buscar donantes</label>
                        <input type="text" id="donantes-search" name="search" value="{{ $searchValue }}"
                            placeholder="Buscar por nombre, teléfono o correo..."
                            class="flex-1 rounded-md border-line-strong bg-input text-sm text-ink shadow-sm placeholder:text-muted focus:border-coffee focus:ring-coffee" />
                        <div class="flex gap-2">
                            <button type="submit"
                                class="inline-flex items-center rounded-md bg-primary px-4 py-2 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment active:bg-primary-active">
                                Buscar
                            </button>
                            @if ($hasFilters)
                                <a href="{{ route('donantes.listar') }}"
                                    class="inline-flex items-center rounded-md border border-line-strong bg-parchment px-4 py-2 text-xs font-bold uppercase tracking-widest text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-surface-muted hover:text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment">
                                    Limpiar
                                </a>
                            @endif
                        </div>
                    </div>
                    <div>
                        <label for="donantes-type" class="sr-only">Filtrar por tipo de donante</label>
                        <select id="donantes-type" name="tipo_donante"
                            class="w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee">
                            <option value="">Todos los tipos de donante</option>
                            @foreach ($types as $key => $label)
                                <option value="{{ $key }}" @selected($selectedType === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </form>
            </x-panel>

            <x-panel :padded="false">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-ink">
                        <caption class="sr-only">Listado de donantes registrados en la biblioteca</caption>
                        <thead class="border-b border-line-strong bg-surface-muted text-xs font-bold uppercase tracking-wider text-primary">
                            <tr>
                                <th scope="col" class="px-6 py-4">ID</th>
                                <th scope="col" class="px-6 py-4">Nombre o razón social</th>
                                <th scope="col" class="px-6 py-4">Tipo</th>
                                <th scope="col" class="px-6 py-4">Contacto</th>
                                <th scope="col" class="px-6 py-4 text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @forelse ($donantes as $donante)
                                <tr class="transition duration-150 hover:bg-surface-muted/60">
                                    <td class="px-6 py-4 font-bold text-coffee">
                                        #{{ $donante->id }}
                                    </td>
                                    <td class="px-6 py-4 font-semibold text-ink">
                                        {{ $donante->nombre }}
                                    </td>
                                    <td class="px-6 py-4">
                                        <x-etiqueta-estado :variant="$donante->tipo_donante === \App\Models\Donante::TIPO_PERSONA_JURIDICA ? 'info' : 'neutral'">
                                            {{ $types[$donante->tipo_donante] ?? $donante->tipo_donante }}
                                        </x-etiqueta-estado>
                                    </td>
                                    <td class="px-6 py-4 text-muted">
                                        <span class="block">{{ $donante->telefono ?: '—' }}</span>
                                        <span class="block text-xs">{{ $donante->correo ?: '—' }}</span>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="flex flex-wrap items-center justify-center gap-2">
                                            <x-enlace-accion :href="route('donantes.mostrar', $donante)">Ver</x-enlace-accion>
                                            <x-enlace-accion :href="route('donantes.editar', $donante)" variant="edit">Editar</x-enlace-accion>
                                            <x-enlace-accion :href="route('donantes.eliminar', $donante)" variant="delete"
                                                method="DELETE" confirm="¿Está seguro de eliminar este donante?">Eliminar</x-enlace-accion>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="p-0">
                                        @if ($hasFilters)
                                            <x-estado-vacio
                                                title="Sin resultados"
                                                :description="'No se encontraron donantes para los filtros aplicados. Ajuste la búsqueda o límpiela para ver el directorio completo.'">
                                                <x-slot:action>
                                                    <a href="{{ route('donantes.listar') }}"
                                                        class="inline-flex items-center rounded-md border border-line-strong bg-parchment px-4 py-2 text-xs font-bold uppercase tracking-widest text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-surface-muted hover:text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment">
                                                        Limpiar filtros
                                                    </a>
                                                </x-slot:action>
                                            </x-estado-vacio>
                                        @else
                                            <x-estado-vacio
                                                title="Aún no hay donantes registrados"
                                                description="Registre el primer donante para documentar el origen de las donaciones de la biblioteca.">
                                                @if (Auth::user()->tienePermiso('registrar_donaciones'))
                                                    <x-slot:action>
                                                        <a href="{{ route('donantes.crear') }}"
                                                            class="inline-flex items-center rounded-md bg-primary px-5 py-2.5 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment active:bg-primary-active">
                                                            Registrar el primer donante
                                                        </a>
                                                    </x-slot:action>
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

            @if ($donantes->hasPages())
                <x-panel :padded="false" class="px-6 py-4">
                    {{ $donantes->links() }}
                </x-panel>
            @endif

        </div>
    </div>
</x-app-layout>
