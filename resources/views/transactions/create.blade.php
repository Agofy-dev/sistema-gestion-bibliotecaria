<x-app-layout>
    <div class="py-10 bg-[#f7f5f0] min-h-screen">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">

            <div class="bg-[#faf6ee] p-8 rounded-lg shadow-sm border border-[#e2dcce]">
                <div class="mb-6 border-b border-[#e2dcce] pb-4">
                    <h2 class="text-2xl font-bold text-[#373222] font-serif">
                        Registrar Transacción
                    </h2>
                    <p class="text-sm text-[#6b634b] mt-1">
                        Complete los campos requeridos para registrar una nueva transacción de circulación.
                    </p>
                </div>

                <form method="POST" action="{{ route('transactions.store') }}" class="space-y-6" x-data="{ type: '{{ old('type', 'prestamo') }}' }">
                    @csrf

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label for="type" class="block text-xs font-bold uppercase tracking-wider text-[#4a432e]">Tipo *</label>
                            <select id="type" name="type" x-model="type" required
                                class="mt-1 block w-full bg-[#fcfbfa] border-[#d1c9b8] rounded-md shadow-sm focus:border-[#5c3e21] focus:ring-[#5c3e21] text-[#373222] text-sm">
                                <option value="prestamo" {{ old('type', 'prestamo') == 'prestamo' ? 'selected' : '' }}>Préstamo</option>
                                <option value="reserva" {{ old('type') == 'reserva' ? 'selected' : '' }}>Reserva</option>
                                <option value="donacion" {{ old('type') == 'donacion' ? 'selected' : '' }}>Donación</option>
                            </select>
                            <x-input-error :messages="$errors->get('type')" class="mt-2" />
                        </div>

                        <div>
                            <label for="user_id" class="block text-xs font-bold uppercase tracking-wider text-[#4a432e]">Usuario *</label>
                            <select id="user_id" name="user_id" required
                                class="mt-1 block w-full bg-[#fcfbfa] border-[#d1c9b8] rounded-md shadow-sm focus:border-[#5c3e21] focus:ring-[#5c3e21] text-[#373222] text-sm">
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
                            <label for="reading_desk" class="block text-xs font-bold uppercase tracking-wider text-[#4a432e]">Mesa de lectura *</label>
                            <x-text-input id="reading_desk" name="reading_desk" type="text" value="{{ old('reading_desk') }}" class="mt-1 block w-full" />
                            <p class="text-xs text-[#7c735a] mt-1">Obligatoria para préstamos en sala.</p>
                            <x-input-error :messages="$errors->get('reading_desk')" class="mt-2" />
                        </div>

                        <div x-show="type === 'donacion'" x-cloak>
                            <label for="donor_id" class="block text-xs font-bold uppercase tracking-wider text-[#4a432e]">Donante *</label>
                            <select id="donor_id" name="donor_id"
                                class="mt-1 block w-full bg-[#fcfbfa] border-[#d1c9b8] rounded-md shadow-sm focus:border-[#5c3e21] focus:ring-[#5c3e21] text-[#373222] text-sm">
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
                            <label for="transaction_date" class="block text-xs font-bold uppercase tracking-wider text-[#4a432e]">Fecha de transacción *</label>
                            <x-text-input id="transaction_date" name="transaction_date" type="date" value="{{ old('transaction_date', now()->format('Y-m-d')) }}" class="mt-1 block w-full" required />
                            <x-input-error :messages="$errors->get('transaction_date')" class="mt-2" />
                        </div>

                        <div>
                            <label for="due_date" class="block text-xs font-bold uppercase tracking-wider text-[#4a432e]">Fecha de vencimiento</label>
                            <x-text-input id="due_date" name="due_date" type="date" value="{{ old('due_date') }}" class="mt-1 block w-full" />
                            <x-input-error :messages="$errors->get('due_date')" class="mt-2" />
                        </div>
                    </div>

                    <!-- Ejemplares -->
                    <div class="border-t border-[#e2dcce] pt-6">
                        <h3 class="text-sm font-bold uppercase tracking-wider text-[#4a432e] mb-3">Ejemplares *</h3>
                        <div class="space-y-3" id="details-container">
                            <div class="grid grid-cols-1 gap-3">
                                @forelse ($copies as $copy)
                                    <label class="flex items-center gap-3 p-3 bg-white border border-[#d1c9b8] rounded-md hover:bg-[#faf6ee] transition cursor-pointer">
                                        <input type="checkbox" name="details[{{ $loop->index }}][book_copy_id]" value="{{ $copy->id }}"
                                            {{ in_array($copy->id, old('details', []) ? array_column(old('details'), 'book_copy_id') : []) ? 'checked' : '' }}
                                            class="rounded border-[#d1c9b8] text-[#5c3e21] focus:ring-[#5c3e21]" />
                                        <span class="text-sm text-[#373222]">
                                            <span class="font-semibold">{{ $copy->cota }}</span>
                                            <span class="text-[#7c735a]"> / {{ $copy->barcode }}</span>
                                            <span class="text-[#7c735a]"> — {{ $copy->book?->titulo ?? 'Sin título' }}</span>
                                            <span class="text-xs text-[#7c735a]"> ({{ $copy->bookCase?->name ?? 'Sin estante' }})</span>
                                        </span>
                                    </label>
                                @empty
                                    <p class="text-sm text-[#7c735a]">No hay ejemplares disponibles en este momento.</p>
                                @endforelse
                            </div>
                            <x-input-error :messages="$errors->get('details')" class="mt-2" />
                            <x-input-error :messages="$errors->get('details.*.book_copy_id')" class="mt-2" />
                        </div>
                    </div>

                    <!-- Botones -->
                    <div class="flex items-center justify-end space-x-4 pt-4 border-t border-[#e2dcce]">
                        <a href="{{ route('transactions.index') }}"
                            class="px-4 py-2 bg-[#e6e0d2] hover:bg-[#ded7c5] text-[#4a432e] font-semibold text-xs uppercase tracking-wider rounded-md border border-[#d1c9b8] transition">
                            Cancelar
                        </a>

                        <button type="submit"
                                class="px-5 py-2.5 bg-[#4a432e] hover:bg-[#373222] text-white font-semibold text-xs uppercase tracking-widest rounded-md shadow transition">
                            Registrar Transacción
                        </button>
                    </div>
                </form>
            </div>

        </div>
    </div>
</x-app-layout>
