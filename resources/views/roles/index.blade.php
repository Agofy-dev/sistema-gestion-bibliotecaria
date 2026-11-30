<x-app-layout>
    <div class="min-h-screen bg-paper py-8 sm:py-10">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

            @if (session('success'))
                <x-alert type="success" :message="session('success')" />
            @endif

            @if (session('error'))
                <x-alert type="error" :message="session('error')" />
            @endif

            <x-page-header
                eyebrow="Administración"
                title="Gestión de Roles"
                description="Administre los roles del sistema y los permisos asignados a cada uno.">
                @if (Auth::user()->hasPermission('roles', 'create'))
                    <x-slot:actions>
                        <a href="{{ route('roles.create') }}"
                            class="inline-flex items-center gap-2 rounded-md bg-primary px-4 py-2.5 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment active:bg-primary-active">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                            </svg>
                            Nuevo Rol
                        </a>
                    </x-slot:actions>
                @endif
            </x-page-header>

            <x-panel :padded="false">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-ink">
                        <caption class="sr-only">Listado de roles del sistema y sus permisos asignados</caption>
                        <thead class="border-b border-line-strong bg-guest-parchment text-xs font-bold uppercase text-primary">
                            <tr>
                                <th scope="col" class="px-6 py-4">ID</th>
                                <th scope="col" class="px-6 py-4">Rol</th>
                                <th scope="col" class="px-6 py-4">Descripción</th>
                                <th scope="col" class="px-6 py-4 text-center">Usuarios</th>
                                <th scope="col" class="px-6 py-4 text-center">Permisos</th>
                                <th scope="col" class="px-6 py-4">Estado</th>
                                <th scope="col" class="px-6 py-4 text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @forelse ($roles as $role)
                                <tr class="transition duration-150 hover:bg-paper">
                                    <td class="px-6 py-4 font-bold text-coffee">
                                        #{{ $role->id }}
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="font-semibold text-primary-active">{{ $role->name }}</div>
                                        <div class="text-xs text-muted">{{ $role->key }}</div>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-coffee">
                                        {{ $role->description }}
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        <x-status-badge variant="info">
                                            {{ $role->users_count }}
                                        </x-status-badge>
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        <x-status-badge variant="success">
                                            {{ $role->permissions_count }}
                                        </x-status-badge>
                                    </td>
                                    <td class="px-6 py-4">
                                        <x-status-badge :variant="$role->status ? 'success' : 'neutral'">
                                            {{ $role->status ? 'Activo' : 'Inactivo' }}
                                        </x-status-badge>
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        <div class="flex flex-wrap items-center justify-center gap-2">
                                            @if (Auth::user()->hasPermission('roles', 'update'))
                                                <x-action-link :href="route('roles.edit', $role)" variant="edit">
                                                    Editar
                                                </x-action-link>
                                            @endif

                                            @if (Auth::user()->hasPermission('roles', 'delete'))
                                                <x-action-link :href="route('roles.destroy', $role)" variant="delete"
                                                    method="DELETE" confirm="¿Está seguro de eliminar este rol?">
                                                    Eliminar
                                                </x-action-link>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-6 py-4">
                                        <x-empty-state
                                            title="Sin roles registrados"
                                            description="No se encontraron roles registrados en la base de datos.">
                                            @if (Auth::user()->hasPermission('roles', 'create'))
                                                <x-slot:action>
                                                    <a href="{{ route('roles.create') }}"
                                                        class="inline-flex items-center rounded-md bg-primary px-5 py-2.5 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment active:bg-primary-active">
                                                        Registrar el primer rol
                                                    </a>
                                                </x-slot:action>
                                            @endif
                                        </x-empty-state>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-panel>

            @if (method_exists($roles, 'links') && $roles->hasPages())
                <x-panel :padded="false" class="px-6 py-4">
                    {{ $roles->links() }}
                </x-panel>
            @endif

        </div>
    </div>
</x-app-layout>
