{{--
    Menú desplegable accesible (patrón disclosure: botón + panel de enlaces).

    El contenido del slot `trigger` debe incluir un botón con:
      - `type="button"`, `x-ref="trigger"`,
      - `aria-haspopup="true"` y `:aria-expanded="open"`.

    El componente cierra el panel con clic fuera, con `Escape` (devolviendo el
    foco al disparador) y tras elegir una opción.
--}}
@props(['align' => 'right', 'width' => '48', 'contentClasses' => 'border border-line bg-parchment py-1', 'direction' => 'down'])

@php
$alignmentClasses = match ($align) {
    'left' => 'ltr:origin-top-left rtl:origin-top-right start-0',
    'top' => 'origin-top',
    default => 'ltr:origin-top-right rtl:origin-top-left end-0',
};

$width = match ($width) {
    '48' => 'w-48',
    default => $width,
};

$directionClasses = $direction === 'up' ? 'bottom-full mb-2' : 'mt-2';
@endphp

<div
    class="relative"
    x-data="{
        open: false,
        close() {
            if (! this.open) {
                return;
            }

            this.open = false;
            (this.$refs.trigger ?? this.$el.querySelector('[aria-haspopup]'))?.focus();
        }
    }"
    @click.outside="open = false"
    @close.stop="open = false"
    @keydown.escape.stop="close()"
>
    <div @click="open = ! open">
        {{ $trigger }}
    </div>

    <div x-show="open"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 scale-95"
            x-transition:enter-end="opacity-100 scale-100"
            x-transition:leave="transition ease-in duration-75"
            x-transition:leave-start="opacity-100 scale-100"
            x-transition:leave-end="opacity-0 scale-95"
            class="absolute z-50 {{ $directionClasses }} {{ $width }} rounded-md shadow-lg {{ $alignmentClasses }}"
            style="display: none;"
            @click="open = false">
        <div class="rounded-md ring-1 ring-line-strong {{ $contentClasses }}">
            {{ $content }}
        </div>
    </div>
</div>
