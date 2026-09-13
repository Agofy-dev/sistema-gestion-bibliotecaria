<x-app-layout>
    <div class="py-10 bg-[#f7f5f0] min-h-screen">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <!-- Encabezado de la página -->
            <div class="flex flex-col sm:flex-row justify-between items-center bg-white p-6 rounded-lg shadow-sm border border-[#e2dcce]">
                <div>
                    <h2 class="text-2xl font-bold text-[#373222] tracking-wide font-serif">
                        Detalle de la Colección
                    </h2>
                    <p class="text-sm text-[#6b634b] mt-1">
                        Información registrada de la colección bibliográfica.
                    </p>
                </div>

                <div class="mt-4 sm:mt-0 flex gap-2">
                    <a href="{{ route('book-collections.index') }}"
                        class="inline-flex items-center px-5 py-2.5 bg-white hover:bg-[#faf6ee] text-[#5c3e21] font-semibold text-xs uppercase tracking-widest rounded-md shadow-sm border border-[#d1c9b8] transition ease-in-out duration-150">
                        Volver
                    </a>
                    <a href="{{ route('book-collections.edit', $collection) }}"
                        class="inline-flex items-center px-5 py-2.5 bg-[#4a432e] hover:bg-[#373222] text-white font-semibold text-xs uppercase tracking-widest rounded-md shadow transition ease-in-out duration-150">
                        Editar
                    </a>
                </div>
            </div>

            <!-- Ficha de la Colección -->
            <div class="bg-white rounded-lg shadow-sm border border-[#e2dcce] overflow-hidden">
                <div class="px-6 py-4 border-b border-[#e2dcce] bg-[#faf6ee]">
                    <h3 class="text-lg font-bold text-[#373222] font-serif">
                        {{ $collection->name }}
                    </h3>
                    <p class="text-sm text-[#7c735a]">
                        Colección #{{ $collection->id }} · {{ $collection->books_count }} {{ $collection->books_count === 1 ? 'libro asociado' : 'libros asociados' }}
                    </p>
                </div>
                <dl class="divide-y divide-[#eee9de]">
                    <div class="px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-2">
                        <dt class="text-xs uppercase font-bold text-[#5c3e21] tracking-wider">Nombre</dt>
                        <dd class="sm:col-span-2 text-sm font-semibold text-[#2c281d]">{{ $collection->name }}</dd>
                    </div>
                    <div class="px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-2">
                        <dt class="text-xs uppercase font-bold text-[#5c3e21] tracking-wider">Código</dt>
                        <dd class="sm:col-span-2 text-sm text-[#5c3e21]">{{ $collection->code }}</dd>
                    </div>
                    <div class="px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-2">
                        <dt class="text-xs uppercase font-bold text-[#5c3e21] tracking-wider">Estado</dt>
                        <dd class="sm:col-span-2">
                            @if ($collection->status)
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
                        <dd class="sm:col-span-2 text-sm text-[#7c735a]">{{ $collection->created_at?->format('d/m/Y H:i') ?? '—' }}</dd>
                    </div>
                    <div class="px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-2">
                        <dt class="text-xs uppercase font-bold text-[#5c3e21] tracking-wider">Actualizada</dt>
                        <dd class="sm:col-span-2 text-sm text-[#7c735a]">{{ $collection->updated_at?->format('d/m/Y H:i') ?? '—' }}</dd>
                    </div>
                </dl>
            </div>

            <!-- Libros asociados -->
            <div class="bg-white rounded-lg shadow-sm border border-[#e2dcce] overflow-hidden">
                <div class="px-6 py-4 border-b border-[#e2dcce] bg-[#faf6ee]">
                    <h3 class="text-lg font-bold text-[#373222] font-serif">
                        Libros asociados ({{ $collection->books_count }})
                    </h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left text-[#373222]">
                        <thead class="text-xs uppercase bg-[#e3ded1] text-[#4a432e] font-bold border-b border-[#d1c9b8]">
                            <tr>
                                <th scope="col" class="px-6 py-4">ID</th>
                                <th scope="col" class="px-6 py-4">Título</th>
                                <th scope="col" class="px-6 py-4">ISBN</th>
                                <th scope="col" class="px-6 py-4">Estado</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#eee9de]">
                            @forelse ($books as $book)
                                <tr class="hover:bg-[#faf8f5] transition duration-150">
                                    <td class="px-6 py-4 font-bold text-[#5c3e21]">
                                        #{{ $book->id }}
                                    </td>
                                    <td class="px-6 py-4 font-semibold text-[#2c281d]">
                                        {{ $book->titulo }}
                                    </td>
                                    <td class="px-6 py-4 text-sm text-[#5c3e21]">
                                        {{ $book->isbn }}
                                    </td>
                                    <td class="px-6 py-4 text-sm text-[#373222]">
                                        {{ $book->estado }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-6 py-8 text-center text-[#7c735a]">
                                        Esta colección aún no tiene libros asociados.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Paginación de libros -->
            @if($books->hasPages())
                <div class="bg-white px-6 py-4 rounded-lg shadow-sm border border-[#e2dcce]">
                    {{ $books->links() }}
                </div>
            @endif

        </div>
    </div>
</x-app-layout>
