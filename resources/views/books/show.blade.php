<x-app-layout>
    <div class="py-10 bg-[#f7f5f0] min-h-screen">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <!-- Encabezado de la página -->
            <div class="flex flex-col sm:flex-row justify-between items-center bg-white p-6 rounded-lg shadow-sm border border-[#e2dcce]">
                <div>
                    <h2 class="text-2xl font-bold text-[#373222] tracking-wide font-serif">
                        Detalle del Libro
                    </h2>
                    <p class="text-sm text-[#6b634b] mt-1">
                        Información registrada del libro en la biblioteca.
                    </p>
                </div>

                <div class="mt-4 sm:mt-0 flex gap-2">
                    <a href="{{ route('books.index') }}"
                        class="inline-flex items-center px-5 py-2.5 bg-white hover:bg-[#faf6ee] text-[#5c3e21] font-semibold text-xs uppercase tracking-widest rounded-md shadow-sm border border-[#d1c9b8] transition ease-in-out duration-150">
                        Volver
                    </a>
                    @if(Auth::user()->hasPermission('books', 'update'))
                        <a href="{{ route('books.edit', $book) }}"
                            class="inline-flex items-center px-5 py-2.5 bg-[#4a432e] hover:bg-[#373222] text-white font-semibold text-xs uppercase tracking-widest rounded-md shadow transition ease-in-out duration-150">
                            Editar
                        </a>
                    @endif
                </div>
            </div>

            <!-- Ficha del Libro -->
            <div class="bg-white rounded-lg shadow-sm border border-[#e2dcce] overflow-hidden">
                <div class="px-6 py-4 border-b border-[#e2dcce] bg-[#faf6ee]">
                    <h3 class="text-lg font-bold text-[#373222] font-serif">
                        {{ $book->titulo }}
                    </h3>
                    <p class="text-sm text-[#7c735a]">
                        Libro #{{ $book->id }} · {{ $book->copies_count }} {{ $book->copies_count === 1 ? 'ejemplar registrado' : 'ejemplares registrados' }}
                    </p>
                </div>
                <dl class="divide-y divide-[#eee9de]">
                    <div class="px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-2">
                        <dt class="text-xs uppercase font-bold text-[#5c3e21] tracking-wider">Título</dt>
                        <dd class="sm:col-span-2 text-sm font-semibold text-[#2c281d]">{{ $book->titulo }}</dd>
                    </div>
                    <div class="px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-2">
                        <dt class="text-xs uppercase font-bold text-[#5c3e21] tracking-wider">ISBN</dt>
                        <dd class="sm:col-span-2 text-sm text-[#5c3e21]">{{ $book->isbn }}</dd>
                    </div>
                    <div class="px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-2">
                        <dt class="text-xs uppercase font-bold text-[#5c3e21] tracking-wider">Descripción</dt>
                        <dd class="sm:col-span-2 text-sm text-[#373222]">{{ $book->descripcion ?? '—' }}</dd>
                    </div>
                    <div class="px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-2">
                        <dt class="text-xs uppercase font-bold text-[#5c3e21] tracking-wider">Autores</dt>
                        <dd class="sm:col-span-2 text-sm text-[#373222]">
                            {{ $book->authors->isNotEmpty() ? $book->authors->pluck('name')->join(', ') : '—' }}
                        </dd>
                    </div>
                    <div class="px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-2">
                        <dt class="text-xs uppercase font-bold text-[#5c3e21] tracking-wider">Categorías</dt>
                        <dd class="sm:col-span-2 text-sm text-[#373222]">
                            {{ $book->categories->isNotEmpty() ? $book->categories->pluck('name')->join(', ') : '—' }}
                        </dd>
                    </div>
                    <div class="px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-2">
                        <dt class="text-xs uppercase font-bold text-[#5c3e21] tracking-wider">Colección</dt>
                        <dd class="sm:col-span-2 text-sm text-[#373222]">{{ $book->collection?->name ?? '—' }}</dd>
                    </div>
                    <div class="px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-2">
                        <dt class="text-xs uppercase font-bold text-[#5c3e21] tracking-wider">Stock</dt>
                        <dd class="sm:col-span-2 text-sm text-[#373222]">{{ $book->stock }}</dd>
                    </div>
                    <div class="px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-2">
                        <dt class="text-xs uppercase font-bold text-[#5c3e21] tracking-wider">Estado</dt>
                        <dd class="sm:col-span-2">
                            @if ($book->estado === 'disponible')
                                <span class="inline-flex items-center px-3 py-1 text-xs font-bold text-[#2d5227] bg-[#e7f0e3] border border-[#b8d8b0] rounded-full shadow-sm">
                                    Disponible
                                </span>
                            @else
                                <span class="inline-flex items-center px-3 py-1 text-xs font-bold text-[#7f1d1d] bg-[#fde8e8] border border-[#f5b5b5] rounded-full shadow-sm">
                                    {{ ucfirst($book->estado) }}
                                </span>
                            @endif
                        </dd>
                    </div>
                    <div class="px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-2">
                        <dt class="text-xs uppercase font-bold text-[#5c3e21] tracking-wider">Registrado</dt>
                        <dd class="sm:col-span-2 text-sm text-[#7c735a]">{{ $book->created_at?->format('d/m/Y H:i') ?? '—' }}</dd>
                    </div>
                    <div class="px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-2">
                        <dt class="text-xs uppercase font-bold text-[#5c3e21] tracking-wider">Actualizado</dt>
                        <dd class="sm:col-span-2 text-sm text-[#7c735a]">{{ $book->updated_at?->format('d/m/Y H:i') ?? '—' }}</dd>
                    </div>
                </dl>
            </div>

            <!-- Ejemplares asociados -->
            <div class="bg-white rounded-lg shadow-sm border border-[#e2dcce] overflow-hidden">
                <div class="px-6 py-4 border-b border-[#e2dcce] bg-[#faf6ee]">
                    <h3 class="text-lg font-bold text-[#373222] font-serif">
                        Ejemplares asociados ({{ $book->copies_count }})
                    </h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left text-[#373222]">
                        <thead class="text-xs uppercase bg-[#e3ded1] text-[#4a432e] font-bold border-b border-[#d1c9b8]">
                            <tr>
                                <th scope="col" class="px-6 py-4">ID</th>
                                <th scope="col" class="px-6 py-4">Cota</th>
                                <th scope="col" class="px-6 py-4">Código de barras</th>
                                <th scope="col" class="px-6 py-4">Estante</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#eee9de]">
                            @forelse ($copies as $copy)
                                <tr class="hover:bg-[#faf8f5] transition duration-150">
                                    <td class="px-6 py-4 font-bold text-[#5c3e21]">
                                        #{{ $copy->id }}
                                    </td>
                                    <td class="px-6 py-4 font-semibold text-[#2c281d]">
                                        {{ $copy->cota }}
                                    </td>
                                    <td class="px-6 py-4 text-sm text-[#5c3e21]">
                                        {{ $copy->barcode }}
                                    </td>
                                    <td class="px-6 py-4 text-sm text-[#373222]">
                                        {{ $copy->bookCase?->name ?? '—' }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-6 py-8 text-center text-[#7c735a]">
                                        Este libro aún no tiene ejemplares asociados.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Paginación de ejemplares -->
            @if($copies->hasPages())
                <div class="bg-white px-6 py-4 rounded-lg shadow-sm border border-[#e2dcce]">
                    {{ $copies->links() }}
                </div>
            @endif

        </div>
    </div>
</x-app-layout>
