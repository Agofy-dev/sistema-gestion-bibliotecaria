{{--
    Panel de contenido sobre superficie pergamino.

    Props:
      - title (string|null): título del panel; activa la cabecera.
      - description (string|null): texto de apoyo bajo el título.
      - padded (bool, por defecto true): aplica relleno interno al cuerpo.
        Desactivar para tablas o contenido a sangre.

    Slots:
      - $slot: contenido principal.
      - actions: acciones alineadas a la derecha de la cabecera.
      - footer: pie del panel separado por una línea.
--}}
@props([
    'title' => null,
    'description' => null,
    'padded' => true,
])

<section {{ $attributes->merge(['class' => 'overflow-hidden rounded-lg border border-line bg-parchment shadow-sm']) }}>
    @if ($title || $description || isset($actions))
        <div class="flex flex-col gap-2 border-b border-line bg-guest-parchment px-6 py-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="min-w-0">
                @if ($title)
                    <h2 class="font-serif text-lg font-bold text-ink">
                        {{ $title }}
                    </h2>
                @endif

                @if ($description)
                    <p class="mt-0.5 text-sm text-muted">
                        {{ $description }}
                    </p>
                @endif
            </div>

            @isset($actions)
                <div class="flex flex-wrap items-center gap-2 sm:shrink-0 sm:justify-end">
                    {{ $actions }}
                </div>
            @endisset
        </div>
    @endif

    <div @if ($padded) class="px-6 py-5" @endif>
        {{ $slot }}
    </div>

    @isset($footer)
        <div class="border-t border-line bg-guest-parchment px-6 py-4">
            {{ $footer }}
        </div>
    @endisset
</section>
