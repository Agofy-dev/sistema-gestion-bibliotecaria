<x-app-layout>
    <div class="min-h-screen bg-paper py-8 sm:py-10">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            @if (session('success'))
                <x-alerta type="success" :message="session('success')" />
            @endif

            @if (session('error'))
                <x-alerta type="error" :message="session('error')" />
            @endif

            <x-encabezado-pagina
                eyebrow="Cuenta"
                title="Perfil"
                description="Consulte y actualice sus datos personales, contraseña y preferencias de seguridad."
            />

            <x-panel>
                <div class="max-w-xl">
                    @include('perfil.parciales.mostrar-informacion-perfil')
                </div>
            </x-panel>

            <x-panel>
                <div class="max-w-xl">
                    @include('perfil.parciales.actualizar-informacion-perfil')
                </div>
            </x-panel>

            <x-panel>
                <div class="max-w-xl">
                    @include('perfil.parciales.actualizar-contrasena')
                </div>
            </x-panel>

            <x-panel>
                <div class="max-w-xl">
                    @include('perfil.parciales.eliminar-cuenta')
                </div>
            </x-panel>
        </div>
    </div>
</x-app-layout>
