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
                title="Roles del sistema"
                description="Los tres roles son fijos. Puede ajustar su descripción y los permisos asignados.">
            </x-encabezado-pagina>

            <x-panel :padded="false">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-ink">
                        <caption class="sr-only">Roles del sistema y permisos asignados</caption>
                        <thead class="border-b border-line-strong bg-surface-muted text-xs font-bold uppercase text-primary">
                            <tr>
                                <th scope="col" class="px-6 py-4">ID</th>
                                <th scope="col" class="px-6 py-4">Rol</th>
                                <th scope="col" class="px-6 py-4">Descripción</th>
                                <th scope="col" class="px-6 py-4 text-center">Usuarios</th>
                                <th scope="col" class="px-6 py-4 text-center">Permisos</th>
                                <th scope="col" class="px-6 py-4 text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @forelse ($roles as $role)
                                <tr class="transition duration-150 hover:bg-paper">
                                    <td class="px-6 py-4 font-bold text-coffee">#{{ $role->id }}</td>
                                    <td class="px-6 py-4 font-semibold text-primary-active">{{ $role->nombre }}</td>
                                    <td class="px-6 py-4 text-sm text-coffee">{{ $role->descripcion }}</td>
                                    <td class="px-6 py-4 text-center">
                                        <x-etiqueta-estado variant="info">{{ $role->users_count }}</x-etiqueta-estado>
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        <x-etiqueta-estado variant="success">{{ $role->permissions_count }}</x-etiqueta-estado>
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        @if (Auth::user()->hasPermission('manage_role_permissions'))
                                            <x-enlace-accion :href="route('roles.edit', $role)" variant="edit">
                                                Editar permisos
                                            </x-enlace-accion>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-4">
                                        <x-estado-vacio
                                            title="Sin roles registrados"
                                            description="Los roles se crean con el seeder de la aplicación.">
                                        </x-estado-vacio>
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
