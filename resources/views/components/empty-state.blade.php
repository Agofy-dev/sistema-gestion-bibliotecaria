{{--
    Estado vacío institucional.

    Props:
      - title (string, requerido): mensaje principal.
      - description (string|null): explicación o siguiente paso sugerido.

    Slots:
      - icon: icono opcional (SVG 24x24); si se omite se usa un libro abierto.
      - action: enlace o botón opcional bajo el texto.
--}}
@props([
    'title',
    'description' => null,
])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center px-6 py-12 text-center']) }}>
    <div class="mb-4 flex h-14 w-14 items-center justify-center rounded-full border border-[#e2dcce] bg-[#f3edd9]">
        @isset($icon)
            {{ $icon }}
        @else
            <svg class="h-6 w-6 text-[#5c3e21]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
            </svg>
        @endisset
    </div>

    <h3 class="font-serif text-lg font-bold text-[#373222]">
        {{ $title }}
    </h3>

    @if ($description)
        <p class="mt-2 max-w-md text-sm text-[#7c735a]">
            {{ $description }}
        </p>
    @endif

    @isset($action)
        <div class="mt-5">
            {{ $action }}
        </div>
    @endisset
</div>
