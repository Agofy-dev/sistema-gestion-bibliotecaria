<x-app-layout>
    <div class="min-h-screen bg-paper py-8 sm:py-10">
        <div class="mx-auto max-w-4xl space-y-6 px-4 sm:px-6 lg:px-8">

            <x-encabezado-pagina
                eyebrow="Circulación"
                title="Registrar regla de sanción"
                description="Cada regla define una conducta, una gravedad y una única medida con sus restricciones.">
                <x-slot name="breadcrumb">
                    <a href="{{ route('reglas-sancion.listar') }}" class="hover:text-coffee">← Volver a reglas</a>
                </x-slot>
            </x-encabezado-pagina>

            @if ($errors->any())
                <x-alerta type="error" message="Revise los datos del formulario antes de continuar." />
            @endif

            @include('reglas-sancion._formulario', [
                'action' => route('reglas-sancion.guardar'),
                'method' => 'POST',
                'submitLabel' => 'Registrar regla',
            ])
        </div>
    </div>
</x-app-layout>
