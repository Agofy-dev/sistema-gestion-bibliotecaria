<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center px-4 py-2 bg-[#4a432e] border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-[#373222] focus:bg-[#373222] active:bg-[#2c281d] focus:outline-none focus:ring-2 focus:ring-[#5c3e21] focus:ring-offset-2 disabled:opacity-25 transition ease-in-out duration-150']) }}>
    {{ $slot }}
</button>
