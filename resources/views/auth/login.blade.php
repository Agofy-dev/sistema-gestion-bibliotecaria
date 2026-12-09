<x-guest-layout title="Iniciar sesión">
    <div class="mb-5 text-center">
        <h1 class="font-serif text-xl font-bold text-ink">Iniciar sesión</h1>
        <p class="mt-1 text-sm text-muted">Ingresa tus credenciales para acceder al sistema.</p>
    </div>

    <!-- Estado de la sesión -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}">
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
                autocomplete="username"
                inputmode="email"
                maxlength="255"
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
                required
                autocomplete="current-password"
                placeholder="Ingresa tu contraseña"
                aria-describedby="password-error"
                aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
            />
            <div id="password-error">
                <x-input-error :messages="$errors->get('password')" class="mt-2" />
            </div>
        </div>

        <!-- Recordarme -->
        <div class="mt-4">
            <label for="remember_me" class="inline-flex items-center gap-2 text-sm text-coffee">
                <input
                    id="remember_me"
                    type="checkbox"
                    name="remember"
                    class="rounded border-line-strong bg-parchment text-primary shadow-sm focus:ring-2 focus:ring-coffee focus:ring-offset-0"
                >
                <span>{{ __('Recordarme') }}</span>
            </label>
        </div>

        <!-- Acciones -->
        <div class="mt-6 flex flex-col space-y-3">
            <x-primary-button class="w-full justify-center py-3">
                {{ __('Iniciar sesión') }}
            </x-primary-button>

            @if (Route::has('password.request'))
                <div class="text-right">
                    <a class="rounded-md text-sm font-medium text-coffee underline hover:text-ink focus:outline-none focus:ring-2 focus:ring-coffee focus:ring-offset-2" href="{{ route('password.request') }}">
                        {{ __('¿Olvidaste tu contraseña?') }}
                    </a>
                </div>
            @endif
        </div>
    </form>

    @if (Route::has('register'))
        <p class="mt-6 text-center text-sm text-muted">
            ¿Aún no tienes cuenta?
            <a href="{{ route('register') }}"
               class="font-semibold text-coffee underline-offset-2 transition hover:text-ink hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">
                Crear cuenta
            </a>
        </p>
    @endif
</x-guest-layout>
