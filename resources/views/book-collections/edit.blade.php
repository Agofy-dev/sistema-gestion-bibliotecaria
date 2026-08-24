<x-app-layout>
    <div class="py-10 bg-[#f7f5f0] min-h-screen">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">

            <div class="bg-[#faf6ee] p-8 rounded-lg shadow-sm border border-[#e2dcce]">
                <div class="mb-6 border-b border-[#e2dcce] pb-4">
                    <h2 class="text-2xl font-bold text-[#373222] font-serif">
                        Editar Colección: {{ $collection->name }}
                    </h2>
                    <p class="text-sm text-[#6b634b] mt-1">
                        Modifique los datos de la colección bibliográfica registrada.
                    </p>
                </div>

                <form method="POST" action="{{ route('book-collections.update', $collection) }}" class="space-y-6">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label for="name" class="block text-xs font-bold uppercase tracking-wider text-[#4a432e]">Nombre *</label>
                            <x-text-input id="name" name="name" type="text" value="{{ old('name', $collection->name) }}" class="mt-1 block w-full" required autofocus />
                            <x-input-error :messages="$errors->get('name')" class="mt-2" />
                        </div>

                        <div>
                            <label for="code" class="block text-xs font-bold uppercase tracking-wider text-[#4a432e]">Código *</label>
                            <x-text-input id="code" name="code" type="text" value="{{ old('code', $collection->code) }}" class="mt-1 block w-full" required />
                            <x-input-error :messages="$errors->get('code')" class="mt-2" />
                        </div>

                        <div>
                            <label for="status" class="block text-xs font-bold uppercase tracking-wider text-[#4a432e]">Estado *</label>
                            <select id="status" name="status" required
                                class="mt-1 block w-full bg-[#fcfbfa] border-[#d1c9b8] rounded-md shadow-sm focus:border-[#5c3e21] focus:ring-[#5c3e21] text-[#373222] text-sm">
                                <option value="1" {{ old('status', $collection->status) ? 'selected' : '' }}>Activo</option>
                                <option value="0" {{ old('status', $collection->status) ? '' : 'selected' }}>Inactivo</option>
                            </select>
                            <x-input-error :messages="$errors->get('status')" class="mt-2" />
                        </div>
                    </div>

                    <!-- Botones -->
                    <div class="flex items-center justify-end space-x-4 pt-4 border-t border-[#e2dcce]">
                        <a href="{{ route('book-collections.index') }}"
                            class="px-4 py-2 bg-[#e6e0d2] hover:bg-[#ded7c5] text-[#4a432e] font-semibold text-xs uppercase tracking-wider rounded-md border border-[#d1c9b8] transition">
                            Cancelar
                        </a>

                        <button type="submit"
                                class="px-5 py-2.5 bg-[#4a432e] hover:bg-[#373222] text-white font-semibold text-xs uppercase tracking-widest rounded-md shadow transition">
                            Actualizar Colección
                        </button>
                    </div>
                </form>
            </div>

        </div>
    </div>
</x-app-layout>
