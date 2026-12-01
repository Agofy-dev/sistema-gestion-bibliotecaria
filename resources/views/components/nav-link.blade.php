{{--
    Enlace de navegación horizontal (migrado del Breeze original a la paleta sepia).
    Mantiene la estructura de pestaña con borde inferior y añade foco visible
    accesible mediante anillo café.
--}}
@props(['active'])

@php
$classes = ($active ?? false)
            ? 'inline-flex items-center px-1 pt-1 border-b-2 border-coffee text-sm font-semibold leading-5 text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 transition duration-150 ease-in-out'
            : 'inline-flex items-center px-1 pt-1 border-b-2 border-transparent text-sm font-medium leading-5 text-muted hover:text-coffee hover:border-line-strong focus:outline-none focus-visible:text-coffee focus-visible:border-coffee focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 transition duration-150 ease-in-out';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
