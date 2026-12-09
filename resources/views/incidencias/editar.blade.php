<x-app-layout>
    <div class="min-h-screen bg-paper py-8 sm:py-10">
        <div class="mx-auto max-w-4xl space-y-6 px-4 sm:px-6 lg:px-8">

            <x-encabezado-pagina
                eyebrow="Circulación"
                title="Editar incidencia"
                description="Corrija los datos de una incidencia todavía pendiente. Al sancionarla o cerrarla deja de ser editable para conservar el historial.">
                <x-slot name="breadcrumb">
                    <a href="{{ route('incidencias.mostrar', $incidencia) }}" class="hover:text-coffee">← Volver a la incidencia</a>
                </x-slot>
            </x-encabezado-pagina>

            @if ($errors->any())
                <x-alerta type="error" message="Revise los datos del formulario antes de continuar." />
            @endif

            @include('incidencias.parciales._formulario', [
                'accion' => route('incidencias.actualizar', $incidencia),
                'metodo' => 'PUT',
                'boton' => 'Guardar cambios',
                'cancelar' => route('incidencias.mostrar', $incidencia),
            ])
        </div>
    </div>
</x-app-layout>
