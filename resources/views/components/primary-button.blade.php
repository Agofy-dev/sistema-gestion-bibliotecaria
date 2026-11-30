<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center px-4 py-2 bg-primary border border-transparent rounded-md font-semibold text-xs text-parchment uppercase tracking-widest hover:bg-primary-hover focus:bg-primary-hover active:bg-primary-active focus:outline-none focus:ring-2 focus:ring-coffee focus:ring-offset-2 disabled:opacity-25 transition ease-in-out duration-150']) }}>
    {{ $slot }}
</button>
