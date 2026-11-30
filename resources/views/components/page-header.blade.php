{{--
    Encabezado de página reutilizable.

    Props:
      - title (string, requerido): título principal, se renderiza como <h1>.
      - eyebrow (string|null): etiqueta corta sobre el título (módulo o sección).
      - description (string|null): texto de apoyo bajo el título.

    Slots:
      - breadcrumb: migas de pan o enlace de regreso (se envuelve en <nav>).
      - actions: botones o enlaces de acción alineados a la derecha en escritorio.
--}}
@props([
    'title',
    'eyebrow' => null,
    'description' => null,
])

<header {{ $attributes->merge(['class' => 'flex flex-col gap-4 rounded-lg border border-[#e2dcce] bg-white p-6 shadow-sm sm:flex-row sm:items-center sm:justify-between']) }}>
    <div class="min-w-0">
        @isset($breadcrumb)
            <nav aria-label="Ruta de navegación" class="mb-2 text-xs font-semibold tracking-wide text-[#7c735a]">
                {{ $breadcrumb }}
            </nav>
        @endisset

        @if ($eyebrow)
            <p class="mb-1 text-xs font-bold uppercase tracking-[0.18em] text-[#5c3e21]">
                {{ $eyebrow }}
            </p>
        @endif

        <h1 class="font-serif text-2xl font-bold tracking-wide text-[#373222] sm:text-3xl">
            {{ $title }}
        </h1>

        @if ($description)
            <p class="mt-1 max-w-2xl text-sm text-[#7c735a]">
                {{ $description }}
            </p>
        @endif
    </div>

    @isset($actions)
        <div class="flex flex-wrap items-center gap-2 sm:shrink-0 sm:justify-end">
            {{ $actions }}
        </div>
    @endisset
</header>
