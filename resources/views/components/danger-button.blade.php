{{--
    Botón de acción destructiva. Usa los tokens semánticos de `danger`
    (solid / solid-hover / solid-active) para mantener la identidad sepia
    y un foco visible accesible.
--}}
<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center px-4 py-2 bg-danger-solid border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-danger-solid-hover active:bg-danger-solid-active focus:outline-none focus-visible:ring-2 focus-visible:ring-danger focus-visible:ring-offset-2 disabled:opacity-25 transition ease-in-out duration-150']) }}>
    {{ $slot }}
</button>
