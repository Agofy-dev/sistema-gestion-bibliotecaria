<x-guest-layout title="Confirmar contraseña">
    <div class="mb-5 text-center">
        <h1 class="font-serif text-xl font-bold text-ink">Confirmar contraseña</h1>
        <p class="mt-1 text-sm text-muted">Esta es un área segura del sistema. Confirma tu contraseña para continuar.</p>
    </div>

    <form method="POST" action="{{ route('password.confirm') }}">
        @csrf

        <!-- Contraseña -->
        <div>
            <x-input-label for="password" :value="__('Contraseña')" />
            <x-text-input
                id="password"
                class="block mt-1 w-full"
                type="password"
                name="password"
                placeholder="Ingresa tu contraseña"
                required
                autofocus
                autocomplete="current-password"
                aria-describedby="password-error"
                aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
            />
            <div id="password-error">
                <x-input-error :messages="$errors->get('password')" class="mt-2" />
            </div>
        </div>

        <!-- Acciones -->
        <div class="mt-6 flex flex-col space-y-3">
            <x-primary-button class="w-full justify-center py-3">
                {{ __('Confirmar') }}
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
