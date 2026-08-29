<x-app-layout>
    <div class="py-10 bg-[#f7f5f0] min-h-screen">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">

            <div class="bg-[#faf6ee] p-8 rounded-lg shadow-sm border border-[#e2dcce]">
                <div class="mb-6 border-b border-[#e2dcce] pb-4">
                    <h2 class="text-2xl font-bold text-[#373222] font-serif">
                        Editar Permiso: {{ $permission->name }}
                    </h2>
                    <p class="text-sm text-[#6b634b] mt-1">
                        Modifique los datos del permiso registrado.
                    </p>
                </div>

                <form method="POST" action="{{ route('permissions.update', $permission) }}" class="space-y-6">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="name" class="block text-xs font-bold uppercase tracking-wider text-[#4a432e]">Nombre *</label>
                        <x-text-input id="name" name="name" type="text" value="{{ old('name', $permission->name) }}" class="mt-1 block w-full" required autofocus />
                        <x-input-error :messages="$errors->get('name')" class="mt-2" />
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label for="module" class="block text-xs font-bold uppercase tracking-wider text-[#4a432e]">Módulo *</label>
                            <x-text-input id="module" name="module" type="text" value="{{ old('module', $permission->module) }}" class="mt-1 block w-full" required />
                            <p class="text-xs text-[#7c735a] mt-1">Nombre del módulo al que corresponde este permiso. Ejemplo: <code>books</code>, <code>authors</code>.</p>
                            <x-input-error :messages="$errors->get('module')" class="mt-2" />
                        </div>

                        <div>
                            <label for="action" class="block text-xs font-bold uppercase tracking-wider text-[#4a432e]">Acción *</label>
                            <select id="action" name="action" required
                                class="mt-1 block w-full bg-[#fcfbfa] border-[#d1c9b8] rounded-md shadow-sm focus:border-[#5c3e21] focus:ring-[#5c3e21] text-[#373222] text-sm">
                                <option value="create" {{ old('action', $permission->action) == 'create' ? 'selected' : '' }}>Crear (create)</option>
                                <option value="read" {{ old('action', $permission->action) == 'read' ? 'selected' : '' }}>Leer (read)</option>
                                <option value="update" {{ old('action', $permission->action) == 'update' ? 'selected' : '' }}>Actualizar (update)</option>
                                <option value="delete" {{ old('action', $permission->action) == 'delete' ? 'selected' : '' }}>Eliminar (delete)</option>
                            </select>
                            <x-input-error :messages="$errors->get('action')" class="mt-2" />
                        </div>
                    </div>

                    <!-- Info Banner -->
                    <div class="p-4 bg-[#f0ebe1] rounded-md border border-[#e2dcce]">
                        <div class="flex items-start space-x-3">
                            <svg class="w-5 h-5 text-[#5c3e21] mt-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                            <div class="text-xs text-[#6b634b]">
                                <p class="font-semibold text-[#4a432e]">Nota importante</p>
                                <p class="mt-1">Modificar este permiso actualizará su definición. Los roles que ya lo tengan asignado seguirán teniéndolo.</p>
                            </div>
                        </div>
                    </div>

                    <!-- Botones -->
                    <div class="flex items-center justify-end space-x-4 pt-4 border-t border-[#e2dcce]">
                        <a href="{{ route('permissions.index') }}"
                            class="px-4 py-2 bg-[#e6e0d2] hover:bg-[#ded7c5] text-[#4a432e] font-semibold text-xs uppercase tracking-wider rounded-md border border-[#d1c9b8] transition">
                            Cancelar
                        </a>

                        <button type="submit"
                                class="px-5 py-2.5 bg-[#4a432e] hover:bg-[#373222] text-white font-semibold text-xs uppercase tracking-widest rounded-md shadow transition">
                            Actualizar Permiso
                        </button>
                    </div>
                </form>
            </div>

        </div>
    </div>
</x-app-layout>