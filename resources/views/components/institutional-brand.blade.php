{{--
    Lockup institucional reutilizable de la Biblioteca Literaria Casa Ramos Sucre.

    Props:
      - compact (bool, false): versión reducida para barras laterales de 256 px.
      - showAffiliation (bool, true): muestra el escudo y el nombre de la Universidad de Oriente.

    Los atributos y clases adicionales se fusionan en el contenedor raíz.
    Los logotipos oficiales se usan tal cual: no se recolorean ni se recortan.
    La versión completa está pensada para superficies claras del tema sépia.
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
    {{-- Monograma RS: evita la caja cuadrada del logotipo oficial, que a 256 px deja la marca diminuta. --}}
    <div {{ $attributes->class(['flex items-center gap-3 text-left']) }}>
        <span aria-hidden="true"
              class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-[#4a432e] font-serif text-base font-bold text-[#faf6ee] shadow-sm">
            RS
        </span>

        <span class="min-w-0">
            <span class="block font-serif text-sm font-bold leading-snug text-[#373222]">Biblioteca Literaria</span>
            <span class="mt-0.5 block font-serif text-sm font-bold leading-snug text-[#5c3e21]">Casa Ramos Sucre</span>

            @if ($showAffiliation)
                <span class="mt-1 block truncate text-[0.7rem] font-semibold text-[#7c735a]">
                    {{ $affiliation }}
                </span>
            @endif
        </span>
    </div>
@else
    <div {{ $attributes->class(['flex flex-col items-center gap-4 text-center']) }}>
        <div class="flex items-center justify-center gap-4">
            @if ($showAffiliation)
                {{-- El escudo es un PNG con fondo blanco opaco: multiply lo integra al papel sin alterar la marca. --}}
                <img src="{{ asset('images/Escudo-UDO.png') }}"
                     alt="Escudo de la Universidad de Oriente"
                     width="1024"
                     height="1024"
                     decoding="async"
                     class="h-16 w-16 shrink-0 object-contain mix-blend-multiply">
            @endif

            {{-- El logotipo trae su propio campo pergamino; el marco lo presenta como etiqueta de archivo. --}}
            <span class="inline-flex shrink-0 overflow-hidden rounded-md border border-[#d1c9b8]">
                <img src="{{ asset('images/LOGO-CASA-RAMOS-SUCRE.png') }}"
                     alt="Logotipo de Casa Ramos Sucre"
                     width="1008"
                     height="1041"
                     decoding="async"
                     class="h-24 w-auto">
            </span>
        </div>

        <div class="space-y-1">
            <p class="text-balance font-serif text-xl font-bold leading-tight text-[#373222] sm:text-2xl">{{ $name }}</p>
            <p class="text-[0.7rem] font-semibold uppercase tracking-[0.2em] text-[#7c735a]">{{ $descriptor }}</p>

            @if ($showAffiliation)
                <p class="pt-1 text-xs font-semibold text-[#5c3e21]">{{ $affiliation }}</p>
            @endif

            <p class="text-xs text-[#7c735a]">{{ $location }}</p>
        </div>
    </div>
@endif
