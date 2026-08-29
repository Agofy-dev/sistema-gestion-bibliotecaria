<x-app-layout>
    <div class="py-10 bg-[#f7f5f0] min-h-screen">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">

            <div class="bg-[#faf6ee] p-8 rounded-lg shadow-sm border border-[#e2dcce]">
                <div class="mb-6 border-b border-[#e2dcce] pb-4">
                    <h2 class="text-2xl font-bold text-[#373222] font-serif">
                        Editar Rol: {{ $role->name }}
                    </h2>
                    <p class="text-sm text-[#6b634b] mt-1">
                        Modifique los datos del rol y ajuste sus permisos.
                    </p>
                </div>

                <form method="POST" action="{{ route('roles.update', $role) }}" class="space-y-6">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label for="key" class="block text-xs font-bold uppercase tracking-wider text-[#4a432e]">Clave (Key) *</label>
                            <x-text-input id="key" name="key" type="text" value="{{ old('key', $role->key) }}" class="mt-1 block w-full" required autofocus />
                            <p class="text-xs text-[#7c735a] mt-1">Identificador interno del sistema. Ejemplo: <code>encargado_catalogo</code>. Sin espacios ni caracteres especiales.</p>
                            <x-input-error :messages="$errors->get('key')" class="mt-2" />
                        </div>

                        <div>
                            <label for="name" class="block text-xs font-bold uppercase tracking-wider text-[#4a432e]">Nombre *</label>
                            <x-text-input id="name" name="name" type="text" value="{{ old('name', $role->name) }}" class="mt-1 block w-full" required />
                            <x-input-error :messages="$errors->get('name')" class="mt-2" />
                        </div>

                        <div class="md:col-span-2">
                            <label for="description" class="block text-xs font-bold uppercase tracking-wider text-[#4a432e]">Descripción *</label>
                            <x-text-input id="description" name="description" type="text" value="{{ old('description', $role->description) }}" class="mt-1 block w-full" required />
                            <x-input-error :messages="$errors->get('description')" class="mt-2" />
                        </div>

                        <div>
                            <label for="status" class="block text-xs font-bold uppercase tracking-wider text-[#4a432e]">Estado *</label>
                            <select id="status" name="status" required
                                class="mt-1 block w-full bg-[#fcfbfa] border-[#d1c9b8] rounded-md shadow-sm focus:border-[#5c3e21] focus:ring-[#5c3e21] text-[#373222] text-sm">
                                <option value="1" {{ old('status', $role->status) ? 'selected' : '' }}>Activo</option>
                                <option value="0" {{ old('status', $role->status) ? '' : 'selected' }}>Inactivo</option>
                            </select>
                            <x-input-error :messages="$errors->get('status')" class="mt-2" />
                        </div>
                    </div>

                    <!-- Permisos -->
                    <div class="border-t border-[#e2dcce] pt-6" x-data="{ selectedCount: {{ $role->permissions->count() }}, updateCount() { this.selectedCount = document.querySelectorAll('input[name=\"permissions\"]:checked').length; } }">
                        <div class="flex items-center justify-between mb-1">
                            <h3 class="text-base font-bold text-[#373222]">Permisos del Rol</h3>
                            <span class="text-xs font-semibold text-[#5c3e21] bg-[#f3edd9] px-3 py-1 rounded-full border border-[#e2dcce]" x-text="selectedCount + ' permiso(s) seleccionado(s)'"></span>
                        </div>
                        <p class="text-xs text-[#6b634b] mt-1 mb-4">Marque o desmarque los permisos de este rol. Use los toggles de módulo para seleccionar todos de una vez.</p>

                        @forelse ($permissions as $module => $modulePermissions)
                            <div class="mb-4">
                                <div class="flex items-center justify-between mb-2">
                                    <h4 class="text-xs font-bold uppercase tracking-wider text-[#5c3e21]">{{ $module }}</h4>
                                    <label class="flex items-center space-x-2 cursor-pointer">
                                        <input type="checkbox" 
                                            class="rounded border-[#d1c9b8] text-[#5c3e21] focus:ring-[#5c3e21]"
                                            onchange="
                                                const moduleCheckboxes = document.querySelectorAll('input[data-module=\'{{ $module }}\']');
                                                moduleCheckboxes.forEach(cb => { cb.checked = this.checked; });
                                                $el.closest('[x-data]').__x.$data.updateCount();
                                            ">
                                        <span class="text-xs text-[#7c735a] font-medium">Seleccionar todos</span>
                                    </label>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                    @foreach ($modulePermissions as $permission)
                                        <label class="flex items-center space-x-3 p-3 rounded-md border border-[#d1c9b8] bg-white hover:bg-[#f7f5f0] transition cursor-pointer">
                                            <input type="checkbox" name="permissions[]" value="{{ $permission->id }}"
                                                data-module="{{ $module }}"
                                                class="rounded border-[#d1c9b8] text-[#5c3e21] focus:ring-[#5c3e21]"
                                                {{ in_array($permission->id, old('permissions', $role->permissions->pluck('id')->all())) ? 'checked' : '' }}
                                                onchange="$el.closest('[x-data]').__x.$data.updateCount()">
                                            <span class="text-sm text-[#373222]">{{ $permission->name }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @empty
                            <p class="text-sm text-[#7c735a]">Aún no existen permisos registrados.</p>
                        @endforelse

                        <x-input-error :messages="$errors->get('permissions')" class="mt-2" />
                    </div>

                    <!-- Botones -->
                    <div class="flex items-center justify-end space-x-4 pt-4 border-t border-[#e2dcce]">
                        <a href="{{ route('roles.index') }}"
                            class="px-4 py-2 bg-[#e6e0d2] hover:bg-[#ded7c5] text-[#4a432e] font-semibold text-xs uppercase tracking-wider rounded-md border border-[#d1c9b8] transition">
                            Cancelar
                        </a>

                        <button type="submit"
                                class="px-5 py-2.5 bg-[#4a432e] hover:bg-[#373222] text-white font-semibold text-xs uppercase tracking-widest rounded-md shadow transition">
                            Actualizar Rol
                        </button>
                    </div>
                </form>
            </div>

        </div>
    </div>
</x-app-layout>