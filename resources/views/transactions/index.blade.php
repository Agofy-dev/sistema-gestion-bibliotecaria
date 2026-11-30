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
                title="Transacciones"
                description="Historial centralizado de préstamos, reservas y donaciones.">
                <x-slot:actions>
                    @if(Auth::user()->hasPermission('transactions', 'create'))
                        <a href="{{ route('transactions.create') }}"
                            class="inline-flex items-center rounded-md bg-primary px-4 py-2.5 text-xs font-semibold uppercase tracking-widest text-parchment shadow transition ease-in-out duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">
                            <svg class="me-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                            </svg>
                            Nueva Transacción
                        </a>
                    @endif
                </x-slot:actions>
            </x-page-header>

            <!-- KPIs -->
            <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
                <x-panel :padded="false" class="p-4 text-center">
                    <p class="text-xs font-bold uppercase tracking-wider text-muted">Activas</p>
                    <p class="mt-1 text-2xl font-bold text-emerald-800">{{ $metrics['active_count'] ?? 0 }}</p>
                </x-panel>
                <x-panel :padded="false" class="p-4 text-center">
                    <p class="text-xs font-bold uppercase tracking-wider text-muted">Vencidas</p>
                    <p class="mt-1 text-2xl font-bold text-amber-800">{{ $metrics['overdue_count'] ?? 0 }}</p>
                </x-panel>
                <x-panel :padded="false" class="p-4 text-center">
                    <p class="text-xs font-bold uppercase tracking-wider text-muted">Completadas</p>
                    <p class="mt-1 text-2xl font-bold text-blue-800">{{ $metrics['completed_count'] ?? 0 }}</p>
                </x-panel>
                <x-panel :padded="false" class="p-4 text-center">
                    <p class="text-xs font-bold uppercase tracking-wider text-muted">Ejemplares pendientes</p>
                    <p class="mt-1 text-2xl font-bold text-ink">{{ $metrics['pending_copies_count'] ?? 0 }}</p>
                </x-panel>
            </div>

            <!-- Filtros -->
            <x-panel :padded="false" class="p-4">
                <form action="{{ route('transactions.index') }}" method="GET" class="flex flex-col gap-3">
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3 lg:grid-cols-6">
                        <input type="text" name="search" value="{{ $filters['search'] ?? request('search') }}" placeholder="Buscar código o usuario..."
                            aria-label="Buscar transacciones por código o usuario"
                            class="rounded-md border-line-strong bg-parchment text-sm text-ink shadow-sm placeholder:text-muted focus:border-coffee focus:ring-coffee" />
                        <select name="type" aria-label="Filtrar por tipo de transacción"
                            class="rounded-md border-line-strong bg-parchment text-sm text-ink shadow-sm focus:border-coffee focus:ring-coffee">
                            <option value="">Todos los tipos</option>
                            <option value="prestamo" @selected(($filters['type'] ?? request('type')) == 'prestamo')>Préstamo</option>
                            <option value="reserva" @selected(($filters['type'] ?? request('type')) == 'reserva')>Reserva</option>
                            <option value="donacion" @selected(($filters['type'] ?? request('type')) == 'donacion')>Donación</option>
                        </select>
                        <select name="status" aria-label="Filtrar por estado de la transacción"
                            class="rounded-md border-line-strong bg-parchment text-sm text-ink shadow-sm focus:border-coffee focus:ring-coffee">
                            <option value="">Todos los estados</option>
                            <option value="activa" @selected(($filters['status'] ?? request('status')) == 'activa')>Activa</option>
                            <option value="completada" @selected(($filters['status'] ?? request('status')) == 'completada')>Completada</option>
                            <option value="cancelada" @selected(($filters['status'] ?? request('status')) == 'cancelada')>Cancelada</option>
                            <option value="vencida" @selected(($filters['status'] ?? request('status')) == 'vencida')>Vencida</option>
                        </select>
                        <input type="date" name="date_from" value="{{ $filters['date_from'] ?? request('date_from') }}"
                            aria-label="Fecha desde"
                            class="rounded-md border-line-strong bg-parchment text-sm text-ink shadow-sm focus:border-coffee focus:ring-coffee" />
                        <input type="date" name="date_to" value="{{ $filters['date_to'] ?? request('date_to') }}"
                            aria-label="Fecha hasta"
                            class="rounded-md border-line-strong bg-parchment text-sm text-ink shadow-sm focus:border-coffee focus:ring-coffee" />
                        <div class="flex gap-2">
                            <button type="submit"
                                class="inline-flex flex-1 items-center justify-center rounded-md bg-primary px-4 py-2 text-xs font-semibold uppercase tracking-widest text-parchment shadow transition ease-in-out duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">
                                Filtrar
                            </button>
                            <a href="{{ route('transactions.index') }}"
                                class="inline-flex items-center justify-center rounded-md border border-line-strong bg-parchment px-4 py-2 text-xs font-semibold uppercase tracking-widest text-coffee shadow-sm transition ease-in-out duration-150 hover:bg-guest-parchment focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">
                                Limpiar
                            </a>
                        </div>
                    </div>
                    @error('search') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                    @error('date_to') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                </form>
            </x-panel>

            <!-- Tabla de Transacciones -->
            @if ($transactions->isEmpty())
                <x-panel :padded="false">
                    <x-empty-state
                        title="Sin transacciones registradas"
                        description="No se encontraron transacciones con los criterios seleccionados. Ajuste los filtros o registre una nueva transacción.">
                        @if(Auth::user()->hasPermission('transactions', 'create'))
                            <x-slot:action>
                                <a href="{{ route('transactions.create') }}"
                                    class="inline-flex items-center rounded-md bg-primary px-4 py-2 text-xs font-semibold uppercase tracking-widest text-parchment shadow transition hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">
                                    Nueva Transacción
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
                                    <th scope="col" class="px-6 py-4">Código</th>
                                    <th scope="col" class="px-6 py-4">Tipo</th>
                                    <th scope="col" class="px-6 py-4">Estado</th>
                                    <th scope="col" class="px-6 py-4">Usuario</th>
                                    <th scope="col" class="px-6 py-4">Mesa / Sala</th>
                                    <th scope="col" class="px-6 py-4">Fecha</th>
                                    <th scope="col" class="px-6 py-4 text-center">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                @foreach ($transactions as $transaction)
                                    <tr class="transition duration-150 hover:bg-paper">
                                        <td class="px-6 py-4 font-bold text-coffee">
                                            #{{ $transaction->id }}
                                        </td>
                                        <td class="px-6 py-4 font-semibold text-coffee">
                                            {{ $transaction->code }}
                                        </td>
                                        <td class="px-6 py-4">
                                            @if($transaction->type === 'prestamo')
                                                <x-status-badge variant="warning">Préstamo</x-status-badge>
                                            @elseif($transaction->type === 'reserva')
                                                <x-status-badge variant="info">Reserva</x-status-badge>
                                            @elseif($transaction->type === 'donacion')
                                                <x-status-badge variant="success">Donación</x-status-badge>
                                            @else
                                                <x-status-badge variant="neutral">{{ ucfirst($transaction->type) }}</x-status-badge>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4">
                                            @if ($transaction->status === 'activa')
                                                <x-status-badge variant="success">Activa</x-status-badge>
                                            @elseif ($transaction->status === 'completada')
                                                <x-status-badge variant="success">Completada</x-status-badge>
                                            @elseif ($transaction->status === 'cancelada')
                                                <x-status-badge variant="danger">Cancelada</x-status-badge>
                                            @elseif ($transaction->status === 'vencida')
                                                <x-status-badge variant="warning">Vencida</x-status-badge>
                                            @else
                                                <x-status-badge variant="neutral">{{ ucfirst($transaction->status) }}</x-status-badge>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 text-sm text-ink">
                                            {{ $transaction->user?->name ?? '—' }}
                                        </td>
                                        <td class="px-6 py-4 text-sm text-ink">
                                            {{ $transaction->reading_desk ?? '—' }}
                                        </td>
                                        <td class="px-6 py-4 text-sm text-muted">
                                            {{ $transaction->transaction_date?->format('d/m/Y') ?? '—' }}
                                        </td>
                                        <td class="px-6 py-4 text-center">
                                            <x-action-link :href="route('transactions.show', $transaction)" variant="view">Ver</x-action-link>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </x-panel>
            @endif

            <!-- Paginación -->
            @if ($transactions->hasPages())
                <x-panel :padded="false" class="px-6 py-4">
                    {{ $transactions->links() }}
                </x-panel>
            @endif

        </div>
    </div>
</x-app-layout>
