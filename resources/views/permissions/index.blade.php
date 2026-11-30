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
                title="Gestión de Permisos"
                description="Administre los permisos que se asignan a los roles del sistema.">
                @if (Auth::user()->hasPermission('permissions', 'create'))
                    <x-slot:actions>
                        <a href="{{ route('permissions.create') }}"
                            class="inline-flex items-center gap-2 rounded-md bg-primary px-4 py-2.5 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment active:bg-primary-active">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                            </svg>
                            Nuevo Permiso
                        </a>
                    </x-slot:actions>
                @endif
            </x-page-header>

            <x-panel :padded="false">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-ink">
                        <caption class="sr-only">Listado de permisos del sistema y los roles que los tienen asignados</caption>
                        <thead class="border-b border-line-strong bg-guest-parchment text-xs font-bold uppercase text-primary">
                            <tr>
                                <th scope="col" class="px-6 py-4">ID</th>
                                <th scope="col" class="px-6 py-4">Permiso</th>
                                <th scope="col" class="px-6 py-4">Módulo</th>
                                <th scope="col" class="px-6 py-4">Acción</th>
                                <th scope="col" class="px-6 py-4">Roles Asignados</th>
                                <th scope="col" class="px-6 py-4 text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @forelse ($permissions as $permission)
                                @php
                                    $actionVariants = [
                                        'create' => 'success',
                                        'read' => 'info',
                                        'update' => 'warning',
                                        'delete' => 'danger',
                                    ];
                                    $actionIcons = [
                                        'create' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>',
                                        'read' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>',
                                        'update' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>',
                                        'delete' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>',
                                    ];
                                    $actionLabels = [
                                        'create' => 'Crear',
                                        'read' => 'Leer',
                                        'update' => 'Actualizar',
                                        'delete' => 'Eliminar',
                                    ];
                                    $actionVariant = $actionVariants[$permission->action] ?? 'neutral';
                                    $actionLabel = $actionLabels[$permission->action] ?? $permission->action;
                                @endphp
                                <tr class="transition duration-150 hover:bg-paper">
                                    <td class="px-6 py-4 font-bold text-coffee">
                                        #{{ $permission->id }}
                                    </td>
                                    <td class="px-6 py-4 font-semibold text-primary-active">
                                        {{ $permission->name }}
                                    </td>
                                    <td class="px-6 py-4">
                                        <x-status-badge variant="info">
                                            {{ $permission->module }}
                                        </x-status-badge>
                                    </td>
                                    <td class="px-6 py-4">
                                        <x-status-badge :variant="$actionVariant">
                                            @if (isset($actionIcons[$permission->action]))
                                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    {!! $actionIcons[$permission->action] !!}
                                                </svg>
                                            @endif
                                            <span>{{ $actionLabel }}</span>
                                        </x-status-badge>
                                    </td>
                                    <td class="px-6 py-4">
                                        @if ($permission->roles->isEmpty())
                                            <span class="text-xs italic text-muted">Sin roles asignados</span>
                                        @else
                                            <div class="flex flex-wrap gap-1.5">
                                                @foreach ($permission->roles as $role)
                                                    <x-status-badge variant="neutral">
                                                        {{ $role->name }}
                                                    </x-status-badge>
                                                @endforeach
                                            </div>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        <div class="flex flex-wrap items-center justify-center gap-2">
                                            @if (Auth::user()->hasPermission('permissions', 'update'))
                                                <x-action-link :href="route('permissions.edit', $permission)" variant="edit">
                                                    Editar
                                                </x-action-link>
                                            @endif

                                            @if (Auth::user()->hasPermission('permissions', 'delete'))
                                                <x-action-link :href="route('permissions.destroy', $permission)" variant="delete"
                                                    method="DELETE" confirm="¿Está seguro de eliminar este permiso?">
                                                    Eliminar
                                                </x-action-link>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-4">
                                        <x-empty-state
                                            title="Sin permisos registrados"
                                            description="No se encontraron permisos registrados en la base de datos.">
                                            @if (Auth::user()->hasPermission('permissions', 'create'))
                                                <x-slot:action>
                                                    <a href="{{ route('permissions.create') }}"
                                                        class="inline-flex items-center rounded-md bg-primary px-5 py-2.5 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment active:bg-primary-active">
                                                        Registrar el primer permiso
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

            @if (method_exists($permissions, 'links') && $permissions->hasPages())
                <x-panel :padded="false" class="px-6 py-4">
                    {{ $permissions->links() }}
                </x-panel>
            @endif

        </div>
    </div>
</x-app-layout>
