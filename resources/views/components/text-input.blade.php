@props(['disabled' => false])

<input {{ $disabled ? 'disabled' : '' }} {!! $attributes->merge(['class' => 'bg-input border-line-strong text-ink placeholder:text-placeholder focus:border-coffee focus:ring-2 focus:ring-coffee focus:ring-offset-0 rounded-md shadow-sm']) !!}>
