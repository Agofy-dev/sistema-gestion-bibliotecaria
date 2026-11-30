@props(['messages', 'name' => null])

{{--
    El prop opcional `name` genera un id estable (`<name>-error`) para que los
    controles puedan referenciar el mensaje con aria-describedby. Un atributo
    `id` explicito tiene prioridad sobre el valor derivado de `name`.
--}}
@if ($messages)
    <ul {{ $attributes->merge(['id' => $name ? $name.'-error' : null, 'class' => 'text-sm text-red-700 space-y-1']) }} role="alert">
        @foreach ((array) $messages as $message)
            <li>{{ $message }}</li>
        @endforeach
    </ul>
@endif
