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
                        Gestión de Libros
                    </h2>
                    <p class="text-sm text-[#6b634b] mt-1">
                        Administre el catálogo de libros registrados en la biblioteca.
                    </p>
                </div>

                <div class="mt-4 sm:mt-0">
                    @if(Auth::user()->hasPermission('books', 'create'))
                        <a href="{{ route('books.create') }}"
                            class="inline-flex items-center px-5 py-2.5 bg-[#4a432e] hover:bg-[#373222] text-white font-semibold text-xs uppercase tracking-widest rounded-md shadow transition ease-in-out duration-150">
                            <svg class="w-4 h-4 me-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                            </svg>
                            Nuevo Libro
                        </a>
                    @endif
                </div>
            </div>

            <!-- Buscador y Filtros de Libros -->
            <div class="bg-white p-4 rounded-lg shadow-sm border border-[#e2dcce]">
                <form action="{{ route('books.index') }}" method="GET" class="flex flex-col gap-3">
                    <div class="flex flex-col sm:flex-row gap-3">
                        <input type="text" name="search" value="{{ $search ?? request('search') }}" placeholder="Buscar por título o ISBN..."
                            class="flex-1 rounded-md border-[#d1c9b8] shadow-sm focus:border-[#5c3e21] focus:ring-[#5c3e21] text-sm text-[#373222] placeholder-[#7c735a]" />
                        <div class="flex gap-2">
                            <button type="submit"
                                class="inline-flex items-center px-4 py-2 bg-[#4a432e] hover:bg-[#373222] text-white font-semibold text-xs uppercase tracking-widest rounded-md shadow transition ease-in-out duration-150">
                                Buscar
                            </button>
                            @if(($search ?? request('search')) !== '' && ($search ?? request('search')) !== null || ($authorId ?? request('author_id')) || ($categoryId ?? request('category_id')) || ($estado ?? request('estado')))
                                <a href="{{ route('books.index') }}"
                                    class="inline-flex items-center px-4 py-2 bg-white hover:bg-[#faf6ee] text-[#5c3e21] font-semibold text-xs uppercase tracking-widest rounded-md shadow-sm border border-[#d1c9b8] transition ease-in-out duration-150">
                                    Limpiar
                                </a>
                            @endif
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <select name="author_id"
                            class="rounded-md border-[#d1c9b8] shadow-sm focus:border-[#5c3e21] focus:ring-[#5c3e21] text-sm text-[#373222] bg-[#fcfbfa]">
                            <option value="">Todos los autores</option>
                            @foreach ($authors as $author)
                                <option value="{{ $author->id }}" @selected(($authorId ?? request('author_id')) == $author->id)>
                                    {{ $author->name }}
                                </option>
                            @endforeach
                        </select>
                        <select name="category_id"
                            class="rounded-md border-[#d1c9b8] shadow-sm focus:border-[#5c3e21] focus:ring-[#5c3e21] text-sm text-[#373222] bg-[#fcfbfa]">
                            <option value="">Todas las categorías</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected(($categoryId ?? request('category_id')) == $category->id)>
                                    {{ $category->name }}
                                </option>
                            @endforeach
                        </select>
                        <select name="estado"
                            class="rounded-md border-[#d1c9b8] shadow-sm focus:border-[#5c3e21] focus:ring-[#5c3e21] text-sm text-[#373222] bg-[#fcfbfa]">
                            <option value="">Todos los estados</option>
                            <option value="disponible" @selected(($estado ?? request('estado')) == 'disponible')>Disponible</option>
                            <option value="prestado" @selected(($estado ?? request('estado')) == 'prestado')>Prestado</option>
                            <option value="reservado" @selected(($estado ?? request('estado')) == 'reservado')>Reservado</option>
                            <option value="inactivo" @selected(($estado ?? request('estado')) == 'inactivo')>Inactivo</option>
                        </select>
                    </div>
                </form>
            </div>

            <!-- Tabla de Libros -->
            <div class="bg-white rounded-lg shadow-sm border border-[#e2dcce] overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left text-[#373222]">
                        <thead class="text-xs uppercase bg-[#e3ded1] text-[#4a432e] font-bold border-b border-[#d1c9b8]">
                            <tr>
                                <th scope="col" class="px-6 py-4">ID</th>
                                <th scope="col" class="px-6 py-4">Título</th>
                                <th scope="col" class="px-6 py-4">ISBN</th>
                                <th scope="col" class="px-6 py-4">Stock</th>
                                <th scope="col" class="px-6 py-4">Estado</th>
                                <th scope="col" class="px-6 py-4 text-center">Acciones</th>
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
                                        {{ $book->stock }}
                                    </td>
                                    <td class="px-6 py-4">
                                        @if ($book->estado === 'disponible')
                                            <span class="inline-flex items-center px-3 py-1 text-xs font-bold text-[#2d5227] bg-[#e7f0e3] border border-[#b8d8b0] rounded-full shadow-sm">
                                                Disponible
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-3 py-1 text-xs font-bold text-[#7f1d1d] bg-[#fde8e8] border border-[#f5b5b5] rounded-full shadow-sm">
                                                {{ ucfirst($book->estado) }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        <div class="flex justify-center items-center space-x-3">
                                            @if(Auth::user()->hasPermission('books', 'read'))
                                                <a href="{{ route('books.show', $book) }}"
                                                    class="text-[#5c3e21] hover:text-[#373222] font-semibold text-xs uppercase tracking-wider underline hover:no-underline transition">
                                                    Ver
                                                </a>
                                            @endif

                                            @if(Auth::user()->hasPermission('books', 'read') && Auth::user()->hasPermission('books', 'update'))
                                                <span class="text-[#d1c9b8]">|</span>
                                            @endif

                                            @if(Auth::user()->hasPermission('books', 'update'))
                                                <a href="{{ route('books.edit', $book) }}"
                                                    class="text-[#5c3e21] hover:text-[#373222] font-semibold text-xs uppercase tracking-wider underline hover:no-underline transition">
                                                    Editar
                                                </a>
                                            @endif

                                            @if(Auth::user()->hasPermission('books', 'update') && Auth::user()->hasPermission('books', 'delete'))
                                                <span class="text-[#d1c9b8]">|</span>
                                            @endif

                                            @if(Auth::user()->hasPermission('books', 'delete'))
                                                <form action="{{ route('books.destroy', $book) }}" method="POST" onsubmit="return confirm('¿Está seguro de eliminar este libro?');" class="inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="text-red-700 hover:text-red-900 font-semibold text-xs uppercase tracking-wider underline hover:no-underline transition">
                                                        Eliminar
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-8 text-center text-[#7c735a]">
                                        @if(($search ?? request('search')) !== '' && ($search ?? request('search')) !== null || ($authorId ?? request('author_id')) || ($categoryId ?? request('category_id')) || ($estado ?? request('estado')))
                                            No se encontraron libros para los filtros aplicados.
                                        @else
                                            No se encontraron libros registrados en la base de datos.
                                        @endif
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Paginación -->
            <div class="bg-white px-6 py-4 rounded-lg shadow-sm border border-[#e2dcce]">
                {{ $books->links() }}
            </div>

        </div>
    </div>
</x-app-layout>
