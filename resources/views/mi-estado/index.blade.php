<x-app-layout>
    <div class="min-h-screen bg-paper py-10">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

            <x-encabezado-pagina
                eyebrow="Mi cuenta"
                title="Mi estado"
                description="Consulte su situación frente a la biblioteca: cuenta, sanciones vigentes, restricciones actuales y lecturas en sala.">
                <x-slot name="actions">
                    <a href="{{ route('perfil.editar') }}"
                       class="inline-flex items-center justify-center rounded-md border border-line-strong bg-parchment px-4 py-2 text-xs font-bold uppercase tracking-widest text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-surface-muted">
                        Editar perfil
                    </a>
                </x-slot>
            </x-encabezado-pagina>

            <x-estado-lector :estado="$estado" />
        </div>
    </div>
</x-app-layout>
