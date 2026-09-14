<x-app-layout>
    <div class="py-10 bg-[#f7f5f0] min-h-screen">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if (session('success'))
                <div class="bg-emerald-50 border-l-4 border-emerald-700 p-4 rounded-r-lg shadow-sm border border-emerald-200/60 flex items-center justify-between">
                    <div class="flex items-center space-x-3">
                        <svg class="w-5 h-5 text-emerald-700 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                        </svg>
                        <span class="text-sm font-semibold text-emerald-900 font-sans">
                            {{ session('success') }}
                        </span>
                    </div>
                </div>
            @endif

            @if (session('error'))
                <div class="bg-red-50 border-l-4 border-red-700 p-4 rounded-r-lg shadow-sm border border-red-200/60 flex items-center justify-between">
                    <div class="flex items-center space-x-3">
                        <svg class="w-5 h-5 text-red-700 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                        </svg>
                        <span class="text-sm font-semibold text-red-900 font-sans">
                            {{ session('error') }}
                        </span>
                    </div>
                </div>
            @endif

            <!-- Encabezado de la página -->
            <div class="flex flex-col sm:flex-row justify-between items-center bg-white p-6 rounded-lg shadow-sm border border-[#e2dcce]">
                <div>
                    <h2 class="text-2xl font-bold text-[#373222] tracking-wide">
                        Transacciones
                    </h2>
                    <p class="text-sm text-[#6b634b] mt-1">
                        Historial centralizado de préstamos, reservas y donaciones.
                    </p>
                </div>
                @if(Auth::user()->hasPermission('transactions', 'create'))
                    <div class="mt-4 sm:mt-0">
                        <a href="{{ route('transactions.create') }}"
                            class="inline-flex items-center px-5 py-2.5 bg-[#4a432e] hover:bg-[#373222] text-white font-semibold text-xs uppercase tracking-widest rounded-md shadow transition ease-in-out duration-150">
                            <svg class="w-4 h-4 me-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                            </svg>
                            Nueva Transacción
                        </a>
                    </div>
                @endif
            </div>

            <!-- KPIs -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white p-4 rounded-lg shadow-sm border border-[#e2dcce] text-center">
                    <p class="text-xs uppercase font-bold tracking-wider text-[#7c735a]">Activas</p>
                    <p class="text-2xl font-bold text-[#2d5227] mt-1">{{ $metrics['active_count'] ?? 0 }}</p>
                </div>
                <div class="bg-white p-4 rounded-lg shadow-sm border border-[#e2dcce] text-center">
                    <p class="text-xs uppercase font-bold tracking-wider text-[#7c735a]">Vencidas</p>
                    <p class="text-2xl font-bold text-[#78350f] mt-1">{{ $metrics['overdue_count'] ?? 0 }}</p>
                </div>
                <div class="bg-white p-4 rounded-lg shadow-sm border border-[#e2dcce] text-center">
                    <p class="text-xs uppercase font-bold tracking-wider text-[#7c735a]">Completadas</p>
                    <p class="text-2xl font-bold text-[#1e40af] mt-1">{{ $metrics['completed_count'] ?? 0 }}</p>
                </div>
                <div class="bg-white p-4 rounded-lg shadow-sm border border-[#e2dcce] text-center">
                    <p class="text-xs uppercase font-bold tracking-wider text-[#7c735a]">Ejemplares pendientes</p>
                    <p class="text-2xl font-bold text-[#373222] mt-1">{{ $metrics['pending_copies_count'] ?? 0 }}</p>
                </div>
            </div>

            <!-- Filtros -->
            <div class="bg-white p-4 rounded-lg shadow-sm border border-[#e2dcce]">
                <form action="{{ route('transactions.index') }}" method="GET" class="flex flex-col gap-3">
                    <div class="grid grid-cols-1 sm:grid-cols-3 lg:grid-cols-6 gap-3">
                        <input type="text" name="search" value="{{ $filters['search'] ?? request('search') }}" placeholder="Buscar código o usuario..."
                            class="rounded-md border-[#d1c9b8] shadow-sm focus:border-[#5c3e21] focus:ring-[#5c3e21] text-sm text-[#373222] placeholder-[#7c735a]" />
                        <select name="type"
                            class="rounded-md border-[#d1c9b8] shadow-sm focus:border-[#5c3e21] focus:ring-[#5c3e21] text-sm text-[#373222] bg-[#fcfbfa]">
                            <option value="">Todos los tipos</option>
                            <option value="prestamo" @selected(($filters['type'] ?? request('type')) == 'prestamo')>Préstamo</option>
                            <option value="reserva" @selected(($filters['type'] ?? request('type')) == 'reserva')>Reserva</option>
                            <option value="donacion" @selected(($filters['type'] ?? request('type')) == 'donacion')>Donación</option>
                        </select>
                        <select name="status"
                            class="rounded-md border-[#d1c9b8] shadow-sm focus:border-[#5c3e21] focus:ring-[#5c3e21] text-sm text-[#373222] bg-[#fcfbfa]">
                            <option value="">Todos los estados</option>
                            <option value="activa" @selected(($filters['status'] ?? request('status')) == 'activa')>Activa</option>
                            <option value="completada" @selected(($filters['status'] ?? request('status')) == 'completada')>Completada</option>
                            <option value="cancelada" @selected(($filters['status'] ?? request('status')) == 'cancelada')>Cancelada</option>
                            <option value="vencida" @selected(($filters['status'] ?? request('status')) == 'vencida')>Vencida</option>
                        </select>
                        <input type="date" name="date_from" value="{{ $filters['date_from'] ?? request('date_from') }}"
                            class="rounded-md border-[#d1c9b8] shadow-sm focus:border-[#5c3e21] focus:ring-[#5c3e21] text-sm text-[#373222]" />
                        <input type="date" name="date_to" value="{{ $filters['date_to'] ?? request('date_to') }}"
                            class="rounded-md border-[#d1c9b8] shadow-sm focus:border-[#5c3e21] focus:ring-[#5c3e21] text-sm text-[#373222]" />
                        <div class="flex gap-2">
                            <button type="submit"
                                class="flex-1 inline-flex items-center justify-center px-4 py-2 bg-[#4a432e] hover:bg-[#373222] text-white font-semibold text-xs uppercase tracking-widest rounded-md shadow transition ease-in-out duration-150">
                                Filtrar
                            </button>
                            <a href="{{ route('transactions.index') }}"
                                class="inline-flex items-center justify-center px-4 py-2 bg-white hover:bg-[#faf6ee] text-[#5c3e21] font-semibold text-xs uppercase tracking-widest rounded-md shadow-sm border border-[#d1c9b8] transition ease-in-out duration-150">
                                Limpiar
                            </a>
                        </div>
                    </div>
                    @error('search') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                    @error('date_to') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                </form>
            </div>

            <!-- Tabla de Transacciones -->
            <div class="bg-white rounded-lg shadow-sm border border-[#e2dcce] overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left text-[#373222]">
                        <thead class="text-xs uppercase bg-[#e3ded1] text-[#4a432e] font-bold border-b border-[#d1c9b8]">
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
                        <tbody class="divide-y divide-[#eee9de]">
                            @forelse ($transactions as $transaction)
                                <tr class="hover:bg-[#faf8f5] transition duration-150">
                                    <td class="px-6 py-4 font-bold text-[#5c3e21]">
                                        #{{ $transaction->id }}
                                    </td>
                                    <td class="px-6 py-4 font-semibold text-[#5c3e21]">
                                        {{ $transaction->code }}
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="inline-flex items-center px-3 py-1 text-xs font-bold rounded-full shadow-sm border
                                            @if($transaction->type === 'prestamo') text-[#78350f] bg-[#fef3c7] border-[#f59e0b]
                                            @elseif($transaction->type === 'reserva') text-[#1e40af] bg-[#dbeafe] border-[#93c5fd]
                                            @elseif($transaction->type === 'donacion') text-[#065f46] bg-[#d1fae5] border-[#6ee7b7]
                                            @else text-[#373222] bg-[#e2dcce] border-[#d1c9b8] @endif">
                                            {{ ucfirst($transaction->type) }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4">
                                        @if ($transaction->status === 'activa')
                                            <span class="inline-flex items-center px-3 py-1 text-xs font-bold text-[#2d5227] bg-[#e7f0e3] border border-[#b8d8b0] rounded-full shadow-sm">
                                                Activa
                                            </span>
                                        @elseif ($transaction->status === 'completada')
                                            <span class="inline-flex items-center px-3 py-1 text-xs font-bold text-[#1e40af] bg-[#dbeafe] border border-[#93c5fd] rounded-full shadow-sm">
                                                Completada
                                            </span>
                                        @elseif ($transaction->status === 'cancelada')
                                            <span class="inline-flex items-center px-3 py-1 text-xs font-bold text-[#7f1d1d] bg-[#fde8e8] border border-[#f5b5b5] rounded-full shadow-sm">
                                                Cancelada
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-3 py-1 text-xs font-bold text-[#78350f] bg-[#fef3c7] border border-[#fcd34d] rounded-full shadow-sm">
                                                {{ ucfirst($transaction->status) }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-sm text-[#373222]">
                                        {{ $transaction->user?->name ?? '—' }}
                                    </td>
                                    <td class="px-6 py-4 text-sm text-[#373222]">
                                        {{ $transaction->reading_desk ?? '—' }}
                                    </td>
                                    <td class="px-6 py-4 text-sm text-[#7c735a]">
                                        {{ $transaction->transaction_date?->format('d/m/Y') ?? '—' }}
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        <a href="{{ route('transactions.show', $transaction) }}"
                                            class="text-[#5c3e21] hover:text-[#373222] font-semibold text-xs uppercase tracking-wider underline hover:no-underline transition">
                                            Ver
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-6 py-8 text-center text-[#7c735a]">
                                        No se encontraron transacciones registradas en la base de datos.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Paginación -->
            <div class="bg-white px-6 py-4 rounded-lg shadow-sm border border-[#e2dcce]">
                {{ $transactions->links() }}
            </div>

        </div>
    </div>
</x-app-layout>
