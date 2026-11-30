@props(['disabled' => false])

<input {{ $disabled ? 'disabled' : '' }} {!! $attributes->merge(['class' => 'bg-[#fcfbfa] border-line-strong text-ink placeholder:text-[#a39a83] focus:border-coffee focus:ring-2 focus:ring-coffee focus:ring-offset-0 rounded-md shadow-sm']) !!}>
