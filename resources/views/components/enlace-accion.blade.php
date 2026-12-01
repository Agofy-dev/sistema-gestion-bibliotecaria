{{--
    Acción compacta para tablas y fichas (Ver / Editar / Eliminar).

    Props:
      - href (string|null): destino del enlace o acción del formulario.
      - variant (string): view | edit | delete. Por defecto view.
      - method (string|null): verbo HTTP (DELETE, PATCH...). Si se indica,
        se renderiza un formulario con @csrf y @method en lugar de un enlace.
      - confirm (string|null): mensaje de confirmación nativo del formulario.

    Slots:
      - $slot: texto de la acción.
      - form: campos ocultos adicionales dentro del formulario de confirmación.

    Uso:
      <x-enlace-accion :href="route('autores.mostrar', $autor)">Ver</x-enlace-accion>
      <x-enlace-accion :href="route('autores.eliminar', $autor)" variant="delete"
          method="DELETE" confirm="¿Eliminar este autor?">Eliminar</x-enlace-accion>
--}}
@props([
    'href' => null,
    'variant' => 'view',
    'method' => null,
    'confirm' => null,
])

@php
    $base = 'inline-flex items-center justify-center gap-1.5 rounded-md border px-2.5 py-1 text-xs font-semibold uppercase tracking-wider shadow-sm transition ease-in-out duration-150 focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2';

    $variants = [
        'view' => 'border-line-strong bg-parchment text-coffee hover:border-coffee hover:bg-surface-muted focus-visible:ring-coffee',
        'edit' => 'border-line-strong bg-paper text-primary hover:bg-surface-muted focus-visible:ring-primary',
        'delete' => 'border-danger-line bg-danger-soft text-danger hover:bg-red-100 focus-visible:ring-danger',
    ];

    $classes = $base.' '.($variants[$variant] ?? $variants['view']);
@endphp

@if ($method)
    <form method="POST" action="{{ $href }}" class="inline-flex"
        @if ($confirm) onsubmit="return confirm({{ \Illuminate\Support\Js::from($confirm) }})" @endif>
        @csrf
        @method($method)

        <button type="submit" {{ $attributes->merge(['class' => $classes]) }}>
            {{ $slot }}
        </button>

        @isset($form)
            {{ $form }}
        @endisset
    </form>
@else
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </a>
@endif
