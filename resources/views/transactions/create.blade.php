<x-app-layout>
    <div class="min-h-screen bg-paper py-8 sm:py-10">
        <div class="mx-auto max-w-4xl space-y-6 px-4 sm:px-6 lg:px-8">

            <x-page-header
                eyebrow="Circulación"
                title="Registrar Transacción"
                description="Complete los campos requeridos para registrar una nueva transacción de circulación.">
                <x-slot:breadcrumb>
                    <a href="{{ route('transactions.index') }}" class="transition hover:text-coffee">Transacciones</a>
                    <span aria-hidden="true"> / </span>
                    <span>Registrar</span>
                </x-slot:breadcrumb>
            </x-page-header>

            <x-panel :padded="false" class="p-6 sm:p-8">
                <form method="POST" action="{{ route('transactions.store') }}" class="space-y-6" x-data="{ type: '{{ old('type', 'prestamo') }}' }">
                    @csrf

                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                        <div>
                            <label for="type" class="block text-xs font-bold uppercase tracking-wider text-coffee">Tipo *</label>
                            <select id="type" name="type" x-model="type" required
                                class="mt-1 block w-full rounded-md border-line-strong bg-parchment text-sm text-ink shadow-sm focus:border-coffee focus:ring-coffee">
                                <option value="prestamo" {{ old('type', 'prestamo') == 'prestamo' ? 'selected' : '' }}>Préstamo</option>
                                <option value="reserva" {{ old('type') == 'reserva' ? 'selected' : '' }}>Reserva</option>
                                <option value="donacion" {{ old('type') == 'donacion' ? 'selected' : '' }}>Donación</option>
                            </select>
                            <x-input-error :messages="$errors->get('type')" class="mt-2" />
                        </div>

                        <div>
                            <label for="user_id" class="block text-xs font-bold uppercase tracking-wider text-coffee">Usuario *</label>
                            <select id="user_id" name="user_id" required
                                class="mt-1 block w-full rounded-md border-line-strong bg-parchment text-sm text-ink shadow-sm focus:border-coffee focus:ring-coffee">
                                <option value="">Seleccione un usuario</option>
                                @foreach ($users as $user)
                                    <option value="{{ $user->id }}" {{ old('user_id') == $user->id ? 'selected' : '' }}>
                                        {{ $user->name }} — {{ $user->email }}
                                    </option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('user_id')" class="mt-2" />
                        </div>

                        <div x-show="type === 'prestamo'" x-cloak>
                            <label for="reading_desk" class="block text-xs font-bold uppercase tracking-wider text-coffee">Mesa de lectura *</label>
                            <x-text-input id="reading_desk" name="reading_desk" type="text" value="{{ old('reading_desk') }}" class="mt-1 block w-full" />
                            <p class="mt-1 text-xs text-muted">Obligatoria para préstamos en sala.</p>
                            <x-input-error :messages="$errors->get('reading_desk')" class="mt-2" />
                        </div>

                        <div x-show="type === 'donacion'" x-cloak>
                            <label for="donor_id" class="block text-xs font-bold uppercase tracking-wider text-coffee">Donante *</label>
                            <select id="donor_id" name="donor_id"
                                class="mt-1 block w-full rounded-md border-line-strong bg-parchment text-sm text-ink shadow-sm focus:border-coffee focus:ring-coffee">
                                <option value="">Seleccione un donante</option>
                                @foreach ($donors as $donor)
                                    <option value="{{ $donor->id }}" {{ old('donor_id') == $donor->id ? 'selected' : '' }}>
                                        {{ $donor->name }}
                                    </option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('donor_id')" class="mt-2" />
                        </div>

                        <div>
                            <label for="transaction_date" class="block text-xs font-bold uppercase tracking-wider text-coffee">Fecha de transacción *</label>
                            <x-text-input id="transaction_date" name="transaction_date" type="date" value="{{ old('transaction_date', now()->format('Y-m-d')) }}" class="mt-1 block w-full" required />
                            <x-input-error :messages="$errors->get('transaction_date')" class="mt-2" />
                        </div>

                        <div>
                            <label for="due_date" class="block text-xs font-bold uppercase tracking-wider text-coffee">Fecha de vencimiento</label>
                            <x-text-input id="due_date" name="due_date" type="date" value="{{ old('due_date') }}" class="mt-1 block w-full" />
                            <x-input-error :messages="$errors->get('due_date')" class="mt-2" />
                        </div>
                    </div>

                    <!-- Ejemplares -->
                    <div class="border-t border-line pt-6">
                        <h2 class="mb-3 text-sm font-bold uppercase tracking-wider text-primary">Ejemplares *</h2>
                        <div class="space-y-3" id="details-container">
                            <div class="grid grid-cols-1 gap-3">
                                @forelse ($copies as $copy)
                                    <label class="flex cursor-pointer items-center gap-3 rounded-md border border-line-strong bg-parchment p-3 transition hover:bg-guest-parchment">
                                        <input type="checkbox" name="details[{{ $loop->index }}][book_copy_id]" value="{{ $copy->id }}"
                                            {{ in_array($copy->id, old('details', []) ? array_column(old('details'), 'book_copy_id') : []) ? 'checked' : '' }}
                                            class="rounded border-line-strong text-coffee focus:ring-coffee" />
                                        <span class="text-sm text-ink">
                                            <span class="font-semibold">{{ $copy->cota }}</span>
                                            <span class="text-muted"> / {{ $copy->barcode }}</span>
                                            <span class="text-muted"> — {{ $copy->book?->titulo ?? 'Sin título' }}</span>
                                            <span class="text-xs text-muted"> ({{ $copy->bookCase?->name ?? 'Sin estante' }})</span>
                                        </span>
                                    </label>
                                @empty
                                    <p class="text-sm text-muted">No hay ejemplares disponibles en este momento.</p>
                                @endforelse
                            </div>
                            <x-input-error :messages="$errors->get('details')" class="mt-2" />
                            <x-input-error :messages="$errors->get('details.*.book_copy_id')" class="mt-2" />
                        </div>
                    </div>

                    <!-- Botones -->
                    <div class="flex items-center justify-end space-x-4 border-t border-line pt-4">
                        <a href="{{ route('transactions.index') }}"
                            class="rounded-md border border-line-strong bg-guest-parchment px-4 py-2 text-xs font-semibold uppercase tracking-wider text-primary transition hover:bg-line focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">
                            Cancelar
                        </a>

                        <button type="submit"
                                class="inline-flex items-center rounded-md bg-primary px-5 py-2.5 text-xs font-semibold uppercase tracking-widest text-parchment shadow transition hover:bg-primary-hover active:bg-primary-active focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">
                            Registrar Transacción
                        </button>
                    </div>
                </form>
            </x-panel>

        </div>
    </div>
</x-app-layout>
