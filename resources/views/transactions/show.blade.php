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

                <div class="mt-4 sm:mt-0 flex gap-2" x-data="{ showCancel: false, showDelete: false }">
                    <a href="{{ route('transactions.index') }}"
                        class="inline-flex items-center px-5 py-2.5 bg-white hover:bg-[#faf6ee] text-[#5c3e21] font-semibold text-xs uppercase tracking-widest rounded-md shadow-sm border border-[#d1c9b8] transition ease-in-out duration-150">
                        Volver
                    </a>

                    @if($transaction->status === \App\Models\Transaction::STATUS_ACTIVA && auth()->user()->hasPermission('transactions','update'))
                        <button @click="showCancel = true" type="button" class="inline-flex items-center px-5 py-2.5 bg-white hover:bg-[#faf6ee] text-[#5c3e21] font-semibold text-xs uppercase tracking-widest rounded-md shadow-sm border border-[#d1c9b8] transition ease-in-out duration-150">
                            Cancelar
                        </button>
                    @endif

                    @if(auth()->user()->hasPermission('transactions','delete'))
                        <button @click="showDelete = true" type="button" class="inline-flex items-center px-5 py-2.5 bg-white hover:bg-[#fef2f2] text-[#7f1d1d] font-semibold text-xs uppercase tracking-widest rounded-md shadow-sm border border-[#f5b5b5] transition ease-in-out duration-150">
                            Eliminar
                        </button>
                    @endif

                    <!-- Modal Cancelar -->
                    <div x-show="showCancel" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50" @click.self="showCancel=false">
                        <div class="bg-white rounded-lg shadow-lg border border-[#e2dcce] w-full max-w-md p-6">
                            <h3 class="text-lg font-bold text-[#373222] font-serif">Cancelar transacción</h3>
                            <p class="text-sm text-[#7c735a] mt-2">¿Confirma cancelar {{ $transaction->code }}? Se liberarán los ejemplares prestados.</p>
                            <div class="mt-6 flex justify-end gap-3">
                                <button @click="showCancel=false" type="button" class="px-4 py-2 bg-[#e6e0d2] hover:bg-[#ded7c5] text-[#4a432e] font-semibold text-xs uppercase tracking-wider rounded-md border border-[#d1c9b8] transition">Cerrar</button>
                                <form method="POST" action="{{ route('transactions.cancel', $transaction) }}">
                                    @csrf @method('PATCH')
                                    <button type="submit" class="px-5 py-2.5 bg-[#4a432e] hover:bg-[#373222] text-white font-semibold text-xs uppercase tracking-widest rounded-md shadow transition">Confirmar Cancelación</button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Modal Eliminar -->
                    <div x-show="showDelete" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50" @click.self="showDelete=false">
                        <div class="bg-white rounded-lg shadow-lg border border-[#e2dcce] w-full max-w-md p-6">
                            <h3 class="text-lg font-bold text-[#373222] font-serif">Eliminar transacción</h3>
                            <p class="text-sm text-[#7f1d1d] mt-2">Esta acción archivará la transacción (borrado lógico). ¿Continuar?</p>
                            <div class="mt-6 flex justify-end gap-3">
                                <button @click="showDelete=false" type="button" class="px-4 py-2 bg-[#e6e0d2] hover:bg-[#ded7c5] text-[#4a432e] font-semibold text-xs uppercase tracking-wider rounded-md border border-[#d1c9b8] transition">Cerrar</button>
                                <form method="POST" action="{{ route('transactions.destroy', $transaction) }}">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="px-5 py-2.5 bg-[#7f1d1d] hover:bg-[#991b1b] text-white font-semibold text-xs uppercase tracking-widest rounded-md shadow transition">Eliminar</button>
                                </form>
                            </div>
                        </div>
                    </div>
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

            @if (in_array($transaction->status, [\App\Models\Transaction::STATUS_ACTIVA, \App\Models\Transaction::STATUS_VENCIDA]))
                @php $prestados = $transaction->details->where('status', \App\Models\TransactionDetail::STATUS_PRESTADO); @endphp
                @if ($prestados->isNotEmpty())
                    <div x-data="{ open: false }" class="bg-white rounded-lg shadow-sm border border-[#e2dcce] overflow-hidden">
                        <div class="px-6 py-4 border-b border-[#e2dcce] bg-[#faf6ee] flex justify-between items-center">
                            <h3 class="text-lg font-bold text-[#373222] font-serif">Procesar Devolución</h3>
                            <button @click="open = !open" type="button" class="px-4 py-2 bg-[#4a432e] hover:bg-[#373222] text-white text-xs uppercase tracking-widest rounded-md shadow transition">
                                <span x-text="open ? 'Cancelar' : 'Devolver ejemplares'"></span>
                            </button>
                        </div>
                        <div x-show="open" x-cloak class="p-6">
                            <form method="POST" action="{{ route('transactions.return', $transaction) }}">
                                @csrf
                                @method('PATCH')
                                <div class="space-y-3">
                                    @foreach ($prestados as $detail)
                                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-3 border border-[#d1c9b8] rounded-md bg-[#fcfbfa]">
                                            <span class="text-sm font-semibold text-[#373222]">
                                                #{{ $detail->bookCopy?->id ?? $detail->book_copy_id }} — {{ $detail->bookCopy?->book?->titulo ?? 'Sin título' }}
                                                <span class="text-xs text-[#7c735a]">({{ $detail->bookCopy?->cota ?? '—' }} / {{ $detail->bookCopy?->barcode ?? '—' }})</span>
                                                <input type="hidden" name="items[{{ $loop->index }}][detail_id]" value="{{ $detail->id }}">
                                            </span>
                                            <select name="items[{{ $loop->index }}][status]" required
                                                class="block w-full sm:w-48 bg-white border-[#d1c9b8] rounded-md shadow-sm focus:border-[#5c3e21] focus:ring-[#5c3e21] text-[#373222] text-sm">
                                                <option value="">Seleccione estado</option>
                                                <option value="devuelto">Devuelto</option>
                                                <option value="dañado">Dañado</option>
                                                <option value="perdido">Perdido</option>
                                            </select>
                                        </div>
                                    @endforeach
                                </div>
                                <x-input-error :messages="$errors->get('items')" class="mt-3" />
                                <x-input-error :messages="$errors->get('items.*.detail_id')" class="mt-2" />
                                <x-input-error :messages="$errors->get('items.*.status')" class="mt-2" />
                                <div class="mt-6 flex justify-end">
                                    <button type="submit" class="px-5 py-2.5 bg-[#4a432e] hover:bg-[#373222] text-white font-semibold text-xs uppercase tracking-widest rounded-md shadow transition">
                                        Confirmar Devolución
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                @endif
            @endif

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
