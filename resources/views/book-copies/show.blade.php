<x-app-layout>
    <div class="py-10 bg-[#f7f5f0] min-h-screen">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="flex flex-col sm:flex-row justify-between items-center bg-white p-6 rounded-lg shadow-sm border border-[#e2dcce]">
                <div>
                    <h2 class="text-2xl font-bold text-[#373222] tracking-wide font-serif">Detalle del Ejemplar</h2>
                    <p class="text-sm text-[#6b634b] mt-1">Información registrada del ejemplar físico.</p>
                </div>
                <div class="mt-4 sm:mt-0 flex gap-2">
                    <a href="{{ route('book-copies.index') }}" class="inline-flex items-center px-5 py-2.5 bg-white hover:bg-[#faf6ee] text-[#5c3e21] font-semibold text-xs uppercase tracking-widest rounded-md shadow-sm border border-[#d1c9b8] transition">Volver</a>
                    <a href="{{ route('book-copies.edit', $copy) }}" class="inline-flex items-center px-5 py-2.5 bg-[#4a432e] hover:bg-[#373222] text-white font-semibold text-xs uppercase tracking-widest rounded-md shadow transition">Editar</a>
                </div>
            </div>
            <div class="bg-white rounded-lg shadow-sm border border-[#e2dcce] overflow-hidden">
                <div class="px-6 py-4 border-b border-[#e2dcce] bg-[#faf6ee]">
                    <h3 class="text-lg font-bold text-[#373222] font-serif">{{ $copy->barcode }}</h3>
                    <p class="text-sm text-[#7c735a]">Ejemplar #{{ $copy->id }} — {{ $copy->book?->titulo ?? '—' }}</p>
                </div>
                <dl class="divide-y divide-[#eee9de]">
                    <div class="px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-2"><dt class="text-xs uppercase font-bold text-[#5c3e21] tracking-wider">Libro</dt><dd class="sm:col-span-2 text-sm font-semibold text-[#2c281d]">{{ $copy->book?->titulo ?? '—' }}</dd></div>
                    <div class="px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-2"><dt class="text-xs uppercase font-bold text-[#5c3e21] tracking-wider">Estante</dt><dd class="sm:col-span-2 text-sm text-[#373222]">{{ $copy->bookCase?->name ?? '—' }}</dd></div>
                    <div class="px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-2"><dt class="text-xs uppercase font-bold text-[#5c3e21] tracking-wider">Cota</dt><dd class="sm:col-span-2 text-sm text-[#5c3e21]">{{ $copy->cota }}</dd></div>
                    <div class="px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-2"><dt class="text-xs uppercase font-bold text-[#5c3e21] tracking-wider">Código de barras</dt><dd class="sm:col-span-2 text-sm text-[#5c3e21]">{{ $copy->barcode }}</dd></div>
                    <div class="px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-2"><dt class="text-xs uppercase font-bold text-[#5c3e21] tracking-wider">Nivel</dt><dd class="sm:col-span-2 text-sm text-[#373222]">{{ $copy->shelf_level }}</dd></div>
                    <div class="px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-2"><dt class="text-xs uppercase font-bold text-[#5c3e21] tracking-wider">Condición</dt><dd class="sm:col-span-2 text-sm text-[#373222]">{{ ucfirst($copy->condition) }}</dd></div>
                    <div class="px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-2"><dt class="text-xs uppercase font-bold text-[#5c3e21] tracking-wider">Estado</dt><dd class="sm:col-span-2">@if($copy->status) <span class="inline-flex items-center px-3 py-1 text-xs font-bold text-[#2d5227] bg-[#e7f0e3] border border-[#b8d8b0] rounded-full shadow-sm">Disponible</span> @else <span class="inline-flex items-center px-3 py-1 text-xs font-bold text-[#7f1d1d] bg-[#fde8e8] border border-[#f5b5b5] rounded-full shadow-sm">No disponible</span> @endif</dd></div>
                </dl>
            </div>
        </div>
    </div>
</x-app-layout>
