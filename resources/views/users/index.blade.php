<x-app-layout>
    <div class="min-h-screen bg-paper py-8 sm:py-10">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

            @if (session('success'))
                <x-alerta type="success" :message="session('success')" />
            @endif

            @if (session('error'))
                <x-alerta type="error" :message="session('error')" />
            @endif

            <x-encabezado-pagina
                eyebrow="Administración"
                title="Gestión de Usuarios"
                description="Administre las cuentas, roles y accesos del personal y lectores de la biblioteca.">
                @if (Auth::user()->hasPermission('manage_users'))
                    <x-slot:actions>
                        <a href="{{ route('users.create') }}"
                            class="inline-flex items-center gap-2 rounded-md bg-primary px-4 py-2.5 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment active:bg-primary-active">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                            </svg>
                            Nuevo Usuario
                        </a>
                    </x-slot:actions>
                @endif
            </x-encabezado-pagina>

            <x-panel :padded="false">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-ink">
                        <caption class="sr-only">Listado de usuarios registrados en la plataforma</caption>
                        <thead class="border-b border-line-strong bg-surface-muted text-xs font-bold uppercase text-primary">
                            <tr>
                                <th scope="col" class="px-6 py-4">ID</th>
                                <th scope="col" class="px-6 py-4">Usuario</th>
                                <th scope="col" class="px-6 py-4">Cédula / Teléfono</th>
                                <th scope="col" class="px-6 py-4">Rol</th>
                                <th scope="col" class="px-6 py-4 text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @forelse ($users as $user)
                                <tr class="transition duration-150 hover:bg-paper">
                                    <td class="px-6 py-4 font-bold text-coffee">
                                        #{{ $user->id }}
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="font-semibold text-primary-active">
                                            {{ $user->primer_nombre }} {{ $user->primer_apellido ?? '' }}
                                        </div>
                                        <div class="text-xs text-muted">
                                            {{ $user->email }}
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-xs text-coffee">
                                        <div><span class="font-semibold">V-</span>{{ $user->cedula ?? 'N/A' }}</div>
                                        <div class="text-muted">{{ $user->telefono ?? 'Sin teléfono' }}</div>
                                    </td>
                                    <td class="px-6 py-4">
                                        @php
                                            // Obtiene el texto del rol ya sea un objeto de relación o un string directo.
                                            $roleText = is_object($user->role)
                                                ? ($user->role->nombre ?? $user->role->key ?? 'Lector')
                                                : ($user->role ?? 'Lector');

                                            $roleSlug = strtolower($roleText);
                                        @endphp

                                        @if (str_contains($roleSlug, 'super') || str_contains($roleSlug, 'director'))
                                            {{-- SuperAdmin (Director): insignia dorada con estrella. --}}
                                            <x-etiqueta-estado variant="warning" class="tracking-wide">
                                                <svg class="h-3.5 w-3.5" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                                                    <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                                                </svg>
                                                {{ $roleText }}
                                            </x-etiqueta-estado>
                                        @elseif (str_contains($roleSlug, 'admin') || str_contains($roleSlug, 'bibliotecario'))
                                            {{-- Admin (Bibliotecario): insignia informativa. --}}
                                            <x-etiqueta-estado variant="info">
                                                {{ $roleText }}
                                            </x-etiqueta-estado>
                                        @else
                                            {{-- Lector: insignia neutra. --}}
                                            <x-etiqueta-estado variant="neutral">
                                                {{ $roleText }}
                                            </x-etiqueta-estado>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="flex flex-wrap items-center justify-center gap-2">
                                            @if (Auth::user()->hasPermission('manage_readings'))
                                                <x-enlace-accion :href="route('readers.status', $user)">
                                                    Estado
                                                </x-enlace-accion>
                                            @endif

                                            @if (Auth::user()->hasPermission('manage_users'))
                                                <x-enlace-accion :href="route('users.edit', $user->id)" variant="edit">
                                                    Editar
                                                </x-enlace-accion>
                                            @endif

                                            @if (Auth::user()->hasPermission('manage_users'))
                                                <x-enlace-accion :href="route('users.destroy', $user->id)" variant="delete"
                                                    method="DELETE" confirm="¿Está seguro de eliminar este usuario?">
                                                    Eliminar
                                                </x-enlace-accion>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-4">
                                        <x-estado-vacio
                                            title="Sin usuarios registrados"
                                            description="No se encontraron usuarios registrados en la base de datos.">
                                            @if (Auth::user()->hasPermission('manage_users'))
                                                <x-slot:action>
                                                    <a href="{{ route('users.create') }}"
                                                        class="inline-flex items-center rounded-md bg-primary px-5 py-2.5 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment active:bg-primary-active">
                                                        Registrar el primer usuario
                                                    </a>
                                                </x-slot:action>
                                            @endif
                                        </x-estado-vacio>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-panel>

            @if (method_exists($users, 'links') && $users->hasPages())
                <x-panel :padded="false" class="px-6 py-4">
                    {{ $users->links() }}
                </x-panel>
            @endif

        </div>
    </div>
</x-app-layout>
