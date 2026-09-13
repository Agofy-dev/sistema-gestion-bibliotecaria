<x-app-layout>
    <div class="py-10 bg-[#f7f5f0] min-h-screen">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <!-- Encabezado de la página -->
            <div class="flex flex-col sm:flex-row justify-between items-center bg-white p-6 rounded-lg shadow-sm border border-[#e2dcce]">
                <div>
                    <h2 class="text-2xl font-bold text-[#373222] tracking-wide font-serif">
                        Detalle de la Categoría
                    </h2>
                    <p class="text-sm text-[#6b634b] mt-1">
                        Información registrada de la categoría bibliográfica.
                    </p>
                </div>

                <div class="mt-4 sm:mt-0 flex gap-2">
                    <a href="{{ route('book-categories.index') }}"
                        class="inline-flex items-center px-5 py-2.5 bg-white hover:bg-[#faf6ee] text-[#5c3e21] font-semibold text-xs uppercase tracking-widest rounded-md shadow-sm border border-[#d1c9b8] transition ease-in-out duration-150">
                        Volver
                    </a>
                    <a href="{{ route('book-categories.edit', $category) }}"
                        class="inline-flex items-center px-5 py-2.5 bg-[#4a432e] hover:bg-[#373222] text-white font-semibold text-xs uppercase tracking-widest rounded-md shadow transition ease-in-out duration-150">
                        Editar
                    </a>
                </div>
            </div>

            <!-- Ficha de la Categoría -->
            <div class="bg-white rounded-lg shadow-sm border border-[#e2dcce] overflow-hidden">
                <div class="px-6 py-4 border-b border-[#e2dcce] bg-[#faf6ee]">
                    <h3 class="text-lg font-bold text-[#373222] font-serif">
                        {{ $category->name }}
                    </h3>
                    <p class="text-sm text-[#7c735a]">
                        Categoría #{{ $category->id }}
                    </p>
                </div>
                <dl class="divide-y divide-[#eee9de]">
                    <div class="px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-2">
                        <dt class="text-xs uppercase font-bold text-[#5c3e21] tracking-wider">Nombre</dt>
                        <dd class="sm:col-span-2 text-sm font-semibold text-[#2c281d]">{{ $category->name }}</dd>
                    </div>
                    <div class="px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-2">
                        <dt class="text-xs uppercase font-bold text-[#5c3e21] tracking-wider">Código</dt>
                        <dd class="sm:col-span-2 text-sm text-[#5c3e21]">{{ $category->code }}</dd>
                    </div>
                    <div class="px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-2">
                        <dt class="text-xs uppercase font-bold text-[#5c3e21] tracking-wider">Estado</dt>
                        <dd class="sm:col-span-2">
                            @if ($category->status)
                                <span class="inline-flex items-center px-3 py-1 text-xs font-bold text-[#2d5227] bg-[#e7f0e3] border border-[#b8d8b0] rounded-full shadow-sm">
                                    Activo
                                </span>
                            @else
                                <span class="inline-flex items-center px-3 py-1 text-xs font-bold text-[#7f1d1d] bg-[#fde8e8] border border-[#f5b5b5] rounded-full shadow-sm">
                                    Inactivo
                                </span>
                            @endif
                        </dd>
                    </div>
                    <div class="px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-2">
                        <dt class="text-xs uppercase font-bold text-[#5c3e21] tracking-wider">Registrada</dt>
                        <dd class="sm:col-span-2 text-sm text-[#7c735a]">{{ $category->created_at?->format('d/m/Y H:i') ?? '—' }}</dd>
                    </div>
                    <div class="px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-2">
                        <dt class="text-xs uppercase font-bold text-[#5c3e21] tracking-wider">Actualizada</dt>
                        <dd class="sm:col-span-2 text-sm text-[#7c735a]">{{ $category->updated_at?->format('d/m/Y H:i') ?? '—' }}</dd>
                    </div>
                </dl>
            </div>

        </div>
    </div>
</x-app-layout>
