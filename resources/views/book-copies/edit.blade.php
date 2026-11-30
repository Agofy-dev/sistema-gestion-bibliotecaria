<x-app-layout>
    <div class="min-h-screen bg-paper py-8 sm:py-10">
        <div class="mx-auto max-w-3xl space-y-6 px-4 sm:px-6 lg:px-8">

            <x-page-header
                eyebrow="Acervo y catálogo"
                title="Editar ejemplar"
                :description="'Actualice los datos del ejemplar '.$copy->barcode.'.'">
            </x-page-header>

            <x-panel>
                <form method="POST" action="{{ route('book-copies.update', $copy) }}" class="space-y-6">
                    @csrf
                    @method('PUT')

                    <div class="space-y-4">
                        <div>
                            <x-input-label for="book_id" value="Obra *" />
                            <select id="book_id" name="book_id" required
                                class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee"
                                aria-describedby="book_id-error" aria-invalid="{{ $errors->has('book_id') ? 'true' : 'false' }}">
                                <option value="">Seleccione una obra</option>
                                @foreach ($books as $book)
                                    <option value="{{ $book->id }}" @selected(old('book_id', $copy->book_id) == $book->id)>
                                        {{ $book->title }} {{ $book->isbn ? '('.$book->isbn.')' : '' }}
                                    </option>
                                @endforeach
                            </select>
                            <div id="book_id-error">
                                <x-input-error :messages="$errors->get('book_id')" class="mt-2" />
                            </div>
                        </div>

                        <div>
                            <x-input-label for="donation_id" value="Donación de procedencia" />
                            <select id="donation_id" name="donation_id"
                                class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee"
                                aria-describedby="donation_id-help donation_id-error" aria-invalid="{{ $errors->has('donation_id') ? 'true' : 'false' }}">
                                <option value="">Sin donación asociada</option>
                                @foreach ($donations as $donation)
                                    <option value="{{ $donation->id }}" @selected(old('donation_id', $copy->donation_id) == $donation->id)>
                                        #{{ $donation->id }} · {{ $donation->donor?->name ?? '—' }} · {{ $donation->received_at?->format('d/m/Y') }}
                                    </option>
                                @endforeach
                            </select>
                            <p id="donation_id-help" class="mt-1 text-xs text-muted">
                                Solo se listan donaciones bibliográficas aceptadas (RF-12).
                            </p>
                            <div id="donation_id-error">
                                <x-input-error :messages="$errors->get('donation_id')" class="mt-2" />
                            </div>
                        </div>

                        <div>
                            <x-input-label for="barcode" value="Código de barras *" />
                            <x-text-input id="barcode" name="barcode" type="text" value="{{ old('barcode', $copy->barcode) }}" class="mt-1 block w-full" required
                                aria-describedby="barcode-error" aria-invalid="{{ $errors->has('barcode') ? 'true' : 'false' }}" />
                            <div id="barcode-error">
                                <x-input-error :messages="$errors->get('barcode')" class="mt-2" />
                            </div>
                        </div>

                        <div>
                            <x-input-label for="operational_status" value="Estado operativo *" />
                            <select id="operational_status" name="operational_status" required
                                class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee"
                                aria-describedby="operational_status-error" aria-invalid="{{ $errors->has('operational_status') ? 'true' : 'false' }}">
                                @foreach ([\App\Models\BookCopy::STATUS_ACTIVO, \App\Models\BookCopy::STATUS_PERDIDO, \App\Models\BookCopy::STATUS_DE_BAJA] as $status)
                                    <option value="{{ $status }}" @selected(old('operational_status', $copy->operational_status) === $status)>
                                        {{ $status }}
                                    </option>
                                @endforeach
                            </select>
                            <div id="operational_status-error">
                                <x-input-error :messages="$errors->get('operational_status')" class="mt-2" />
                            </div>
                        </div>

                        <label for="is_restricted" class="flex items-start gap-3 rounded-md border border-line bg-surface-muted/60 p-4">
                            <input id="is_restricted" name="is_restricted" type="checkbox" value="1"
                                class="mt-0.5 rounded border-line-strong text-coffee focus:ring-coffee"
                                @checked(old('is_restricted', $copy->is_restricted))>
                            <span>
                                <span class="block text-sm font-semibold text-ink">Ejemplar restringido</span>
                                <span class="block text-xs text-muted">Patrimonial: solo el Director puede operarlo.</span>
                            </span>
                        </label>
                    </div>

                    <div class="flex items-center justify-end gap-4 border-t border-line pt-4">
                        <a href="{{ route('book-copies.index') }}"
                            class="inline-flex items-center rounded-md border border-line-strong bg-parchment px-4 py-2 text-xs font-bold uppercase tracking-wider text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-surface-muted hover:text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment">
                            Cancelar
                        </a>

                        <button type="submit"
                            class="inline-flex items-center rounded-md bg-primary px-5 py-2.5 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment active:bg-primary-active">
                            Actualizar ejemplar
                        </button>
                    </div>
                </form>
            </x-panel>

        </div>
    </div>
</x-app-layout>
