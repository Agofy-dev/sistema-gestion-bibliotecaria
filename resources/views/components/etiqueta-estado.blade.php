{{--
    Insignia de estado.

    Props:
      - variant (string): success | warning | danger | info | neutral.
        Cualquier valor desconocido cae en neutral.
      - dot (bool, por defecto false): muestra un punto de color junto al texto.

    Uso:
      <x-etiqueta-estado variant="success">Activo</x-etiqueta-estado>
      <x-etiqueta-estado variant="warning" dot>Pendiente</x-etiqueta-estado>
--}}
@props([
    'variant' => 'neutral',
    'dot' => false,
])

@php
    // Tonos semánticos definidos en tailwind.config.js (success/warning/danger/info).
    $variants = [
        'success' => [
            'badge' => 'border-success-line bg-success-soft text-success',
            'dot' => 'bg-success-dot',
        ],
        'warning' => [
            'badge' => 'border-warning-line bg-warning-soft text-warning',
            'dot' => 'bg-warning-dot',
        ],
        'danger' => [
            'badge' => 'border-danger-line bg-danger-soft text-danger',
            'dot' => 'bg-danger-dot',
        ],
        'info' => [
            'badge' => 'border-info-line bg-info-soft text-info',
            'dot' => 'bg-info-dot',
        ],
        'neutral' => [
            'badge' => 'border-line-strong bg-parchment text-ink',
            'dot' => 'bg-coffee',
        ],
    ];

    $style = $variants[$variant] ?? $variants['neutral'];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 whitespace-nowrap rounded-full border px-3 py-1 text-xs font-bold shadow-sm '.$style['badge']]) }}>
    @if ($dot)
        <span aria-hidden="true" class="h-1.5 w-1.5 rounded-full {{ $style['dot'] }}"></span>
    @endif

    {{ $slot }}
</span>
