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
                eyebrow="Circulación"
                title="Sanciones"
                description="Gestión de multas y suspensiones de la biblioteca.">
                <x-slot:actions>
                    @if(Auth::user()->hasPermission('manage_incidents_sanctions'))
                        <a href="{{ route('fines.create') }}"
                            class="inline-flex items-center rounded-md bg-primary px-4 py-2.5 text-xs font-semibold uppercase tracking-widest text-parchment shadow transition ease-in-out duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">
                            <svg class="me-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                            </svg>
                            Nueva Sanción
                        </a>
                    @endif
                </x-slot:actions>
            </x-page-header>

            <!-- Filtros -->
            <x-panel :padded="false" class="p-4">
                <form action="{{ route('fines.index') }}" method="GET" class="flex flex-col gap-3">
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-4">
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="Buscar por usuario, ejemplar o motivo..."
                            aria-label="Buscar sanciones por usuario, ejemplar o motivo"
                            class="rounded-md border-line-strong bg-parchment text-sm text-ink shadow-sm placeholder:text-muted focus:border-coffee focus:ring-coffee" />
                        <select name="tipo" aria-label="Filtrar por tipo de sanción"
                            class="rounded-md border-line-strong bg-parchment text-sm text-ink shadow-sm focus:border-coffee focus:ring-coffee">
                            <option value="">Todos los tipos</option>
                            <option value="MONETARIA" @selected(request('tipo') == 'MONETARIA')>Monetaria</option>
                            <option value="SUSPENSION_TEMPORAL" @selected(request('tipo') == 'SUSPENSION_TEMPORAL')>Suspensión temporal</option>
                            <option value="SUSPENSION_PERMANENTE" @selected(request('tipo') == 'SUSPENSION_PERMANENTE')>Suspensión permanente</option>
                        </select>
                        <select name="status" aria-label="Filtrar por estado de la sanción"
                            class="rounded-md border-line-strong bg-parchment text-sm text-ink shadow-sm focus:border-coffee focus:ring-coffee">
                            <option value="">Todos los estados</option>
                            <option value="PENDIENTE" @selected(request('status') == 'PENDIENTE')>Pendiente</option>
                            <option value="ACTIVA" @selected(request('status') == 'ACTIVA')>Activa</option>
                            <option value="PAGADA" @selected(request('status') == 'PAGADA')>Pagada</option>
                            <option value="CONDONADA" @selected(request('status') == 'CONDONADA')>Condonada</option>
                            <option value="CUMPLIDA" @selected(request('status') == 'CUMPLIDA')>Cumplida</option>
                        </select>
                        <div class="flex gap-2">
                            <button type="submit"
                                class="inline-flex flex-1 items-center justify-center rounded-md bg-primary px-4 py-2 text-xs font-semibold uppercase tracking-widest text-parchment shadow transition ease-in-out duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">
                                Filtrar
                            </button>
                            <a href="{{ route('fines.index') }}"
                                class="inline-flex items-center justify-center rounded-md border border-line-strong bg-parchment px-4 py-2 text-xs font-semibold uppercase tracking-widest text-coffee shadow-sm transition ease-in-out duration-150 hover:bg-surface-muted focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">
                                Limpiar
                            </a>
                        </div>
                    </div>
                </form>
            </x-panel>

            <!-- Tabla -->
            @if ($fines->isEmpty())
                <x-panel :padded="false">
                    <x-empty-state
                        title="Sin sanciones registradas"
                        :description="(request()->filled('search') || request()->filled('tipo') || request()->filled('status')) ? 'No se encontraron sanciones con los criterios seleccionados.' : 'Aún no se han registrado sanciones en la biblioteca.'">
                        @if(request()->filled('search') || request()->filled('tipo') || request()->filled('status'))
                            <x-slot:action>
                                <a href="{{ route('fines.index') }}"
                                    class="inline-flex items-center rounded-md border border-line-strong bg-parchment px-4 py-2 text-xs font-semibold uppercase tracking-widest text-coffee shadow-sm transition hover:bg-surface-muted focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">
                                    Limpiar filtros
                                </a>
                            </x-slot:action>
                        @endif
                    </x-empty-state>
                </x-panel>
            @else
                <x-panel :padded="false">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm text-ink">
                            <caption class="sr-only">Listado de sanciones registradas en la biblioteca</caption>
                            <thead class="border-b border-line-strong bg-surface-muted text-xs font-bold uppercase text-primary">
                                <tr>
                                    <th scope="col" class="px-6 py-4">ID</th>
                                    <th scope="col" class="px-6 py-4">Usuario</th>
                                    <th scope="col" class="px-6 py-4">Ejemplar</th>
                                    <th scope="col" class="px-6 py-4">Tipo</th>
                                    <th scope="col" class="px-6 py-4">Monto / Días</th>
                                    <th scope="col" class="px-6 py-4">Estado</th>
                                    <th scope="col" class="px-6 py-4">Fecha</th>
                                    <th scope="col" class="px-6 py-4 text-center">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                @foreach ($fines as $fine)
                                    <tr class="transition duration-150 hover:bg-paper">
                                        <td class="px-6 py-4 font-bold text-coffee">#{{ $fine->id }}</td>
                                        <td class="px-6 py-4 font-semibold text-primary-active">{{ $fine->user?->name ?? '—' }}</td>
                                        <td class="px-6 py-4 text-sm text-coffee">{{ $fine->bookCopy?->cota ?? $fine->bookCopy?->barcode ?? '—' }}</td>
                                        <td class="px-6 py-4">
                                            @if($fine->tipo === 'MONETARIA')
                                                <x-status-badge variant="info">Monetaria</x-status-badge>
                                            @elseif($fine->tipo === 'SUSPENSION_TEMPORAL')
                                                <x-status-badge variant="warning">Temporal</x-status-badge>
                                            @else
                                                <x-status-badge variant="danger">Permanente</x-status-badge>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 text-sm text-ink">
                                            @if($fine->tipo === 'MONETARIA')
                                                Bs. {{ number_format((float) $fine->monto, 2, ',', '.') }}
                                            @else
                                                {{ $fine->dias_suspension ? $fine->dias_suspension.' días' : '—' }} @if($fine->suspension_hasta) → {{ $fine->suspension_hasta->format('d/m/Y') }} @endif
                                            @endif
                                        </td>
                                        <td class="px-6 py-4">
                                            @if($fine->status === 'PENDIENTE')
                                                <x-status-badge variant="warning">Pendiente</x-status-badge>
                                            @elseif($fine->status === 'ACTIVA')
                                                <x-status-badge variant="warning">Activa</x-status-badge>
                                            @elseif($fine->status === 'PAGADA')
                                                <x-status-badge variant="success">Pagada</x-status-badge>
                                            @elseif($fine->status === 'CONDONADA')
                                                <x-status-badge variant="info">Condonada</x-status-badge>
                                            @elseif($fine->status === 'CUMPLIDA')
                                                <x-status-badge variant="success">Cumplida</x-status-badge>
                                            @else
                                                <x-status-badge variant="neutral">{{ ucfirst(strtolower($fine->status)) }}</x-status-badge>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 text-sm text-muted">{{ $fine->created_at?->format('d/m/Y') ?? '—' }}</td>
                                        <td class="px-6 py-4 text-center">
                                            <div class="flex flex-wrap items-center justify-center gap-2">
                                                @if(Auth::user()->hasPermission('manage_incidents_sanctions'))
                                                    <x-action-link :href="route('fines.show', $fine)" variant="view">Ver</x-action-link>
                                                @endif
                                                @if(!in_array($fine->status, ['PAGADA','CONDONADA','CUMPLIDA']) && Auth::user()->hasPermission('manage_incidents_sanctions'))
                                                    <form action="{{ route('fines.pay', $fine) }}" method="POST" onsubmit="return confirm('¿Confirmar pago de la sanción?');" class="inline-flex">
                                                        @csrf
                                                        <button type="submit" class="inline-flex items-center justify-center rounded-md border border-emerald-300 bg-emerald-50 px-2.5 py-1 text-xs font-semibold uppercase tracking-wider text-emerald-800 shadow-sm transition hover:bg-emerald-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-800 focus-visible:ring-offset-2">
                                                            Pagar
                                                        </button>
                                                    </form>
                                                @endif
                                                @if(!in_array($fine->status, ['PAGADA','CONDONADA','CUMPLIDA']) && Auth::user()->hasPermission('manage_incidents_sanctions'))
                                                    <form action="{{ route('fines.waive', $fine) }}" method="POST" onsubmit="return confirm('¿Confirmar condonación?');" class="inline-flex">
                                                        @csrf
                                                        <button type="submit" class="inline-flex items-center justify-center rounded-md border border-line-strong bg-paper px-2.5 py-1 text-xs font-semibold uppercase tracking-wider text-primary shadow-sm transition hover:bg-surface-muted focus:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2">
                                                            Condonar
                                                        </button>
                                                    </form>
                                                @endif
                                                @if(Auth::user()->hasPermission('manage_incidents_sanctions'))
                                                    <form action="{{ route('fines.destroy', $fine) }}" method="POST" onsubmit="return confirm('¿Eliminar sanción?');" class="inline-flex">
                                                        @csrf @method('DELETE')
                                                        <button type="submit" class="inline-flex items-center justify-center rounded-md border border-red-300 bg-red-50 px-2.5 py-1 text-xs font-semibold uppercase tracking-wider text-red-800 shadow-sm transition hover:bg-red-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-red-800 focus-visible:ring-offset-2">
                                                            Eliminar
                                                        </button>
                                                    </form>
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

            @if ($fines->hasPages())
                <x-panel :padded="false" class="px-6 py-4">
                    {{ $fines->links() }}
                </x-panel>
            @endif

        </div>
    </div>
</x-app-layout>
