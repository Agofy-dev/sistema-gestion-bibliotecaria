<x-guest-layout title="Restablecer contraseña">
    <div class="mb-5 text-center">
        <h1 class="font-serif text-xl font-bold text-ink">Restablecer contraseña</h1>
        <p class="mt-1 text-sm text-muted">Define una nueva contraseña para tu cuenta.</p>
    </div>

    <form method="POST" action="{{ route('password.store') }}">
        @csrf

        <!-- Token de restablecimiento -->
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <!-- Correo Electrónico -->
        <div>
            <x-input-label for="email" :value="__('Correo Electrónico')" />
            <x-text-input
                id="email"
                class="block mt-1 w-full"
                type="email"
                name="email"
                :value="old('email', $request->email)"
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

        <!-- Contraseña -->
        <div class="mt-4">
            <x-input-label for="password" :value="__('Contraseña')" />
            <x-text-input
                id="password"
                class="block mt-1 w-full"
                type="password"
                name="password"
                placeholder="Nueva contraseña"
                required
                minlength="8"
                autocomplete="new-password"
                aria-describedby="password-help password-error"
                aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
            />
            <p id="password-help" class="mt-1 text-xs text-muted">Mínimo 8 caracteres.</p>
            <div id="password-error">
                <x-input-error :messages="$errors->get('password')" class="mt-2" />
            </div>
        </div>

        <!-- Confirmar Contraseña -->
        <div class="mt-4">
            <x-input-label for="password_confirmation" :value="__('Confirmar Contraseña')" />
            <x-text-input
                id="password_confirmation"
                class="block mt-1 w-full"
                type="password"
                name="password_confirmation"
                placeholder="Repite tu nueva contraseña"
                required
                minlength="8"
                autocomplete="new-password"
                aria-describedby="password_confirmation-error"
                aria-invalid="{{ $errors->has('password_confirmation') ? 'true' : 'false' }}"
            />
            <div id="password_confirmation-error">
                <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
            </div>
        </div>

        <!-- Acciones -->
        <div class="mt-6 flex flex-col space-y-3">
            <x-primary-button class="w-full justify-center py-3">
                {{ __('Restablecer contraseña') }}
            </x-primary-button>

            <div class="text-right">
                <a class="rounded-md text-sm font-medium text-coffee underline hover:text-ink focus:outline-none focus:ring-2 focus:ring-coffee focus:ring-offset-2" href="{{ route('login') }}">
                    {{ __('Volver al inicio de sesión') }}
                </a>
            </div>
        </div>
    </form>
</x-guest-layout>
