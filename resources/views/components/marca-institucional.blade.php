{{--
    Lockup institucional reutilizable de la Biblioteca Literaria Casa Ramos Sucre.

    Props:
      - compact (bool, false): versión reducida para barras laterales de 256 px.
      - showAffiliation (bool, true): muestra el escudo y el nombre de la Universidad de Oriente.

    Los atributos y clases adicionales se fusionan en el contenedor raíz.
    La variante compact usa el wordmark recortado con transparencia para mejorar
    la legibilidad sobre paper y parchment. La versión completa conserva el
    logotipo oficial sin recolorear ni recortar.
--}}

@props([
    'compact' => false,
    'showAffiliation' => true,
])

@php
    $name = 'Biblioteca Literaria Casa Ramos Sucre';
    $descriptor = 'Archivo y acervo histórico';
    $affiliation = 'Universidad de Oriente';
    $location = 'Calle Sucre Nº 29 · Cumaná, Venezuela';
@endphp

@if ($compact)
    {{-- Wordmark recortado y transparente: legible sobre paper y parchment. --}}
    <div {{ $attributes->class(['flex items-center gap-3 text-left']) }}>
        <img src="{{ asset('images/optimized/logo-casa-ramos-sucre-recortado-transparente.webp') }}"
             alt="Casa Ramos Sucre"
             width="256"
             height="175"
             decoding="async"
             class="h-10 w-auto shrink-0 object-contain">

        <span class="min-w-0">
            <span class="block font-serif text-sm font-bold leading-snug text-ink">Biblioteca Literaria</span>

            @if ($showAffiliation)
                <span class="mt-1 block truncate text-[0.7rem] font-semibold text-muted">
                    {{ $affiliation }}
                </span>
            @endif
        </span>
    </div>
@else
    <div {{ $attributes->class(['flex flex-col items-center gap-4 text-center']) }}>
        <div class="flex items-center justify-center gap-4">
            @if ($showAffiliation)
                {{-- El escudo conserva el blanco opaco del emblema: multiply lo integra al papel sin alterar la marca. --}}
                <img src="{{ asset('images/optimized/escudo-udo.webp') }}"
                     alt="Escudo de la Universidad de Oriente"
                     width="128"
                     height="128"
                     decoding="async"
                     class="h-16 w-16 shrink-0 object-contain mix-blend-multiply">
            @endif

            {{-- El logotipo trae su propio campo pergamino; el marco lo presenta como etiqueta de archivo. --}}
            <span class="inline-flex shrink-0 overflow-hidden rounded-md border border-line-strong">
                <img src="{{ asset('images/optimized/logo-casa-ramos-sucre.webp') }}"
                     alt="Logotipo de Casa Ramos Sucre"
                     width="256"
                     height="264"
                     decoding="async"
                     class="h-24 w-auto">
            </span>
        </div>

        <div class="space-y-1">
            <p class="text-balance font-serif text-xl font-bold leading-tight text-ink sm:text-2xl">{{ $name }}</p>
            <p class="text-[0.7rem] font-semibold uppercase tracking-[0.2em] text-muted">{{ $descriptor }}</p>

            @if ($showAffiliation)
                <p class="pt-1 text-xs font-semibold text-coffee">{{ $affiliation }}</p>
            @endif

            <p class="text-xs text-muted">{{ $location }}</p>
        </div>
    </div>
@endif
