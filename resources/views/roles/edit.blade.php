<x-app-layout>
    <div class="min-h-screen bg-paper py-8 sm:py-10">
        <div class="mx-auto max-w-4xl space-y-6 px-4 sm:px-6 lg:px-8">

            <x-encabezado-pagina
                eyebrow="Administración"
                title="Editar rol: {{ $role->nombre }}"
                description="El nombre del rol es fijo. Puede ajustar su descripción y los permisos asignados.">
            </x-encabezado-pagina>

            <x-panel :padded="false" class="p-6 sm:p-8">
                <form method="POST" action="{{ route('roles.update', $role) }}" class="space-y-6">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="descripcion" class="block text-xs font-bold uppercase tracking-wider text-coffee">Descripción *</label>
                        <x-text-input id="descripcion" name="descripcion" type="text" value="{{ old('descripcion', $role->descripcion) }}" class="mt-1 block w-full" required
                            :aria-describedby="$errors->has('descripcion') ? 'description-error' : null"
                            aria-invalid="{{ $errors->has('descripcion') ? 'true' : 'false' }}" />
                        <x-input-error :messages="$errors->get('descripcion')" name="descripcion" class="mt-2" />
                    </div>

                    <div class="border-t border-line pt-6"
                        x-data="{
                            selectedCount: {{ count((array) old('permissions', $role->permissions->pluck('id')->all())) }},
                            updateCount() {
                                this.selectedCount = document.querySelectorAll('.permission-checkbox:checked').length;
                            }
                        }">
                        <div class="mb-1 flex flex-wrap items-center justify-between gap-2">
                            <h2 class="text-base font-bold text-ink">Permisos del rol</h2>
                            <span class="rounded-full border border-line bg-surface-muted px-3 py-1 text-xs font-semibold text-coffee"
                                aria-live="polite"
                                x-text="selectedCount + ' permiso(s) seleccionado(s)'"></span>
                        </div>
                        <p class="mb-4 mt-1 text-xs text-muted">Marque o desmarque los permisos de este rol.</p>

                        @forelse ($permissions as $group => $groupPermissions)
                            <div class="permission-module mb-4">
                                <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                                    <h3 class="text-xs font-bold uppercase tracking-wider text-coffee">{{ $group }}</h3>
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
                                    @foreach ($groupPermissions as $permission)
                                        <label class="flex cursor-pointer items-start gap-3 rounded-md border border-line-strong bg-paper p-3 transition hover:bg-surface-muted">
                                            <input type="checkbox" name="permissions[]" value="{{ $permission->id }}"
                                                class="permission-checkbox mt-0.5 rounded border-line-strong text-coffee focus:ring-coffee"
                                                {{ in_array($permission->id, old('permissions', $role->permissions->pluck('id')->all())) ? 'checked' : '' }}
                                                x-on:change="updateCount()">
                                            <span>
                                                <span class="block text-sm font-semibold text-ink">{{ $permission->label() }}</span>
                                                <span class="block text-xs text-muted">{{ $permission->descripcion }}</span>
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @empty
                            <p class="text-sm text-muted">Aún no existen permisos registrados.</p>
                        @endforelse

                        <x-input-error :messages="$errors->get('permissions')" name="permissions" class="mt-2" />
                    </div>

                    <div class="flex flex-wrap items-center justify-end gap-4 border-t border-line pt-4">
                        <a href="{{ route('roles.index') }}"
                            class="inline-flex items-center rounded-md border border-line-strong bg-parchment px-4 py-2 text-xs font-bold uppercase tracking-wider text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-surface-muted hover:text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment">
                            Cancelar
                        </a>

                        <button type="submit"
                            class="inline-flex items-center rounded-md bg-primary px-5 py-2.5 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment active:bg-primary-active">
                            Actualizar rol
                        </button>
                    </div>
                </form>
            </x-panel>

        </div>
    </div>
</x-app-layout>
