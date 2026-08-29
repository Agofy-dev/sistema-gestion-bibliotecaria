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
                        Gestión de Permisos
                    </h2>
                    <p class="text-sm text-[#6b634b] mt-1">
                        Administre los permisos que se asignan a los roles del sistema.
                    </p>
                </div>

                <div class="mt-4 sm:mt-0">
                    @if(Auth::user()->hasPermission('permissions', 'create'))
                        <a href="{{ route('permissions.create') }}"
                            class="inline-flex items-center px-5 py-2.5 bg-[#4a432e] hover:bg-[#373222] text-white font-semibold text-xs uppercase tracking-widest rounded-md shadow transition ease-in-out duration-150">
                            <svg class="w-4 h-4 me-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                            </svg>
                            Nuevo Permiso
                        </a>
                    @endif
                </div>
            </div>

            <!-- Tabla de Permisos -->
            <div class="bg-white rounded-lg shadow-sm border border-[#e2dcce] overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left text-[#373222]">
                        <thead class="text-xs uppercase bg-[#e3ded1] text-[#4a432e] font-bold border-b border-[#d1c9b8]">
                            <tr>
                                <th scope="col" class="px-6 py-4">ID</th>
                                <th scope="col" class="px-6 py-4">Permiso</th>
                                <th scope="col" class="px-6 py-4">Módulo</th>
                                <th scope="col" class="px-6 py-4">Acción</th>
                                <th scope="col" class="px-6 py-4 text-center">Roles</th>
                                <th scope="col" class="px-6 py-4 text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#eee9de]">
                            @forelse ($permissions as $permission)
                                <tr class="hover:bg-[#faf8f5] transition duration-150">
                                    <td class="px-6 py-4 font-bold text-[#5c3e21]">
                                        #{{ $permission->id }}
                                    </td>
                                    <td class="px-6 py-4 font-semibold text-[#2c281d]">
                                        {{ $permission->name }}
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="inline-flex items-center px-3 py-1 text-xs font-bold text-[#1e3a8a] bg-[#dbeafe] border border-[#3b82f6] rounded-full shadow-sm">
                                            {{ $permission->module }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-[#5c3e21]">
                                        {{ $permission->action }}
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        <span class="inline-flex items-center px-3 py-1 text-xs font-bold text-[#2d5227] bg-[#e7f0e3] border border-[#b8d8b0] rounded-full shadow-sm">
                                            {{ $permission->roles_count }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        <div class="flex justify-center items-center space-x-3">
                                            @if(Auth::user()->hasPermission('permissions', 'update'))
                                                <a href="{{ route('permissions.edit', $permission) }}"
                                                    class="text-[#5c3e21] hover:text-[#373222] font-semibold text-xs uppercase tracking-wider underline hover:no-underline transition">
                                                    Editar
                                                </a>
                                            @endif

                                            @if(Auth::user()->hasPermission('permissions', 'update') && Auth::user()->hasPermission('permissions', 'delete'))
                                                <span class="text-[#d1c9b8]">|</span>
                                            @endif

                                            @if(Auth::user()->hasPermission('permissions', 'delete'))
                                                <form action="{{ route('permissions.destroy', $permission) }}" method="POST" onsubmit="return confirm('¿Está seguro de eliminar este permiso?');" class="inline">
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
                                        No se encontraron permisos registrados en la base de datos.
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