<x-app-layout>
    <div class="py-10 bg-[#f7f5f0] min-h-screen">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-[#faf6ee] p-8 rounded-lg shadow-sm border border-[#e2dcce]">
                <div class="mb-6 border-b border-[#e2dcce] pb-4">
                    <h2 class="text-2xl font-bold text-[#373222] font-serif">Editar Ejemplar: {{ $copy->barcode }}</h2>
                    <p class="text-sm text-[#6b634b] mt-1">Modifique los datos del un ejemplar físico.</p>
                </div>
                <form method="POST" action="{{ route('book-copies.update', $copy) }}" class="space-y-6">
                    @csrf
                    @method('PUT')
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label for="book_id" class="block text-xs font-bold uppercase tracking-wider text-[#4a432e]">Libro *</label>
                            <select id="book_id" name="book_id" required class="mt-1 block w-full bg-[#fcfbfa] border-[#d1c9b8] rounded-md shadow-sm focus:border-[#5c3e21] focus:ring-[#5c3e21] text-[#373222] text-sm">
                                <option value="">Seleccione un libro</option>
                                @foreach ($books as $book)
                                    <option value="{{ $book->id }}" {{ old('book_id', $copy->book_id) == $book->id ? 'selected' : '' }}>{{ $book->titulo }} ({{ $book->isbn }})</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('book_id')" class="mt-2" />
                        </div>
                        <div>
                            <label for="book_case_id" class="block text-xs font-bold uppercase tracking-wider text-[#4a432e]">Estante *</label>
                            <select id="book_case_id" name="book_case_id" required class="mt-1 block w-full bg-[#fcfbfa] border-[#d1c9b8] rounded-md shadow-sm focus:border-[#5c3e21] focus:ring-[#5c3e21] text-[#373222] text-sm">
                                <option value="">Seleccione un estante</option>
                                @foreach ($cases as $case)
                                    <option value="{{ $case->id }}" {{ old('book_case_id', $copy->book_case_id) == $case->id ? 'selected' : '' }}>{{ $case->name }} ({{ $case->code }})</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('book_case_id')" class="mt-2" />
                        </div>
                        <div>
                            <label for="cota" class="block text-xs font-bold uppercase tracking-wider text-[#4a432e]">Cota *</label>
                            <x-text-input id="cota" name="cota" type="text" value="{{ old('cota', $copy->cota) }}" class="mt-1 block w-full" required />
                            <x-input-error :messages="$errors->get('cota')" class="mt-2" />
                        </div>
                        <div>
                            <label for="barcode" class="block text-xs font-bold uppercase tracking-wider text-[#4a432e]">Código de barras *</label>
                            <x-text-input id="barcode" name="barcode" type="text" value="{{ old('barcode', $copy->barcode) }}" class="mt-1 block w-full" required />
                            <x-input-error :messages="$errors->get('barcode')" class="mt-2" />
                        </div>
                        <div>
                            <label for="shelf_level" class="block text-xs font-bold uppercase tracking-wider text-[#4a432e]">Nivel de estante *</label>
                            <x-text-input id="shelf_level" name="shelf_level" type="text" value="{{ old('shelf_level', $copy->shelf_level) }}" class="mt-1 block w-full" required />
                            <x-input-error :messages="$errors->get('shelf_level')" class="mt-2" />
                        </div>
                        <div>
                            <label for="condition" class="block text-xs font-bold uppercase tracking-wider text-[#4a432e]">Condición *</label>
                            <select id="condition" name="condition" required class="mt-1 block w-full bg-[#fcfbfa] border-[#d1c9b8] rounded-md shadow-sm focus:border-[#5c3e21] focus:ring-[#5c3e21] text-[#373222] text-sm">
                                <option value="">Seleccione</option>
                                <option value="nuevo" {{ old('condition', $copy->condition) == 'nuevo' ? 'selected' : '' }}>Nuevo</option>
                                <option value="bueno" {{ old('condition', $copy->condition) == 'bueno' ? 'selected' : '' }}>Bueno</option>
                                <option value="regular" {{ old('condition', $copy->condition) == 'regular' ? 'selected' : '' }}>Regular</option>
                                <option value="deteriorado" {{ old('condition', $copy->condition) == 'deteriorado' ? 'selected' : '' }}>Deteriorado</option>
                            </select>
                            <x-input-error :messages="$errors->get('condition')" class="mt-2" />
                        </div>
                        <div>
                            <label for="status" class="block text-xs font-bold uppercase tracking-wider text-[#4a432e]">Estado *</label>
                            <select id="status" name="status" required class="mt-1 block w-full bg-[#fcfbfa] border-[#d1c9b8] rounded-md shadow-sm focus:border-[#5c3e21] focus:ring-[#5c3e21] text-[#373222] text-sm">
                                <option value="1" {{ old('status', $copy->status ? '1' : '0') == '1' ? 'selected' : '' }}>Disponible</option>
                                <option value="0" {{ old('status') == '0' ? 'selected' : '' }}>No disponible</option>
                            </select>
                            <x-input-error :messages="$errors->get('status')" class="mt-2" />
                        </div>
                    </div>
                    <div class="flex items-center justify-end space-x-4 pt-4 border-t border-[#e2dcce]">
                        <a href="{{ route('book-copies.index') }}" class="px-4 py-2 bg-[#e6e0d2] hover:bg-[#ded7c5] text-[#4a432e] font-semibold text-xs uppercase tracking-wider rounded-md border border-[#d1c9b8] transition">Cancelar</a>
                        <button type="submit" class="px-5 py-2.5 bg-[#4a432e] hover:bg-[#373222] text-white font-semibold text-xs uppercase tracking-widest rounded-md shadow transition">Actualizar Ejemplar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
