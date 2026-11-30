{{--
    Insignia de estado.

    Props:
      - variant (string): success | warning | danger | info | neutral.
        Cualquier valor desconocido cae en neutral.
      - dot (bool, por defecto false): muestra un punto de color junto al texto.

    Uso:
      <x-status-badge variant="success">Activo</x-status-badge>
      <x-status-badge variant="warning" dot>Pendiente</x-status-badge>
--}}
@props([
    'variant' => 'neutral',
    'dot' => false,
])

@php
    $variants = [
        'success' => [
            'badge' => 'border-[#b8d8b0] bg-[#e7f0e3] text-[#2d5227]',
            'dot' => 'bg-[#2d5227]',
        ],
        'warning' => [
            'badge' => 'border-[#f59e0b] bg-[#fef3c7] text-[#78350f]',
            'dot' => 'bg-[#d97706]',
        ],
        'danger' => [
            'badge' => 'border-[#f5b5b5] bg-[#fde8e8] text-[#7f1d1d]',
            'dot' => 'bg-[#7f1d1d]',
        ],
        'info' => [
            'badge' => 'border-[#93c5fd] bg-[#dbeafe] text-[#1e40af]',
            'dot' => 'bg-[#1e40af]',
        ],
        'neutral' => [
            'badge' => 'border-[#d1d5db] bg-[#f3f4f6] text-[#4b5563]',
            'dot' => 'bg-[#4b5563]',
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
