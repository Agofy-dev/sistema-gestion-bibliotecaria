<x-app-layout>
    <div class="min-h-screen bg-paper py-8 sm:py-10">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

            <x-encabezado-pagina
                eyebrow="Administración"
                title="Catálogo de permisos"
                description="Catálogo fijo de 19 permisos. Se asignan a los roles, no a usuarios individuales.">
            </x-encabezado-pagina>

            <x-panel :padded="false">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-ink">
                        <caption class="sr-only">Permisos del sistema y roles que los tienen asignados</caption>
                        <thead class="border-b border-line-strong bg-surface-muted text-xs font-bold uppercase text-primary">
                            <tr>
                                <th scope="col" class="px-6 py-4">ID</th>
                                <th scope="col" class="px-6 py-4">Permiso</th>
                                <th scope="col" class="px-6 py-4">Descripción</th>
                                <th scope="col" class="px-6 py-4">Roles asignados</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @forelse ($permissions as $permission)
                                <tr class="transition duration-150 hover:bg-paper">
                                    <td class="px-6 py-4 font-bold text-coffee">#{{ $permission->id }}</td>
                                    <td class="px-6 py-4 font-semibold text-primary-active">{{ $permission->label() }}</td>
                                    <td class="px-6 py-4 text-sm text-coffee">{{ $permission->descripcion }}</td>
                                    <td class="px-6 py-4">
                                        @if ($permission->roles->isEmpty())
                                            <span class="text-xs italic text-muted">Sin roles asignados</span>
                                        @else
                                            <div class="flex flex-wrap gap-1.5">
                                                @foreach ($permission->roles as $role)
                                                    <x-etiqueta-estado variant="neutral">{{ $role->nombre }}</x-etiqueta-estado>
                                                @endforeach
                                            </div>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-6 py-4">
                                        <x-estado-vacio
                                            title="Sin permisos registrados"
                                            description="El catálogo se crea con el seeder de la aplicación.">
                                        </x-estado-vacio>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-panel>

            @if (method_exists($permissions, 'links') && $permissions->hasPages())
                <x-panel :padded="false" class="px-6 py-4">
                    {{ $permissions->links() }}
                </x-panel>
            @endif

        </div>
    </div>
</x-app-layout>
