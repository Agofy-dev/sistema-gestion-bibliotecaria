@props(['status'])

@if ($status)
    <div {{ $attributes->merge(['class' => 'rounded-md border border-[#c9dcc0] bg-[#e7f0e3] px-3 py-2 text-sm font-medium text-[#2d5227]']) }} role="status">
        {{ $status }}
    </div>
@endif
