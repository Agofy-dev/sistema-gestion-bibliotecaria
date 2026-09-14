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
