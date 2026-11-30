<x-app-layout>
    <div class="min-h-screen bg-paper py-8 sm:py-10">
        <div class="mx-auto max-w-5xl space-y-6 px-4 sm:px-6 lg:px-8">

            @if ($errors->any())
                <x-alert type="error" :message="$errors->first()" />
            @endif

            <x-page-header
                eyebrow="Circulación"
                title="Registrar lectura"
                description="Seleccione al lector y el ejemplar que consultará en sala. Una lectura solo puede tener un ejemplar y un lector a la vez.">
                <x-slot name="actions">
                    <a href="{{ route('readings.index') }}"
                       class="inline-flex items-center rounded-md border border-line-strong bg-parchment px-4 py-2 text-xs font-bold uppercase tracking-wider text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-surface-muted hover:text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">
                        Volver al listado
                    </a>
                </x-slot>
            </x-page-header>

            <x-panel
                title="Buscar lector y ejemplar"
                description="La búsqueda filtra los lectores activos y los ejemplares disponibles (máximo 50 coincidencias).">
                <form action="{{ route('readings.create') }}" method="GET" class="space-y-3">
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <x-input-label for="reader_search" value="Lector (nombre o cédula)" />
                            <x-text-input id="reader_search" name="reader_search" type="text"
                                :value="$readerSearch" class="mt-1 block w-full"
                                placeholder="Ej. Pérez o V-12345678" />
                        </div>
                        <div>
                            <x-input-label for="copy_search" value="Ejemplar (título, ISBN o código)" />
                            <x-text-input id="copy_search" name="copy_search" type="text"
                                :value="$copySearch" class="mt-1 block w-full"
                                placeholder="Ej. Cien años o 978-..." />
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <button type="submit"
                                class="inline-flex items-center justify-center rounded-md bg-primary px-4 py-2 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 active:bg-primary-active">
                            Buscar
                        </button>
                        @if ($readerSearch !== '' || $copySearch !== '')
                            <a href="{{ route('readings.create') }}"
                               class="inline-flex items-center justify-center rounded-md border border-line-strong bg-parchment px-4 py-2 text-xs font-bold uppercase tracking-widest text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-surface-muted focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">
                                Limpiar
                            </a>
                        @endif
                    </div>
                </form>
            </x-panel>

            @if ($readers->isEmpty() || $copies->isEmpty())
                <x-panel>
                    <x-empty-state
                        title="{{ $readers->isEmpty() ? 'Sin lectores disponibles' : 'Sin ejemplares disponibles' }}"
                        description="{{ $readers->isEmpty()
                            ? 'No hay cuentas activas que coincidan con la búsqueda. Registre o habilite al lector antes de continuar.'
                            : 'No hay ejemplares disponibles que coincidan con la búsqueda. Verifique el estado operativo o finalice la lectura en curso.' }}">
                    </x-empty-state>
                </x-panel>
            @else
                <x-panel title="Datos de la lectura">
                    <form method="POST" action="{{ route('readings.store') }}" class="space-y-6">
                        @csrf

                        <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                            <div>
                                <x-input-label for="reader_user_id" value="Lector *" />
                                <select id="reader_user_id" name="reader_user_id" required
                                    class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee"
                                    aria-describedby="reader_user_id-error" aria-invalid="{{ $errors->has('reader_user_id') ? 'true' : 'false' }}">
                                    <option value="">Seleccione un lector</option>
                                    @foreach ($readers as $reader)
                                        @php($restricted = in_array($reader->id, $restrictedReaderIds ?? [], true))
                                        <option value="{{ $reader->id }}" @selected(old('reader_user_id') == $reader->id) @disabled($restricted)>
                                            {{ $reader->full_name }} — {{ $reader->identification_number }}{{ $restricted ? ' · RESTRINGIDO por sanción' : '' }}
                                        </option>
                                    @endforeach
                                </select>
                                @if (! empty($restrictedReaderIds))
                                    <p class="mt-2 text-xs font-semibold text-danger">
                                        Los lectores marcados como RESTRINGIDO tienen una sanción vigente que les retira la lectura en sala (RF-20).
                                    </p>
                                @endif
                                <div id="reader_user_id-error">
                                    <x-input-error :messages="$errors->get('reader_user_id')" class="mt-2" />
                                </div>
                            </div>

                            <div>
                                <x-input-label for="book_copy_id" value="Ejemplar *" />
                                <select id="book_copy_id" name="book_copy_id" required
                                    class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee"
                                    aria-describedby="book_copy_id-error" aria-invalid="{{ $errors->has('book_copy_id') ? 'true' : 'false' }}">
                                    <option value="">Seleccione un ejemplar</option>
                                    @foreach ($copies as $copy)
                                        <option value="{{ $copy->id }}" @selected(old('book_copy_id') == $copy->id)>
                                            {{ $copy->book?->title ?? 'Obra eliminada' }} — {{ $copy->barcode }}{{ $copy->is_restricted ? ' (restringido)' : '' }}
                                        </option>
                                    @endforeach
                                </select>
                                <div id="book_copy_id-error">
                                    <x-input-error :messages="$errors->get('book_copy_id')" class="mt-2" />
                                </div>
                            </div>
                        </div>

                        <p class="rounded-md border border-warning-line bg-warning-soft px-4 py-3 text-xs font-semibold text-warning">
                            Los ejemplares restringidos o patrimoniales solo pueden ser registrados por el Director (RN-06).
                        </p>

                        <div class="flex flex-wrap items-center justify-end gap-2 border-t border-line pt-4">
                            <a href="{{ route('readings.index') }}"
                               class="inline-flex items-center justify-center rounded-md border border-line-strong bg-parchment px-4 py-2 text-xs font-bold uppercase tracking-widest text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-surface-muted focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">
                                Cancelar
                            </a>
                            <button type="submit"
                                    class="inline-flex items-center justify-center gap-2 rounded-md bg-primary px-4 py-2.5 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 active:bg-primary-active">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                </svg>
                                Registrar lectura
                            </button>
                        </div>
                    </form>
                </x-panel>
            @endif
        </div>
    </div>
</x-app-layout>
