<x-app-layout>
    <div class="min-h-screen bg-paper py-8 sm:py-10">
        <div class="mx-auto max-w-4xl space-y-6 px-4 sm:px-6 lg:px-8">

            <x-page-header
                eyebrow="Circulación"
                title="Editar Sanción #{{ $fine->id }}"
                description="Modifique los datos de la sanción registrada.">
                <x-slot:breadcrumb>
                    <a href="{{ route('fines.index') }}" class="transition hover:text-coffee">Sanciones</a>
                    <span aria-hidden="true"> / </span>
                    <a href="{{ route('fines.show', $fine) }}" class="transition hover:text-coffee">#{{ $fine->id }}</a>
                    <span aria-hidden="true"> / </span>
                    <span>Editar</span>
                </x-slot:breadcrumb>
            </x-page-header>

            <x-panel :padded="false" class="p-6 sm:p-8">
                <form method="POST" action="{{ route('fines.update', $fine) }}" class="space-y-6" x-data="{ tipo: '{{ old('tipo', $fine->tipo) }}' }">
                    @csrf
                    @method('PUT')
                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                        <div>
                            <label for="user_id" class="block text-xs font-bold uppercase tracking-wider text-coffee">Usuario *</label>
                            <select id="user_id" name="user_id" required class="mt-1 block w-full rounded-md border-line-strong bg-parchment text-sm text-ink shadow-sm focus:border-coffee focus:ring-coffee">
                                @foreach ($users as $user)
                                    <option value="{{ $user->id }}" {{ old('user_id', $fine->user_id) == $user->id ? 'selected' : '' }}>{{ $user->name }} ({{ $user->cedula }})</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('user_id')" class="mt-2" />
                        </div>
                        <div>
                            <label for="tipo" class="block text-xs font-bold uppercase tracking-wider text-coffee">Tipo *</label>
                            <select id="tipo" name="tipo" x-model="tipo" required class="mt-1 block w-full rounded-md border-line-strong bg-parchment text-sm text-ink shadow-sm focus:border-coffee focus:ring-coffee">
                                <option value="MONETARIA" {{ old('tipo', $fine->tipo) == 'MONETARIA' ? 'selected' : '' }}>Monetaria</option>
                                <option value="SUSPENSION_TEMPORAL" {{ old('tipo', $fine->tipo) == 'SUSPENSION_TEMPORAL' ? 'selected' : '' }}>Suspensión temporal</option>
                                <option value="SUSPENSION_PERMANENTE" {{ old('tipo', $fine->tipo) == 'SUSPENSION_PERMANENTE' ? 'selected' : '' }}>Suspensión permanente</option>
                            </select>
                            <x-input-error :messages="$errors->get('tipo')" class="mt-2" />
                        </div>
                        <div x-show="tipo === 'MONETARIA'" x-cloak>
                            <label for="monto" class="block text-xs font-bold uppercase tracking-wider text-coffee">Monto (Bs.) *</label>
                            <x-text-input id="monto" name="monto" type="number" step="0.01" min="0" value="{{ old('monto', $fine->monto) }}" class="mt-1 block w-full" />
                            <x-input-error :messages="$errors->get('monto')" class="mt-2" />
                        </div>
                        <div x-show="tipo === 'SUSPENSION_TEMPORAL'" x-cloak>
                            <label for="dias_suspension" class="block text-xs font-bold uppercase tracking-wider text-coffee">Días de suspensión *</label>
                            <x-text-input id="dias_suspension" name="dias_suspension" type="number" min="1" max="3650" value="{{ old('dias_suspension', $fine->dias_suspension) }}" class="mt-1 block w-full" />
                            <x-input-error :messages="$errors->get('dias_suspension')" class="mt-2" />
                        </div>
                        <div x-show="tipo === 'SUSPENSION_TEMPORAL'" x-cloak>
                            <label for="suspension_hasta" class="block text-xs font-bold uppercase tracking-wider text-coffee">Suspensión hasta</label>
                            <x-text-input id="suspension_hasta" name="suspension_hasta" type="date" value="{{ old('suspension_hasta', $fine->suspension_hasta?->format('Y-m-d')) }}" class="mt-1 block w-full" />
                            <x-input-error :messages="$errors->get('suspension_hasta')" class="mt-2" />
                        </div>
                        <div>
                            <label for="status" class="block text-xs font-bold uppercase tracking-wider text-coffee">Estado *</label>
                            <select id="status" name="status" required class="mt-1 block w-full rounded-md border-line-strong bg-parchment text-sm text-ink shadow-sm focus:border-coffee focus:ring-coffee">
                                <option value="PENDIENTE" {{ old('status', $fine->status) == 'PENDIENTE' ? 'selected' : '' }}>Pendiente</option>
                                <option value="ACTIVA" {{ old('status', $fine->status) == 'ACTIVA' ? 'selected' : '' }}>Activa</option>
                                <option value="PAGADA" {{ old('status', $fine->status) == 'PAGADA' ? 'selected' : '' }}>Pagada</option>
                                <option value="CONDONADA" {{ old('status', $fine->status) == 'CONDONADA' ? 'selected' : '' }}>Condonada</option>
                                <option value="CUMPLIDA" {{ old('status', $fine->status) == 'CUMPLIDA' ? 'selected' : '' }}>Cumplida</option>
                            </select>
                            <x-input-error :messages="$errors->get('status')" class="mt-2" />
                        </div>
                        <div class="md:col-span-2">
                            <label for="motivo" class="block text-xs font-bold uppercase tracking-wider text-coffee">Motivo *</label>
                            <textarea id="motivo" name="motivo" rows="3" required class="mt-1 block w-full rounded-md border-line-strong bg-parchment text-sm text-ink shadow-sm focus:border-coffee focus:ring-coffee">{{ old('motivo', $fine->motivo) }}</textarea>
                            <x-input-error :messages="$errors->get('motivo')" class="mt-2" />
                        </div>
                    </div>
                    <div class="flex items-center justify-end space-x-4 border-t border-line pt-4">
                        <a href="{{ route('fines.show', $fine) }}" class="rounded-md border border-line-strong bg-guest-parchment px-4 py-2 text-xs font-semibold uppercase tracking-wider text-primary transition hover:bg-line focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">Cancelar</a>
                        <button type="submit" class="inline-flex items-center rounded-md bg-primary px-5 py-2.5 text-xs font-semibold uppercase tracking-widest text-parchment shadow transition hover:bg-primary-hover active:bg-primary-active focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">Actualizar Sanción</button>
                    </div>
                </form>
            </x-panel>
        </div>
    </div>
</x-app-layout>
