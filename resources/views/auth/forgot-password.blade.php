<x-guest-layout title="Recuperar contraseña">
    <div class="mb-5 text-center">
        <h1 class="font-serif text-xl font-bold text-ink">Recuperar contraseña</h1>
        <p class="mt-1 text-sm text-muted">Te enviaremos un enlace para crear una nueva contraseña.</p>
    </div>

    <!-- Estado de la sesión -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}">
        @csrf

        <!-- Correo Electrónico -->
        <div>
            <x-input-label for="email" :value="__('Correo Electrónico')" />
            <x-text-input
                id="email"
                class="block mt-1 w-full"
                type="email"
                name="email"
                :value="old('email')"
                placeholder="correo@ejemplo.com"
                required
                autofocus
                autocomplete="username"
                inputmode="email"
                aria-describedby="email-error"
                aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
            />
            <div id="email-error">
                <x-input-error :messages="$errors->get('email')" class="mt-2" />
            </div>
        </div>

        <!-- Acciones -->
        <div class="mt-6 flex flex-col space-y-3">
            <x-primary-button class="w-full justify-center py-3">
                {{ __('Enviar enlace de recuperación') }}
            </x-primary-button>

            <div class="text-right">
                <a class="rounded-md text-sm font-medium text-coffee underline hover:text-ink focus:outline-none focus:ring-2 focus:ring-coffee focus:ring-offset-2" href="{{ route('login') }}">
                    {{ __('Volver al inicio de sesión') }}
                </a>
            </div>
        </div>
    </form>
</x-guest-layout>
