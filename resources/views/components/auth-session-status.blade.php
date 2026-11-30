@props(['status'])

@if ($status)
    <div {{ $attributes->merge(['class' => 'rounded-md border border-success-line bg-success-soft px-3 py-2 text-sm font-medium text-success']) }} role="status">
        {{ $status }}
    </div>
@endif
