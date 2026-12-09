<!--
    Círculo de identidad del usuario.

    Si el usuario tiene foto en `storage/app/public/fotos`, muestra la imagen;
    si no, renderiza el slot con las iniciales o el icono del rol que ya usaba
    cada ubicación. El tamaño se controla con la prop `tamano`.
-->
@props(['usuario', 'tamano' => 'h-10 w-10'])

@php
    $urlFoto = $usuario?->urlFoto();
@endphp

@if ($urlFoto)
    <img src="{{ $urlFoto }}"
         alt="Foto de {{ $usuario->nombre_completo }}"
         width="96"
         height="96"
         loading="lazy"
         decoding="async"
         {{ $attributes->merge(['class' => $tamano.' rounded-full border border-line-strong object-cover object-center shrink-0']) }}>
@else
    {{ $slot }}
@endif
