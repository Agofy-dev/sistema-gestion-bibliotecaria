<button {{ $attributes->merge(['type' => 'button', 'class' => 'inline-flex items-center justify-center px-4 py-2 bg-[#faf6ee] border border-[#d1c9b8] rounded-md font-semibold text-xs text-[#373222] uppercase tracking-widest shadow-sm hover:bg-[#f3edd9] focus:outline-none focus:ring-2 focus:ring-[#5c3e21] focus:ring-offset-2 disabled:opacity-25 transition ease-in-out duration-150']) }}>
    {{ $slot }}
</button>
