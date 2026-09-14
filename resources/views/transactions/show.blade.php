<x-app-layout>
    <div class="py-10 bg-[#f7f5f0] min-h-screen">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <!-- Encabezado de la página -->
            <div class="flex flex-col sm:flex-row justify-between items-center bg-white p-6 rounded-lg shadow-sm border border-[#e2dcce]">
                <div>
                    <h2 class="text-2xl font-bold text-[#373222] tracking-wide font-serif">
                        Detalle de la Transacción
                    </h2>
                    <p class="text-sm text-[#6b634b] mt-1">
                        Información registrada de la transacción en la biblioteca.
                    </p>
                </div>

                <div class="mt-4 sm:mt-0 flex gap-2">
                    <a href="{{ route('transactions.index') }}"
                        class="inline-flex items-center px-5 py-2.5 bg-white hover:bg-[#faf6ee] text-[#5c3e21] font-semibold text-xs uppercase tracking-widest rounded-md shadow-sm border border-[#d1c9b8] transition ease-in-out duration-150">
                        Volver
                    </a>
                </div>
            </div>

            <!-- Ficha de la Transacción -->
            <div class="bg-white rounded-lg shadow-sm border border-[#e2dcce] overflow-hidden">
                <div class="px-6 py-4 border-b border-[#e2dcce] bg-[#faf6ee]">
                    <h3 class="text-lg font-bold text-[#373222] font-serif">
                        {{ $transaction->code }}
                    </h3>
                    <p class="text-sm text-[#7c735a]">
                        Transacción #{{ $transaction->id }} · {{ ucfirst($transaction->type) }} · {{ ucfirst($transaction->status) }}
                    </p>
                </div>
                <dl class="divide-y divide-[#eee9de]">
                    <div class="px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-2">
                        <dt class="text-xs uppercase font-bold text-[#5c3e21] tracking-wider">Código</dt>
                        <dd class="sm:col-span-2 text-sm font-semibold text-[#5c3e21]">{{ $transaction->code }}</dd>
                    </div>
                    <div class="px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-2">
                        <dt class="text-xs uppercase font-bold text-[#5c3e21] tracking-wider">Tipo</dt>
                        <dd class="sm:col-span-2 text-sm text-[#373222]">{{ ucfirst($transaction->type) }}</dd>
                    </div>
                    <div class="px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-2">
                        <dt class="text-xs uppercase font-bold text-[#5c3e21] tracking-wider">Estado</dt>
                        <dd class="sm:col-span-2">
                            @if ($transaction->status === 'activa')
                                <span class="inline-flex items-center px-3 py-1 text-xs font-bold text-[#2d5227] bg-[#e7f0e3] border border-[#b8d8b0] rounded-full shadow-sm">Activa</span>
                            @elseif ($transaction->status === 'completada')
                                <span class="inline-flex items-center px-3 py-1 text-xs font-bold text-[#1e40af] bg-[#dbeafe] border border-[#93c5fd] rounded-full shadow-sm">Completada</span>
                            @elseif ($transaction->status === 'cancelada')
                                <span class="inline-flex items-center px-3 py-1 text-xs font-bold text-[#7f1d1d] bg-[#fde8e8] border border-[#f5b5b5] rounded-full shadow-sm">Cancelada</span>
                            @else
                                <span class="inline-flex items-center px-3 py-1 text-xs font-bold text-[#78350f] bg-[#fef3c7] border border-[#fcd34d] rounded-full shadow-sm">{{ ucfirst($transaction->status) }}</span>
                            @endif
                        </dd>
                    </div>
                    <div class="px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-2">
                        <dt class="text-xs uppercase font-bold text-[#5c3e21] tracking-wider">Usuario</dt>
                        <dd class="sm:col-span-2 text-sm text-[#373222]">{{ $transaction->user?->name ?? '—' }}</dd>
                    </div>
                    <div class="px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-2">
                        <dt class="text-xs uppercase font-bold text-[#5c3e21] tracking-wider">Donante</dt>
                        <dd class="sm:col-span-2 text-sm text-[#373222]">{{ $transaction->donor?->name ?? '—' }}</dd>
                    </div>
                    <div class="px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-2">
                        <dt class="text-xs uppercase font-bold text-[#5c3e21] tracking-wider">Mesa / Sala</dt>
                        <dd class="sm:col-span-2 text-sm text-[#373222]">{{ $transaction->reading_desk ?? '—' }}</dd>
                    </div>
                    <div class="px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-2">
                        <dt class="text-xs uppercase font-bold text-[#5c3e21] tracking-wider">Fecha de transacción</dt>
                        <dd class="sm:col-span-2 text-sm text-[#7c735a]">{{ $transaction->transaction_date?->format('d/m/Y H:i') ?? '—' }}</dd>
                    </div>
                    <div class="px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-2">
                        <dt class="text-xs uppercase font-bold text-[#5c3e21] tracking-wider">Fecha de vencimiento</dt>
                        <dd class="sm:col-span-2 text-sm text-[#7c735a]">{{ $transaction->due_date?->format('d/m/Y H:i') ?? '—' }}</dd>
                    </div>
                    <div class="px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-2">
                        <dt class="text-xs uppercase font-bold text-[#5c3e21] tracking-wider">Fecha de devolución</dt>
                        <dd class="sm:col-span-2 text-sm text-[#7c735a]">{{ $transaction->return_date?->format('d/m/Y H:i') ?? '—' }}</dd>
                    </div>
                    <div class="px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-2">
                        <dt class="text-xs uppercase font-bold text-[#5c3e21] tracking-wider">Registrada</dt>
                        <dd class="sm:col-span-2 text-sm text-[#7c735a]">{{ $transaction->created_at?->format('d/m/Y H:i') ?? '—' }}</dd>
                    </div>
                    <div class="px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-2">
                        <dt class="text-xs uppercase font-bold text-[#5c3e21] tracking-wider">Actualizada</dt>
                        <dd class="sm:col-span-2 text-sm text-[#7c735a]">{{ $transaction->updated_at?->format('d/m/Y H:i') ?? '—' }}</dd>
                    </div>
                </dl>
            </div>

            <!-- Detalles de la transacción -->
            <div class="bg-white rounded-lg shadow-sm border border-[#e2dcce] overflow-hidden">
                <div class="px-6 py-4 border-b border-[#e2dcce] bg-[#faf6ee]">
                    <h3 class="text-lg font-bold text-[#373222] font-serif">
                        Ejemplares asociados ({{ $transaction->details->count() }})
                    </h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left text-[#373222]">
                        <thead class="text-xs uppercase bg-[#e3ded1] text-[#4a432e] font-bold border-b border-[#d1c9b8]">
                            <tr>
                                <th scope="col" class="px-6 py-4">Ejemplar</th>
                                <th scope="col" class="px-6 py-4">Libro</th>
                                <th scope="col" class="px-6 py-4">Cota / Código de barras</th>
                                <th scope="col" class="px-6 py-4">Estante</th>
                                <th scope="col" class="px-6 py-4">Estado</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#eee9de]">
                            @forelse ($transaction->details as $detail)
                                <tr class="hover:bg-[#faf8f5] transition duration-150">
                                    <td class="px-6 py-4 font-bold text-[#5c3e21]">
                                        #{{ $detail->bookCopy?->id ?? $detail->book_copy_id }}
                                    </td>
                                    <td class="px-6 py-4 font-semibold text-[#2c281d]">
                                        {{ $detail->bookCopy?->book?->titulo ?? '—' }}
                                    </td>
                                    <td class="px-6 py-4 text-sm text-[#373222]">
                                        {{ $detail->bookCopy?->cota ?? '—' }} / {{ $detail->bookCopy?->barcode ?? '—' }}
                                    </td>
                                    <td class="px-6 py-4 text-sm text-[#373222]">
                                        {{ $detail->bookCopy?->bookCase?->name ?? '—' }}
                                    </td>
                                    <td class="px-6 py-4 text-sm">
                                        <span class="inline-flex items-center px-3 py-1 text-xs font-bold rounded-full shadow-sm border
                                            @if($detail->status === 'prestado') text-[#78350f] bg-[#fef3c7] border-[#fcd34d]
                                            @elseif($detail->status === 'devuelto') text-[#2d5227] bg-[#e7f0e3] border-[#b8d8b0]
                                            @elseif($detail->status === 'dañado') text-[#9a3412] bg-[#ffedd5] border-[#fdba74]
                                            @elseif($detail->status === 'perdido') text-[#7f1d1d] bg-[#fde8e8] border-[#f5b5b5]
                                            @else text-[#373222] bg-[#e2dcce] border-[#d1c9b8] @endif">
                                            {{ ucfirst($detail->status) }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-8 text-center text-[#7c735a]">
                                        Esta transacción aún no tiene ejemplares asociados.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
