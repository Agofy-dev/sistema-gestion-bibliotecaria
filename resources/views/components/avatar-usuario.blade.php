<!--
    Círculo de identidad del usuario.

    Si el usuario tiene foto en `storage/app/public/fotos`, muestra la imagen;
    si no, renderiza el slot con las iniciales o el icono del rol que ya usaba
    cada ubicación. El tamaño se controla con la prop `tamano`.
-->
@props(['usuario', 'tamano' => 'h-10 w-10'])

@php
    $urlFoto = $usuario?->urlFoto();
    $iniciales = $usuario?->iniciales() ?? 'A';
@endphp

@if ($urlFoto)
    <span {{ $attributes->merge(['class' => 'relative inline-flex '.$tamano.' shrink-0 items-center justify-center overflow-hidden rounded-full border border-line-strong bg-primary']) }}>
        <span class="absolute inset-0 flex items-center justify-center font-serif text-sm font-bold text-parchment" aria-hidden="true">
            {{ $iniciales }}
        </span>
        <img src="{{ $urlFoto }}"
             alt="Foto de {{ $usuario->nombre_completo }}"
             width="96"
             height="96"
             loading="lazy"
             decoding="async"
             onerror="this.style.display='none'"
             class="relative h-full w-full rounded-full object-cover object-center">
    </span>
@else
    {{ $slot }}
@endif
