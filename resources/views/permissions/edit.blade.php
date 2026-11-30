<x-app-layout>
    <div class="min-h-screen bg-paper py-8 sm:py-10">
        <div class="mx-auto max-w-3xl space-y-6 px-4 sm:px-6 lg:px-8">

            <x-page-header
                eyebrow="Administración"
                title="Editar Permiso: {{ $permission->name }}"
                description="Modifique los datos del permiso registrado.">
                <x-slot:breadcrumb>
                    <a href="{{ route('permissions.index') }}"
                        class="inline-flex items-center gap-1.5 text-muted transition-colors duration-150 hover:text-coffee">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                        </svg>
                        Volver a la gestión de permisos
                    </a>
                </x-slot:breadcrumb>
            </x-page-header>

            <x-panel :padded="false" class="p-6 sm:p-8">
                <form method="POST" action="{{ route('permissions.update', $permission) }}" class="space-y-6">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="name" class="block text-xs font-bold uppercase tracking-wider text-coffee">Nombre *</label>
                        <x-text-input id="name" name="name" type="text" value="{{ old('name', $permission->name) }}" class="mt-1 block w-full" required autofocus
                            :aria-describedby="$errors->has('name') ? 'name-error' : null"
                            aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}" />
                        <x-input-error :messages="$errors->get('name')" name="name" class="mt-2" />
                    </div>

                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                        <div>
                            <label for="module" class="block text-xs font-bold uppercase tracking-wider text-coffee">Módulo *</label>
                            <x-text-input id="module" name="module" type="text" value="{{ old('module', $permission->module) }}" class="mt-1 block w-full" required
                                :aria-describedby="$errors->has('module') ? 'module-help module-error' : 'module-help'"
                                aria-invalid="{{ $errors->has('module') ? 'true' : 'false' }}" />
                            <p id="module-help" class="mt-1 text-xs text-muted">Nombre del módulo al que corresponde este permiso. Ejemplo: <code>books</code>, <code>authors</code>.</p>
                            <x-input-error :messages="$errors->get('module')" name="module" class="mt-2" />
                        </div>

                        <div>
                            <label for="action" class="block text-xs font-bold uppercase tracking-wider text-coffee">Acción *</label>
                            <select id="action" name="action" required
                                @if ($errors->has('action')) aria-describedby="action-error" @endif
                                aria-invalid="{{ $errors->has('action') ? 'true' : 'false' }}"
                                class="mt-1 block w-full rounded-md border-line-strong bg-parchment text-sm text-ink shadow-sm focus:border-coffee focus:ring-coffee">
                                <option value="create" {{ old('action', $permission->action) == 'create' ? 'selected' : '' }}>Crear (create)</option>
                                <option value="read" {{ old('action', $permission->action) == 'read' ? 'selected' : '' }}>Leer (read)</option>
                                <option value="update" {{ old('action', $permission->action) == 'update' ? 'selected' : '' }}>Actualizar (update)</option>
                                <option value="delete" {{ old('action', $permission->action) == 'delete' ? 'selected' : '' }}>Eliminar (delete)</option>
                            </select>
                            <x-input-error :messages="$errors->get('action')" name="action" class="mt-2" />
                        </div>
                    </div>

                    {{-- Nota informativa --}}
                    <div class="rounded-md border border-line bg-guest-parchment p-4">
                        <div class="flex items-start gap-3">
                            <svg class="mt-0.5 h-5 w-5 shrink-0 text-coffee" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <div class="text-xs text-muted">
                                <p class="font-semibold text-ink">Nota importante</p>
                                <p class="mt-1">Modificar este permiso actualizará su definición. Los roles que ya lo tengan asignado seguirán teniéndolo.</p>
                            </div>
                        </div>
                    </div>

                    {{-- Botones --}}
                    <div class="flex flex-wrap items-center justify-end gap-4 border-t border-line pt-4">
                        <a href="{{ route('permissions.index') }}"
                            class="inline-flex items-center rounded-md border border-line-strong bg-parchment px-4 py-2 text-xs font-bold uppercase tracking-wider text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-guest-parchment hover:text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment">
                            Cancelar
                        </a>

                        <button type="submit"
                            class="inline-flex items-center rounded-md bg-primary px-5 py-2.5 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment active:bg-primary-active">
                            Actualizar Permiso
                        </button>
                    </div>
                </form>
            </x-panel>

        </div>
    </div>
</x-app-layout>
