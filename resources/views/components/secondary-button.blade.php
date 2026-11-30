<button {{ $attributes->merge(['type' => 'button', 'class' => 'inline-flex items-center justify-center px-4 py-2 bg-parchment border border-line-strong rounded-md font-semibold text-xs text-ink uppercase tracking-widest shadow-sm hover:bg-guest-parchment focus:outline-none focus:ring-2 focus:ring-coffee focus:ring-offset-2 disabled:opacity-25 transition ease-in-out duration-150']) }}>
    {{ $slot }}
</button>
