<x-app-layout>
    <div class="min-h-screen bg-paper py-8 sm:py-10">
        <div class="mx-auto max-w-4xl space-y-6 px-4 sm:px-6 lg:px-8">

            <x-encabezado-pagina
                eyebrow="Circulación"
                title="Editar regla de sanción"
                description="Los cambios no alteran las sanciones ya aplicadas: cada una conserva su instantánea.">
                <x-slot name="breadcrumb">
                    <a href="{{ route('sanction-rules.index') }}" class="hover:text-coffee">← Volver a reglas</a>
                </x-slot>
                <x-slot name="actions">
                    <x-etiqueta-estado :variant="$sanctionRule->isActive() ? 'success' : 'neutral'" dot>
                        {{ $sanctionRule->isActive() ? 'Activa' : 'Inactiva' }}
                    </x-etiqueta-estado>
                </x-slot>
            </x-encabezado-pagina>

            @if ($errors->any())
                <x-alerta type="error" message="Revise los datos del formulario antes de continuar." />
            @endif

            @include('sanction-rules._form', [
                'rule' => $sanctionRule,
                'action' => route('sanction-rules.update', $sanctionRule),
                'method' => 'PUT',
                'submitLabel' => 'Guardar cambios',
                'showActive' => true,
            ])
        </div>
    </div>
</x-app-layout>
