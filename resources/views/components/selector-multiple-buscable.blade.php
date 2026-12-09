@props([
    'name',
    'id' => null,
    'label',
    'opciones' => [],
    'seleccionados' => [],
    'tamano' => 5,
    'placeholder' => 'Buscar…',
    'ayuda' => null,
])

@php
    $id = $id ?? 'selector-'.\Illuminate\Support\Str::slug(str_replace(['[', ']'], '-', $name));
    $campo = str_replace(['[', ']'], '', $name);
    $seleccionados = array_map('intval', (array) $seleccionados);
    $opciones = array_values($opciones);
    $total = count($opciones);
@endphp

<div
    x-data="{
        filtro: '',
        opciones: @js($opciones),
        normalizar(valor) {
            return String(valor ?? '')
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .toLowerCase()
                .trim();
        },
        coincide(texto) {
            return this.normalizar(texto).includes(this.normalizar(this.filtro));
        },
        visibles() {
            return this.opciones.filter((opcion) => this.coincide(opcion.texto)).length;
        },
    }">
    <div class="flex items-end justify-between gap-3">
        <label for="{{ $id }}" class="block text-xs font-bold uppercase tracking-wider text-primary">{{ $label }}</label>
        <span class="text-xs text-muted" x-text="`${visibles()} de {{ $total }}`"></span>
    </div>

    <input type="search" x-model="filtro" placeholder="{{ $placeholder }}"
           aria-controls="{{ $id }}" aria-label="{{ $placeholder }}"
           class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm placeholder:text-muted focus:border-coffee focus:ring-2 focus:ring-coffee" />

    <select id="{{ $id }}" name="{{ $name }}" multiple size="{{ $tamano }}"
            class="mt-2 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee"
            aria-describedby="{{ $id }}-error" aria-invalid="{{ $errors->has($campo) || $errors->has($campo.'.*') ? 'true' : 'false' }}">
        @foreach ($opciones as $opcion)
            <option value="{{ $opcion['id'] }}"
                    @selected(in_array((int) $opcion['id'], $seleccionados, true))
                    x-bind:style="{ display: coincide(@js($opcion['texto'])) ? '' : 'none' }">
                {{ $opcion['texto'] }}
            </option>
        @endforeach
    </select>

    <p x-show="visibles() === 0" x-cloak class="mt-1 text-xs text-muted">
        Sin coincidencias para «<span x-text="filtro"></span>».
    </p>

    @if ($ayuda)
        <p class="mt-1 text-xs text-muted">{{ $ayuda }}</p>
    @endif

    <div id="{{ $id }}-error">
        <x-input-error :messages="$errors->get($campo)" class="mt-2" />
        <x-input-error :messages="collect($errors->get($campo.'.*'))->flatten()->all()" class="mt-2" />
    </div>
</div>
