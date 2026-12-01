<x-app-layout>
    <div class="min-h-screen bg-paper py-8 sm:py-10">
        <div class="mx-auto max-w-4xl space-y-6 px-4 sm:px-6 lg:px-8">

            <x-page-header
                eyebrow="Circulación"
                title="Registrar incidencia"
                description="Documente el hecho y el lector involucrado. La sanción, si corresponde, se decide después.">
                <x-slot name="breadcrumb">
                    <a href="{{ route('incidents.index') }}" class="hover:text-coffee">← Volver a incidencias</a>
                </x-slot>
            </x-page-header>

            @if ($errors->any())
                <x-alert type="error" message="Revise los datos del formulario antes de continuar." />
            @endif

            <form action="{{ route('incidents.store') }}" method="POST" class="space-y-6">
                @csrf

                <x-panel title="Datos del hecho" description="El lector y la fecha son obligatorios.">
                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <x-input-label for="reader_user_id" value="Lector involucrado" />
                            <select id="reader_user_id" name="reader_user_id" required
                                class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee">
                                <option value="">Seleccione un lector…</option>
                                @foreach ($readers as $reader)
                                    <option value="{{ $reader->id }}" @selected(old('reader_user_id') == $reader->id)>
                                        {{ $reader->full_name }} — {{ $reader->identification_number }}
                                    </option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('reader_user_id')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="occurred_at" value="Fecha y hora del hecho" />
                            <input id="occurred_at" type="datetime-local" name="occurred_at"
                                   value="{{ old('occurred_at', now()->format('Y-m-d\TH:i')) }}" required
                                   class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee" />
                            <x-input-error :messages="$errors->get('occurred_at')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="description" value="Descripción del hecho" />
                            <textarea id="description" name="description" rows="4" required
                                class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee">{{ old('description') }}</textarea>
                            <x-input-error :messages="$errors->get('description')" class="mt-2" />
                        </div>

                        <div class="sm:col-span-2">
                            <x-input-label for="observations" value="Observaciones (opcional)" />
                            <textarea id="observations" name="observations" rows="3"
                                class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee">{{ old('observations') }}</textarea>
                            <x-input-error :messages="$errors->get('observations')" class="mt-2" />
                        </div>
                    </div>
                </x-panel>

                <x-panel title="Vínculo con la circulación (opcional)"
                         description="Si relaciona una lectura y un ejemplar, deben corresponder entre sí y pertenecer al lector indicado.">
                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <div>
                            <x-input-label for="reading_id" value="Lectura relacionada" />
                            <select id="reading_id" name="reading_id"
                                class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee">
                                <option value="">Sin lectura relacionada</option>
                                @foreach ($readings as $reading)
                                    <option value="{{ $reading->id }}" @selected(old('reading_id') == $reading->id)>
                                        #{{ $reading->id }} · {{ $reading->reader?->full_name ?? 'Lector' }} ·
                                        {{ $reading->bookCopy?->book?->title ?? 'Ejemplar' }}
                                        ({{ $reading->started_at?->format('d/m/Y') }})
                                    </option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('reading_id')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="book_copy_id" value="Ejemplar afectado" />
                            <select id="book_copy_id" name="book_copy_id"
                                class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee">
                                <option value="">Sin ejemplar específico</option>
                                @foreach ($copies as $copy)
                                    <option value="{{ $copy->id }}" @selected(old('book_copy_id') == $copy->id)>
                                        {{ $copy->book?->title ?? 'Ejemplar' }} — {{ $copy->barcode }}
                                    </option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('book_copy_id')" class="mt-2" />
                        </div>
                    </div>
                </x-panel>

                <div class="flex flex-wrap items-center justify-end gap-3">
                    <a href="{{ route('incidents.index') }}"
                       class="inline-flex items-center justify-center rounded-md border border-line-strong bg-parchment px-4 py-2.5 text-xs font-bold uppercase tracking-widest text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-surface-muted">
                        Cancelar
                    </a>
                    <button type="submit"
                            class="inline-flex items-center justify-center rounded-md bg-primary px-4 py-2.5 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 active:bg-primary-active">
                        Registrar incidencia
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
