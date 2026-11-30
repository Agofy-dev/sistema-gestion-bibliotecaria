<x-app-layout>
    <div class="min-h-screen bg-paper py-8 sm:py-10">
        <div class="mx-auto max-w-4xl space-y-6 px-4 sm:px-6 lg:px-8">

            <x-page-header
                eyebrow="Administración"
                title="Editar Rol: {{ $role->name }}"
                description="Modifique los datos del rol y ajuste sus permisos.">
                <x-slot:breadcrumb>
                    <a href="{{ route('roles.index') }}"
                        class="inline-flex items-center gap-1.5 text-muted transition-colors duration-150 hover:text-coffee">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                        </svg>
                        Volver a la gestión de roles
                    </a>
                </x-slot:breadcrumb>
            </x-page-header>

            <x-panel :padded="false" class="p-6 sm:p-8">
                <form method="POST" action="{{ route('roles.update', $role) }}" class="space-y-6">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                        <div>
                            <label for="key" class="block text-xs font-bold uppercase tracking-wider text-coffee">Clave (Key) *</label>
                            <x-text-input id="key" name="key" type="text" value="{{ old('key', $role->key) }}" class="mt-1 block w-full" required autofocus
                                :aria-describedby="$errors->has('key') ? 'key-help key-error' : 'key-help'"
                                aria-invalid="{{ $errors->has('key') ? 'true' : 'false' }}" />
                            <p id="key-help" class="mt-1 text-xs text-muted">Identificador interno del sistema. Ejemplo: <code>encargado_catalogo</code>. Sin espacios ni caracteres especiales.</p>
                            <x-input-error :messages="$errors->get('key')" name="key" class="mt-2" />
                        </div>

                        <div>
                            <label for="name" class="block text-xs font-bold uppercase tracking-wider text-coffee">Nombre *</label>
                            <x-text-input id="name" name="name" type="text" value="{{ old('name', $role->name) }}" class="mt-1 block w-full" required
                                :aria-describedby="$errors->has('name') ? 'name-error' : null"
                                aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}" />
                            <x-input-error :messages="$errors->get('name')" name="name" class="mt-2" />
                        </div>

                        <div class="md:col-span-2">
                            <label for="description" class="block text-xs font-bold uppercase tracking-wider text-coffee">Descripción *</label>
                            <x-text-input id="description" name="description" type="text" value="{{ old('description', $role->description) }}" class="mt-1 block w-full" required
                                :aria-describedby="$errors->has('description') ? 'description-error' : null"
                                aria-invalid="{{ $errors->has('description') ? 'true' : 'false' }}" />
                            <x-input-error :messages="$errors->get('description')" name="description" class="mt-2" />
                        </div>

                        <div>
                            <label for="status" class="block text-xs font-bold uppercase tracking-wider text-coffee">Estado *</label>
                            <select id="status" name="status" required
                                @if ($errors->has('status')) aria-describedby="status-error" @endif
                                aria-invalid="{{ $errors->has('status') ? 'true' : 'false' }}"
                                class="mt-1 block w-full rounded-md border-line-strong bg-parchment text-sm text-ink shadow-sm focus:border-coffee focus:ring-coffee">
                                <option value="1" {{ old('status', $role->status) ? 'selected' : '' }}>Activo</option>
                                <option value="0" {{ old('status', $role->status) ? '' : 'selected' }}>Inactivo</option>
                            </select>
                            <x-input-error :messages="$errors->get('status')" name="status" class="mt-2" />
                        </div>
                    </div>

                    {{-- Permisos --}}
                    <div class="border-t border-line pt-6"
                        x-data="{
                            selectedCount: {{ count((array) old('permissions', $role->permissions->pluck('id')->all())) }},
                            updateCount() {
                                this.selectedCount = document.querySelectorAll('.permission-checkbox:checked').length;
                            }
                        }">
                        <div class="mb-1 flex flex-wrap items-center justify-between gap-2">
                            <h2 class="text-base font-bold text-ink">Permisos del Rol</h2>
                            <span class="rounded-full border border-line bg-guest-parchment px-3 py-1 text-xs font-semibold text-coffee"
                                aria-live="polite"
                                x-text="selectedCount + ' permiso(s) seleccionado(s)'"></span>
                        </div>
                        <p class="mb-4 mt-1 text-xs text-muted">Marque o desmarque los permisos de este rol. Use los toggles de módulo para seleccionar todos de una vez.</p>

                        @forelse ($permissions as $module => $modulePermissions)
                            <div class="permission-module mb-4">
                                <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                                    <h3 class="text-xs font-bold uppercase tracking-wider text-coffee">{{ $module }}</h3>
                                    <label class="flex cursor-pointer items-center gap-2">
                                        <input type="checkbox"
                                            class="rounded border-line-strong text-coffee focus:ring-coffee"
                                            x-on:change="
                                                const moduleCheckboxes = $el.closest('.permission-module').querySelectorAll('.permission-checkbox');
                                                moduleCheckboxes.forEach((checkbox) => { checkbox.checked = $event.target.checked; });
                                                updateCount();
                                            ">
                                        <span class="text-xs font-medium text-muted">Seleccionar todos</span>
                                    </label>
                                </div>
                                <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                    @foreach ($modulePermissions as $permission)
                                        <label class="flex cursor-pointer items-center gap-3 rounded-md border border-line-strong bg-paper p-3 transition hover:bg-guest-parchment">
                                            <input type="checkbox" name="permissions[]" value="{{ $permission->id }}"
                                                class="permission-checkbox rounded border-line-strong text-coffee focus:ring-coffee"
                                                {{ in_array($permission->id, old('permissions', $role->permissions->pluck('id')->all())) ? 'checked' : '' }}
                                                x-on:change="updateCount()">
                                            <span class="text-sm text-ink">{{ $permission->name }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @empty
                            <p class="text-sm text-muted">Aún no existen permisos registrados.</p>
                        @endforelse

                        <x-input-error :messages="$errors->get('permissions')" name="permissions" class="mt-2" />
                    </div>

                    {{-- Botones --}}
                    <div class="flex flex-wrap items-center justify-end gap-4 border-t border-line pt-4">
                        <a href="{{ route('roles.index') }}"
                            class="inline-flex items-center rounded-md border border-line-strong bg-parchment px-4 py-2 text-xs font-bold uppercase tracking-wider text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-guest-parchment hover:text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment">
                            Cancelar
                        </a>

                        <button type="submit"
                            class="inline-flex items-center rounded-md bg-primary px-5 py-2.5 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment active:bg-primary-active">
                            Actualizar Rol
                        </button>
                    </div>
                </form>
            </x-panel>

        </div>
    </div>
</x-app-layout>
