<x-app-layout>
    <div class="py-10 bg-[#f7f5f0] min-h-screen">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-[#faf6ee] p-8 rounded-lg shadow-sm border border-[#e2dcce]">
                <div class="mb-6 border-b border-[#e2dcce] pb-4">
                    <h2 class="text-2xl font-bold text-[#373222] font-serif">Editar Sanción #{{ $fine->id }}</h2>
                    <p class="text-sm text-[#6b634b] mt-1">Modifique los datos de la sanción registrada.</p>
                </div>
                <form method="POST" action="{{ route('fines.update', $fine) }}" class="space-y-6" x-data="{ tipo: '{{ old('tipo', $fine->tipo) }}' }">
                    @csrf
                    @method('PUT')
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label for="user_id" class="block text-xs font-bold uppercase tracking-wider text-[#4a432e]">Usuario *</label>
                            <select id="user_id" name="user_id" required class="mt-1 block w-full bg-[#fcfbfa] border-[#d1c9b8] rounded-md shadow-sm focus:border-[#5c3e21] focus:ring-[#5c3e21] text-[#373222] text-sm">
                                @foreach (\App\Models\User::orderBy('name')->get() as $user)
                                    <option value="{{ $user->id }}" {{ old('user_id', $fine->user_id) == $user->id ? 'selected' : '' }}>{{ $user->name }} ({{ $user->cedula }})</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('user_id')" class="mt-2" />
                        </div>
                        <div>
                            <label for="tipo" class="block text-xs font-bold uppercase tracking-wider text-[#4a432e]">Tipo *</label>
                            <select id="tipo" name="tipo" x-model="tipo" required class="mt-1 block w-full bg-[#fcfbfa] border-[#d1c9b8] rounded-md shadow-sm focus:border-[#5c3e21] focus:ring-[#5c3e21] text-[#373222] text-sm">
                                <option value="MONETARIA" {{ old('tipo', $fine->tipo) == 'MONETARIA' ? 'selected' : '' }}>Monetaria</option>
                                <option value="SUSPENSION_TEMPORAL" {{ old('tipo', $fine->tipo) == 'SUSPENSION_TEMPORAL' ? 'selected' : '' }}>Suspensión temporal</option>
                                <option value="SUSPENSION_PERMANENTE" {{ old('tipo', $fine->tipo) == 'SUSPENSION_PERMANENTE' ? 'selected' : '' }}>Suspensión permanente</option>
                            </select>
                            <x-input-error :messages="$errors->get('tipo')" class="mt-2" />
                        </div>
                        <div x-show="tipo === 'MONETARIA'" x-cloak>
                            <label for="monto" class="block text-xs font-bold uppercase tracking-wider text-[#4a432e]">Monto (Bs.) *</label>
                            <x-text-input id="monto" name="monto" type="number" step="0.01" min="0" value="{{ old('monto', $fine->monto) }}" class="mt-1 block w-full" />
                            <x-input-error :messages="$errors->get('monto')" class="mt-2" />
                        </div>
                        <div x-show="tipo === 'SUSPENSION_TEMPORAL'" x-cloak>
                            <label for="dias_suspension" class="block text-xs font-bold uppercase tracking-wider text-[#4a432e]">Días de suspensión *</label>
                            <x-text-input id="dias_suspension" name="dias_suspension" type="number" min="1" max="3650" value="{{ old('dias_suspension', $fine->dias_suspension) }}" class="mt-1 block w-full" />
                            <x-input-error :messages="$errors->get('dias_suspension')" class="mt-2" />
                        </div>
                        <div x-show="tipo === 'SUSPENSION_TEMPORAL'" x-cloak>
                            <label for="suspension_hasta" class="block text-xs font-bold uppercase tracking-wider text-[#4a432e]">Suspensión hasta</label>
                            <x-text-input id="suspension_hasta" name="suspension_hasta" type="date" value="{{ old('suspension_hasta', $fine->suspension_hasta?->format('Y-m-d')) }}" class="mt-1 block w-full" />
                            <x-input-error :messages="$errors->get('suspension_hasta')" class="mt-2" />
                        </div>
                        <div>
                            <label for="status" class="block text-xs font-bold uppercase tracking-wider text-[#4a432e]">Estado *</label>
                            <select id="status" name="status" required class="mt-1 block w-full bg-[#fcfbfa] border-[#d1c9b8] rounded-md shadow-sm focus:border-[#5c3e21] focus:ring-[#5c3e21] text-[#373222] text-sm">
                                <option value="PENDIENTE" {{ old('status', $fine->status) == 'PENDIENTE' ? 'selected' : '' }}>Pendiente</option>
                                <option value="ACTIVA" {{ old('status', $fine->status) == 'ACTIVA' ? 'selected' : '' }}>Activa</option>
                                <option value="PAGADA" {{ old('status', $fine->status) == 'PAGADA' ? 'selected' : '' }}>Pagada</option>
                                <option value="CONDONADA" {{ old('status', $fine->status) == 'CONDONADA' ? 'selected' : '' }}>Condonada</option>
                                <option value="CUMPLIDA" {{ old('status', $fine->status) == 'CUMPLIDA' ? 'selected' : '' }}>Cumplida</option>
                            </select>
                            <x-input-error :messages="$errors->get('status')" class="mt-2" />
                        </div>
                        <div class="md:col-span-2">
                            <label for="motivo" class="block text-xs font-bold uppercase tracking-wider text-[#4a432e]">Motivo *</label>
                            <textarea id="motivo" name="motivo" rows="3" required class="mt-1 block w-full bg-[#fcfbfa] border-[#d1c9b8] rounded-md shadow-sm focus:border-[#5c3e21] focus:ring-[#5c3e21] text-[#373222] text-sm">{{ old('motivo', $fine->motivo) }}</textarea>
                            <x-input-error :messages="$errors->get('motivo')" class="mt-2" />
                        </div>
                    </div>
                    <div class="flex items-center justify-end space-x-4 pt-4 border-t border-[#e2dcce]">
                        <a href="{{ route('fines.show', $fine) }}" class="px-4 py-2 bg-[#e6e0d2] hover:bg-[#ded7c5] text-[#4a432e] font-semibold text-xs uppercase tracking-wider rounded-md border border-[#d1c9b8] transition">Cancelar</a>
                        <button type="submit" class="px-5 py-2.5 bg-[#4a432e] hover:bg-[#373222] text-white font-semibold text-xs uppercase tracking-widest rounded-md shadow transition">Actualizar Sanción</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
