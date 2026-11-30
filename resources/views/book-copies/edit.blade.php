<x-app-layout>
    <div class="min-h-screen bg-paper py-8 sm:py-10">
        <div class="mx-auto max-w-4xl space-y-6 px-4 sm:px-6 lg:px-8">

            <x-page-header
                eyebrow="Acervo y catálogo"
                title="Editar Ejemplar: {{ $copy->barcode }}"
                description="Modifique los datos de un ejemplar físico.">
                <x-slot name="breadcrumb">
                    <a href="{{ route('book-copies.index') }}" class="transition-colors duration-150 hover:text-coffee focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">Ejemplares</a>
                    <span aria-hidden="true"> / </span>
                    <a href="{{ route('book-copies.show', $copy) }}" class="transition-colors duration-150 hover:text-coffee focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">#{{ $copy->id }}</a>
                    <span aria-hidden="true"> / </span>
                    <span class="text-coffee">Editar</span>
                </x-slot>
            </x-page-header>

            <x-panel>
                <form method="POST" action="{{ route('book-copies.update', $copy) }}" class="space-y-6">
                    @csrf
                    @method('PUT')
                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                        <div>
                            <x-input-label for="book_id" value="Libro *" />
                            <select id="book_id" name="book_id" required
                                    class="mt-1 block w-full rounded-md border-line-strong bg-parchment text-sm text-ink shadow-sm focus:border-coffee focus:ring-coffee">
                                <option value="">Seleccione un libro</option>
                                @foreach ($books as $book)
                                    <option value="{{ $book->id }}" @selected(old('book_id', $copy->book_id) == $book->id)>{{ $book->titulo }} ({{ $book->isbn }})</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('book_id')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="book_case_id" value="Estante *" />
                            <select id="book_case_id" name="book_case_id" required
                                    class="mt-1 block w-full rounded-md border-line-strong bg-parchment text-sm text-ink shadow-sm focus:border-coffee focus:ring-coffee">
                                <option value="">Seleccione un estante</option>
                                @foreach ($cases as $case)
                                    <option value="{{ $case->id }}" @selected(old('book_case_id', $copy->book_case_id) == $case->id)>{{ $case->name }} ({{ $case->code }})</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('book_case_id')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="cota" value="Cota *" />
                            <x-text-input id="cota" name="cota" type="text" value="{{ old('cota', $copy->cota) }}" class="mt-1 block w-full" required />
                            <x-input-error :messages="$errors->get('cota')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="barcode" value="Código de barras *" />
                            <x-text-input id="barcode" name="barcode" type="text" value="{{ old('barcode', $copy->barcode) }}" class="mt-1 block w-full" required />
                            <x-input-error :messages="$errors->get('barcode')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="shelf_level" value="Nivel de estante *" />
                            <x-text-input id="shelf_level" name="shelf_level" type="text" value="{{ old('shelf_level', $copy->shelf_level) }}" class="mt-1 block w-full" required />
                            <x-input-error :messages="$errors->get('shelf_level')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="condition" value="Condición *" />
                            <select id="condition" name="condition" required
                                    class="mt-1 block w-full rounded-md border-line-strong bg-parchment text-sm text-ink shadow-sm focus:border-coffee focus:ring-coffee">
                                <option value="">Seleccione</option>
                                <option value="nuevo" @selected(old('condition', $copy->condition) == 'nuevo')>Nuevo</option>
                                <option value="bueno" @selected(old('condition', $copy->condition) == 'bueno')>Bueno</option>
                                <option value="regular" @selected(old('condition', $copy->condition) == 'regular')>Regular</option>
                                <option value="deteriorado" @selected(old('condition', $copy->condition) == 'deteriorado')>Deteriorado</option>
                            </select>
                            <x-input-error :messages="$errors->get('condition')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="status" value="Estado *" />
                            <select id="status" name="status" required
                                    class="mt-1 block w-full rounded-md border-line-strong bg-parchment text-sm text-ink shadow-sm focus:border-coffee focus:ring-coffee">
                                <option value="1" @selected(old('status', $copy->status ? '1' : '0') == '1')>Disponible</option>
                                <option value="0" @selected(old('status') == '0')>No disponible</option>
                            </select>
                            <x-input-error :messages="$errors->get('status')" class="mt-2" />
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-3 border-t border-line pt-4">
                        <a href="{{ route('book-copies.index') }}"
                           class="inline-flex items-center justify-center rounded-md border border-line-strong bg-parchment px-5 py-2.5 text-xs font-bold uppercase tracking-widest text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-guest-parchment focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">
                            Cancelar
                        </a>
                        <button type="submit"
                                class="inline-flex items-center justify-center rounded-md bg-primary px-5 py-2.5 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 active:bg-primary-active">
                            Actualizar Ejemplar
                        </button>
                    </div>
                </form>
            </x-panel>

        </div>
    </div>
</x-app-layout>
