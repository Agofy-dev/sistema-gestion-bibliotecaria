{{--
    Enlace de navegación del menú móvil (migrado del Breeze original a la paleta sepia).
    Conserva el bloque con borde izquierdo y añade foco visible accesible.
--}}
@props(['active'])

@php
$classes = ($active ?? false)
            ? 'block w-full ps-3 pe-4 py-2 border-l-4 border-coffee text-start text-base font-semibold text-ink bg-guest-parchment focus:outline-none focus-visible:text-ink focus-visible:bg-guest-parchment focus-visible:border-coffee focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-inset transition duration-150 ease-in-out'
            : 'block w-full ps-3 pe-4 py-2 border-l-4 border-transparent text-start text-base font-medium text-muted hover:text-coffee hover:bg-parchment hover:border-line-strong focus:outline-none focus-visible:text-coffee focus-visible:bg-parchment focus-visible:border-coffee focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-inset transition duration-150 ease-in-out';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
