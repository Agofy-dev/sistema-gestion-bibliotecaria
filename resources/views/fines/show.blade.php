<x-app-layout>
    <div class="py-10 bg-[#f7f5f0] min-h-screen">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="flex flex-col sm:flex-row justify-between items-center bg-white p-6 rounded-lg shadow-sm border border-[#e2dcce]">
                <div>
                    <h2 class="text-2xl font-bold text-[#373222] tracking-wide font-serif">Detalle de la Sanción</h2>
                    <p class="text-sm text-[#6b634b] mt-1">Ficha #{{ $fine->id }} — {{ $fine->tipo }} — {{ $fine->status }}</p>
                </div>
                <div class="mt-4 sm:mt-0 flex gap-2">
                    <a href="{{ route('fines.index') }}" class="inline-flex items-center px-5 py-2.5 bg-white hover:bg-[#faf6ee] text-[#5c3e21] font-semibold text-xs uppercase tracking-widest rounded-md shadow-sm border border-[#d1c9b8] transition">Volver</a>
                    <a href="{{ route('fines.edit', $fine) }}" class="inline-flex items-center px-5 py-2.5 bg-[#4a432e] hover:bg-[#373222] text-white font-semibold text-xs uppercase tracking-widest rounded-md shadow transition">Editar</a>
                </div>
            </div>
            <div class="bg-white rounded-lg shadow-sm border border-[#e2dcce] overflow-hidden">
                <div class="px-6 py-4 border-b border-[#e2dcce] bg-[#faf6ee]">
                    <h3 class="text-lg font-bold text-[#373222] font-serif">{{ $fine->motivo }}</h3>
                    <p class="text-sm text-[#7c735a]">Registrada {{ $fine->created_at?->format('d/m/Y H:i') }} por {{ $fine->creator?->name ?? 'Sistema' }}</p>
                </div>
                <dl class="divide-y divide-[#eee9de]">
                    <div class="px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-2"><dt class="text-xs uppercase font-bold text-[#5c3e21] tracking-wider">Usuario</dt><dd class="sm:col-span-2 text-sm text-[#373222]">{{ $fine->user?->name ?? '—' }} ({{ $fine->user?->cedula ?? '—' }})</dd></div>
                    <div class="px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-2"><dt class="text-xs uppercase font-bold text-[#5c3e21] tracking-wider">Tipo</dt><dd class="sm:col-span-2 text-sm text-[#373222]">{{ $fine->tipo }}</dd></div>
                    <div class="px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-2"><dt class="text-xs uppercase font-bold text-[#5c3e21] tracking-wider">Estado</dt><dd class="sm:col-span-2"><span class="inline-flex items-center px-3 py-1 text-xs font-bold rounded-full border @if($fine->status=='PAGADA') text-[#2d5227] bg-[#e7f0e3] border-[#b8d8b0] @elseif($fine->status=='CONDONADA') text-[#1e40af] bg-[#dbeafe] border-[#93c5fd] @else text-[#78350f] bg-[#fef3c7] border-[#fcd34d] @endif">{{ $fine->status }}</span></dd></div>
                    <div class="px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-2"><dt class="text-xs uppercase font-bold text-[#5c3e21] tracking-wider">Monto</dt><dd class="sm:col-span-2 text-sm text-[#373222]">@if($fine->monto) Bs. {{ number_format((float)$fine->monto,2,',','.') }} @else — @endif</dd></div>
                    <div class="px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-2"><dt class="text-xs uppercase font-bold text-[#5c3e21] tracking-wider">Ejemplar</dt><dd class="sm:col-span-2 text-sm text-[#373222]">{{ $fine->bookCopy?->barcode ?? '—' }} / {{ $fine->bookCopy?->cota ?? '—' }} @if($fine->bookCopy) <a href="{{ route('book-copies.show', $fine->bookCopy) }}" class="text-[#5c3e21] underline">Ver</a> @endif</dd></div>
                    <div class="px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-2"><dt class="text-xs uppercase font-bold text-[#5c3e21] tracking-wider">Transacción</dt><dd class="sm:col-span-2 text-sm text-[#373222]">{{ $fine->transaction?->code ?? '—' }} @if($fine->transaction) <a href="{{ route('transactions.show', $fine->transaction) }}" class="text-[#5c3e21] underline">Ver</a> @endif</dd></div>
                    <div class="px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-2"><dt class="text-xs uppercase font-bold text-[#5c3e21] tracking-wider">Suspensión hasta</dt><dd class="sm:col-span-2 text-sm text-[#7c735a]">{{ $fine->suspension_hasta?->format('d/m/Y') ?? '—' }} @if($fine->dias_suspension) ({{ $fine->dias_suspension }} días) @endif</dd></div>
                    <div class="px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-2"><dt class="text-xs uppercase font-bold text-[#5c3e21] tracking-wider">Pagada</dt><dd class="sm:col-span-2 text-sm text-[#373222]">{{ $fine->pagada ? 'Sí' : 'No' }} @if($fine->fecha_pago) — {{ $fine->fecha_pago->format('d/m/Y') }} @endif</dd></div>
                </dl>
            </div>
            @if(!in_array($fine->status, ['PAGADA','CONDONADA','CUMPLIDA']))
                <div class="bg-white p-6 rounded-lg shadow-sm border border-[#e2dcce] flex gap-3 justify-end">
                    <form action="{{ route('fines.pay', $fine) }}" method="POST" onsubmit="return confirm('¿Confirmar pago?')">@csrf<button type="submit" class="px-5 py-2.5 bg-[#2d5227] hover:bg-[#1e3a1c] text-white font-semibold text-xs uppercase tracking-widest rounded-md shadow transition">Pagar</button></form>
                    <form action="{{ route('fines.waive', $fine) }}" method="POST" onsubmit="return confirm('¿Confirmar condonación?')">@csrf<button type="submit" class="px-5 py-2.5 bg-[#5c3e21] hover:bg-[#373222] text-white font-semibold text-xs uppercase tracking-widest rounded-md shadow transition">Condonar</button></form>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
