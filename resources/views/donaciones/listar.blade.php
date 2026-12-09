<x-app-layout>
    @php
        $searchValue = $search ?? request('search');
        $selectedStatus = $estado ?? request('estado');
        $selectedType = $tipoDonacion ?? request('tipo_donacion');
        $statusLabels = $estados ?? \App\Models\Donacion::estados();
        $typeLabels = $tiposDonacion ?? \App\Models\Donacion::tipos();
        $hasFilters = ($searchValue !== '' && $searchValue !== null)
            || $selectedStatus
            || $selectedType;

        $statusVariants = [
            \App\Models\Donacion::ESTADO_RECIBIDA => 'warning',
            \App\Models\Donacion::ESTADO_ACEPTADA => 'success',
            \App\Models\Donacion::ESTADO_RECHAZADA => 'danger',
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
                eyebrow="Circulación"
                title="Gestión de donaciones"
                description="Registre las donaciones recibidas y consulte la decisión institucional del Director.">
                @if (Auth::user()->tienePermiso('registrar_donaciones'))
                    <x-slot name="actions">
                        <a href="{{ route('donaciones.crear') }}"
                           class="inline-flex items-center justify-center gap-2 rounded-md bg-primary px-4 py-2.5 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 active:bg-primary-active">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                            </svg>
                            Registrar donación
                        </a>
                    </x-slot>
                @endif
            </x-encabezado-pagina>

            <x-panel>
                <form action="{{ route('donaciones.listar') }}" method="GET" class="space-y-3">
                    <div class="flex flex-col gap-3 sm:flex-row">
                        <label for="donaciones-search" class="sr-only">Buscar donaciones</label>
                        <input id="donaciones-search" type="text" name="search" value="{{ $searchValue }}"
                               placeholder="Buscar por donante o descripción..."
                               class="w-full flex-1 rounded-md border-line-strong bg-input text-sm text-ink shadow-sm placeholder:text-muted focus:border-coffee focus:ring-coffee" />
                        <div class="flex gap-2">
                            <button type="submit"
                                    class="inline-flex items-center justify-center rounded-md bg-primary px-4 py-2 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 active:bg-primary-active">
                                Buscar
                            </button>
                            @if ($hasFilters)
                                <a href="{{ route('donaciones.listar') }}"
                                   class="inline-flex items-center justify-center rounded-md border border-line-strong bg-parchment px-4 py-2 text-xs font-bold uppercase tracking-widest text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-surface-muted focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">
                                    Limpiar
                                </a>
                            @endif
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label for="donaciones-status" class="sr-only">Filtrar por estado</label>
                            <select id="donaciones-status" name="estado"
                                class="w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee">
                                <option value="">Todos los estados</option>
                                @foreach ($statusLabels as $key => $label)
                                    <option value="{{ $key }}" @selected($selectedStatus === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="donaciones-type" class="sr-only">Filtrar por tipo</label>
                            <select id="donaciones-type" name="tipo_donacion"
                                class="w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee">
                                <option value="">Todos los tipos</option>
                                @foreach ($typeLabels as $key => $label)
                                    <option value="{{ $key }}" @selected($selectedType === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </form>
            </x-panel>

            <x-panel :padded="false">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-ink">
                        <caption class="sr-only">Listado de donaciones registradas</caption>
                        <thead class="border-b border-line-strong bg-surface-muted text-xs font-bold uppercase tracking-wider text-primary">
                            <tr>
                                <th scope="col" class="whitespace-nowrap px-4 py-3">ID</th>
                                <th scope="col" class="whitespace-nowrap px-4 py-3">Recibida</th>
                                <th scope="col" class="whitespace-nowrap px-4 py-3">Donante</th>
                                <th scope="col" class="whitespace-nowrap px-4 py-3">Tipo</th>
                                <th scope="col" class="whitespace-nowrap px-4 py-3">Importe</th>
                                <th scope="col" class="whitespace-nowrap px-4 py-3">Estado</th>
                                <th scope="col" class="whitespace-nowrap px-4 py-3">Registrada por</th>
                                <th scope="col" class="whitespace-nowrap px-4 py-3 text-right">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @forelse ($donaciones as $donacion)
                                <tr class="transition-colors duration-150 hover:bg-surface-muted/60">
                                    <td class="px-4 py-3 font-bold text-coffee">
                                        #{{ $donacion->id }}
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-muted">
                                        {{ $donacion->recibida_en?->format('d/m/Y') ?? '—' }}
                                    </td>
                                    <td class="px-4 py-3 font-semibold text-ink">
                                        {{ $donacion->donante?->nombre ?? '—' }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <x-etiqueta-estado :variant="$donacion->esMonetaria() ? 'info' : 'neutral'">
                                            {{ $donacion->etiquetaTipo() }}
                                        </x-etiqueta-estado>
                                        @if ($donacion->renglones->isNotEmpty())
                                            @php
                                                $resumenTipos = collect($donacion->resumenTiposRenglones())
                                                    ->map(fn (array $fila): string => $fila['cantidad'] > 1
                                                        ? $fila['etiqueta'].' ×'.$fila['cantidad']
                                                        : $fila['etiqueta'])
                                                    ->implode(', ');
                                            @endphp
                                            <p class="mt-1 text-xs text-muted">
                                                {{ $donacion->renglones->count() }}
                                                {{ $donacion->renglones->count() === 1 ? 'renglón' : 'renglones' }}:
                                                {{ $resumenTipos }}
                                            </p>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-muted">
                                        @forelse ($donacion->importesMonetarios() as $moneda => $total)
                                            <span class="block">
                                                {{ number_format($total, 2, ',', '.') }}
                                                {{ \App\Models\Donacion::monedas()[$moneda] ?? $moneda }}
                                            </span>
                                        @empty
                                            —
                                        @endforelse
                                    </td>
                                    <td class="px-4 py-3">
                                        <x-etiqueta-estado :variant="$statusVariants[$donacion->estado] ?? 'neutral'" dot>
                                            {{ $donacion->etiquetaEstado() }}
                                        </x-etiqueta-estado>
                                    </td>
                                    <td class="px-4 py-3 text-muted">
                                        {{ $donacion->registradoPor?->nombre_completo ?? '—' }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="flex flex-wrap items-center justify-end gap-2">
                                            <x-enlace-accion :href="route('donaciones.mostrar', $donacion)" variant="view">Ver</x-enlace-accion>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="p-0">
                                        @if ($hasFilters)
                                            <x-estado-vacio
                                                title="Sin donaciones para esta búsqueda"
                                                description="No se encontraron donaciones con los filtros aplicados. Revise el término o limpie los filtros." />
                                        @else
                                            <x-estado-vacio
                                                title="Aún no hay donaciones registradas"
                                                description="Registre la primera donación recibida para iniciar su trámite institucional.">
                                                <x-slot name="action">
                                                    <a href="{{ route('donaciones.crear') }}"
                                                       class="inline-flex items-center justify-center gap-2 rounded-md bg-primary px-4 py-2 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 active:bg-primary-active">
                                                        Registrar donación
                                                    </a>
                                                </x-slot>
                                            </x-estado-vacio>
                                        @endif
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($donaciones->hasPages())
                    <x-slot name="footer">
                        {{ $donaciones->links() }}
                    </x-slot>
                @endif
            </x-panel>

        </div>
    </div>
</x-app-layout>
