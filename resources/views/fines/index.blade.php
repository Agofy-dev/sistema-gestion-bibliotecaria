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

            <!-- Encabezado -->
            <div class="flex flex-col sm:flex-row justify-between items-center bg-white p-6 rounded-lg shadow-sm border border-[#e2dcce]">
                <div>
                    <h2 class="text-2xl font-bold text-[#373222] tracking-wide">
                        Sanciones
                    </h2>
                    <p class="text-sm text-[#6b634b] mt-1">
                        Gestión de multas y suspensiones de la biblioteca.
                    </p>
                </div>
                <div class="mt-4 sm:mt-0">
                    @if(Auth::user()->hasPermission('fines', 'create'))
                        <a href="{{ route('fines.create') }}"
                            class="inline-flex items-center px-5 py-2.5 bg-[#4a432e] hover:bg-[#373222] text-white font-semibold text-xs uppercase tracking-widest rounded-md shadow transition ease-in-out duration-150">
                            <svg class="w-4 h-4 me-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                            </svg>
                            Nueva Sanción
                        </a>
                    @endif
                </div>
            </div>

            <!-- Filtros -->
            <div class="bg-white p-4 rounded-lg shadow-sm border border-[#e2dcce]">
                <form action="{{ route('fines.index') }}" method="GET" class="flex flex-col gap-3">
                    <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="Buscar por usuario, ejemplar o motivo..."
                            class="rounded-md border-[#d1c9b8] shadow-sm focus:border-[#5c3e21] focus:ring-[#5c3e21] text-sm text-[#373222] placeholder-[#7c735a]" />
                        <select name="tipo"
                            class="rounded-md border-[#d1c9b8] shadow-sm focus:border-[#5c3e21] focus:ring-[#5c3e21] text-sm text-[#373222] bg-[#fcfbfa]">
                            <option value="">Todos los tipos</option>
                            <option value="MONETARIA" @selected(request('tipo') == 'MONETARIA')>Monetaria</option>
                            <option value="SUSPENSION_TEMPORAL" @selected(request('tipo') == 'SUSPENSION_TEMPORAL')>Suspensión temporal</option>
                            <option value="SUSPENSION_PERMANENTE" @selected(request('tipo') == 'SUSPENSION_PERMANENTE')>Suspensión permanente</option>
                        </select>
                        <select name="status"
                            class="rounded-md border-[#d1c9b8] shadow-sm focus:border-[#5c3e21] focus:ring-[#5c3e21] text-sm text-[#373222] bg-[#fcfbfa]">
                            <option value="">Todos los estados</option>
                            <option value="PENDIENTE" @selected(request('status') == 'PENDIENTE')>Pendiente</option>
                            <option value="ACTIVA" @selected(request('status') == 'ACTIVA')>Activa</option>
                            <option value="PAGADA" @selected(request('status') == 'PAGADA')>Pagada</option>
                            <option value="CONDONADA" @selected(request('status') == 'CONDONADA')>Condonada</option>
                            <option value="CUMPLIDA" @selected(request('status') == 'CUMPLIDA')>Cumplida</option>
                        </select>
                        <div class="flex gap-2">
                            <button type="submit"
                                class="flex-1 inline-flex items-center justify-center px-4 py-2 bg-[#4a432e] hover:bg-[#373222] text-white font-semibold text-xs uppercase tracking-widest rounded-md shadow transition ease-in-out duration-150">
                                Filtrar
                            </button>
                            <a href="{{ route('fines.index') }}"
                                class="inline-flex items-center justify-center px-4 py-2 bg-white hover:bg-[#faf6ee] text-[#5c3e21] font-semibold text-xs uppercase tracking-widest rounded-md shadow-sm border border-[#d1c9b8] transition ease-in-out duration-150">
                                Limpiar
                            </a>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Tabla -->
            <div class="bg-white rounded-lg shadow-sm border border-[#e2dcce] overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left text-[#373222]">
                        <thead class="text-xs uppercase bg-[#e3ded1] text-[#4a432e] font-bold border-b border-[#d1c9b8]">
                            <tr>
                                <th scope="col" class="px-6 py-4">ID</th>
                                <th scope="col" class="px-6 py-4">Usuario</th>
                                <th scope="col" class="px-6 py-4">Ejemplar</th>
                                <th scope="col" class="px-6 py-4">Tipo</th>
                                <th scope="col" class="px-6 py-4">Monto / Días</th>
                                <th scope="col" class="px-6 py-4">Estado</th>
                                <th scope="col" class="px-6 py-4">Fecha</th>
                                <th scope="col" class="px-6 py-4 text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#eee9de]">
                            @forelse ($fines as $fine)
                                <tr class="hover:bg-[#faf8f5] transition duration-150">
                                    <td class="px-6 py-4 font-bold text-[#5c3e21]">#{{ $fine->id }}</td>
                                    <td class="px-6 py-4 font-semibold text-[#2c281d]">{{ $fine->user?->name ?? '—' }}</td>
                                    <td class="px-6 py-4 text-sm text-[#5c3e21]">{{ $fine->bookCopy?->cota ?? $fine->bookCopy?->barcode ?? '—' }}</td>
                                    <td class="px-6 py-4">
                                        @if($fine->tipo === 'MONETARIA')
                                            <span class="inline-flex items-center px-3 py-1 text-xs font-bold text-[#1e40af] bg-[#dbeafe] border border-[#93c5fd] rounded-full shadow-sm">Monetaria</span>
                                        @elseif($fine->tipo === 'SUSPENSION_TEMPORAL')
                                            <span class="inline-flex items-center px-3 py-1 text-xs font-bold text-[#78350f] bg-[#fef3c7] border-[#f59e0b] rounded-full shadow-sm">Temporal</span>
                                        @else
                                            <span class="inline-flex items-center px-3 py-1 text-xs font-bold text-[#7f1d1d] bg-[#fde8e8] border border-[#f5b5b5] rounded-full shadow-sm">Permanente</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-sm text-[#373222]">
                                        @if($fine->tipo === 'MONETARIA')
                                            Bs. {{ number_format((float) $fine->monto, 2, ',', '.') }}
                                        @else
                                            {{ $fine->dias_suspension ? $fine->dias_suspension.' días' : '—' }} @if($fine->suspension_hasta) → {{ $fine->suspension_hasta->format('d/m/Y') }} @endif
                                        @endif
                                    </td>
                                    <td class="px-6 py-4">
                                        @if($fine->status === 'PENDIENTE')
                                            <span class="inline-flex items-center px-3 py-1 text-xs font-bold text-[#78350f] bg-[#fef3c7] border border-[#fcd34d] rounded-full shadow-sm">Pendiente</span>
                                        @elseif($fine->status === 'ACTIVA')
                                            <span class="inline-flex items-center px-3 py-1 text-xs font-bold text-[#9a3412] bg-[#ffedd5] border border-[#fdba74] rounded-full shadow-sm">Activa</span>
                                        @elseif($fine->status === 'PAGADA')
                                            <span class="inline-flex items-center px-3 py-1 text-xs font-bold text-[#2d5227] bg-[#e7f0e3] border border-[#b8d8b0] rounded-full shadow-sm">Pagada</span>
                                        @elseif($fine->status === 'CONDONADA')
                                            <span class="inline-flex items-center px-3 py-1 text-xs font-bold text-[#1e40af] bg-[#dbeafe] border border-[#93c5fd] rounded-full shadow-sm">Condonada</span>
                                        @else
                                            <span class="inline-flex items-center px-3 py-1 text-xs font-bold text-[#373222] bg-[#e2dcce] border border-[#d1c9b8] rounded-full shadow-sm">{{ ucfirst(strtolower($fine->status)) }}</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-sm text-[#7c735a]">{{ $fine->created_at?->format('d/m/Y') ?? '—' }}</td>
                                    <td class="px-6 py-4 text-center">
                                        <div class="flex justify-center items-center space-x-2">
                                            @if(Auth::user()->hasPermission('fines', 'read'))
                                                <a href="{{ route('fines.show', $fine) }}" class="text-[#5c3e21] hover:text-[#373222] font-semibold text-xs uppercase tracking-wider underline hover:no-underline transition">Ver</a>
                                            @endif
                                            @if(!in_array($fine->status, ['PAGADA','CONDONADA','CUMPLIDA']) && Auth::user()->hasPermission('fines', 'update'))
                                                <span class="text-[#d1c9b8]">|</span>
                                                <form action="{{ route('fines.pay', $fine) }}" method="POST" onsubmit="return confirm('¿Confirmar pago de la sanción?');" class="inline">
                                                    @csrf
                                                    <button type="submit" class="text-emerald-700 hover:text-emerald-900 font-semibold text-xs uppercase tracking-wider underline hover:no-underline transition">Pagar</button>
                                                </form>
                                            @endif
                                            @if(!in_array($fine->status, ['PAGADA','CONDONADA','CUMPLIDA']) && Auth::user()->hasPermission('fines', 'update'))
                                                <span class="text-[#d1c9b8]">|</span>
                                                <form action="{{ route('fines.waive', $fine) }}" method="POST" onsubmit="return confirm('¿Confirmar condonación?');" class="inline">
                                                    @csrf
                                                    <button type="submit" class="text-[#5c3e21] hover:text-[#373222] font-semibold text-xs uppercase tracking-wider underline hover:no-underline transition">Condonar</button>
                                                </form>
                                            @endif
                                            @if(Auth::user()->hasPermission('fines', 'delete'))
                                                <span class="text-[#d1c9b8]">|</span>
                                                <form action="{{ route('fines.destroy', $fine) }}" method="POST" onsubmit="return confirm('¿Eliminar sanción?');" class="inline">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="text-red-700 hover:text-red-900 font-semibold text-xs uppercase tracking-wider underline hover:no-underline transition">Eliminar</button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-6 py-8 text-center text-[#7c735a]">No se encontraron sanciones registradas.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="bg-white px-6 py-4 rounded-lg shadow-sm border border-[#e2dcce]">
                {{ $fines->links() }}
            </div>

        </div>
    </div>
</x-app-layout>
