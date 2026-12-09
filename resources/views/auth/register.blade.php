<x-guest-layout title="Crear cuenta" ancho="max-w-[600px]" :compacta="true">
    @php
        $patronNombre = \App\Support\PatronesValidacion::NOMBRE_HTML;
        $patronCedula = \App\Support\PatronesValidacion::CEDULA_HTML;
        $patronTelefono = \App\Support\PatronesValidacion::TELEFONO_HTML;
    @endphp

    <div class="mb-4 text-center">
        <h1 class="font-serif text-xl font-bold text-ink">Crear cuenta</h1>
        <p class="mt-1 text-xs text-muted">Registra tus datos para solicitar el acceso a la biblioteca.</p>
    </div>

    <form method="POST" action="{{ route('register') }}">
        @csrf

        <div class="grid grid-cols-1 gap-x-4 gap-y-3 sm:grid-cols-2">
            <!-- Primer Nombre -->
            <div>
                <x-input-label for="name" :value="__('Primer Nombre')" />
                <x-text-input
                    id="primer_nombre"
                    class="block mt-1 w-full"
                    type="text"
                    name="primer_nombre"
                    :value="old('primer_nombre')"
                    placeholder="Primer nombre"
                    required
                    autofocus
                    autocomplete="given-name"
                    maxlength="255"
                    pattern="{{ $patronNombre }}"
                    title="Solo letras, espacios, guion y apóstrofo."
                    aria-describedby="primer_nombre-error"
                    aria-invalid="{{ $errors->has('primer_nombre') ? 'true' : 'false' }}"
                />
                <div id="primer_nombre-error">
                    <x-input-error :messages="$errors->get('primer_nombre')" class="mt-2" />
                </div>
            </div>

            <!-- Primer Apellido -->
            <div>
                <x-input-label for="primer_apellido" :value="__('Primer Apellido')" />
                <x-text-input
                    id="primer_apellido"
                    class="block mt-1 w-full"
                    type="text"
                    name="primer_apellido"
                    :value="old('primer_apellido')"
                    placeholder="Primer apellido"
                    required
                    autocomplete="family-name"
                    maxlength="255"
                    pattern="{{ $patronNombre }}"
                    title="Solo letras, espacios, guion y apóstrofo."
                    aria-describedby="primer_apellido-error"
                    aria-invalid="{{ $errors->has('primer_apellido') ? 'true' : 'false' }}"
                />
                <div id="primer_apellido-error">
                    <x-input-error :messages="$errors->get('primer_apellido')" class="mt-2" />
                </div>
            </div>

            <!-- Segundo Nombre -->
            <div>
                <x-input-label for="segundo_nombre" :value="__('Segundo Nombre')" />
                <x-text-input
                    id="segundo_nombre"
                    class="block mt-1 w-full"
                    type="text"
                    name="segundo_nombre"
                    :value="old('segundo_nombre')"
                    placeholder="Segundo nombre"
                    required
                    autocomplete="additional-name"
                    maxlength="255"
                    pattern="{{ $patronNombre }}"
                    title="Solo letras, espacios, guion y apóstrofo."
                    aria-describedby="segundo_nombre-error"
                    aria-invalid="{{ $errors->has('segundo_nombre') ? 'true' : 'false' }}"
                />
                <div id="segundo_nombre-error">
                    <x-input-error :messages="$errors->get('segundo_nombre')" class="mt-2" />
                </div>
            </div>

            <!-- Segundo Apellido -->
            <div>
                <x-input-label for="segundo_apellido" :value="__('Segundo Apellido')" />
                <x-text-input
                    id="segundo_apellido"
                    class="block mt-1 w-full"
                    type="text"
                    name="segundo_apellido"
                    :value="old('segundo_apellido')"
                    placeholder="Segundo apellido"
                    required
                    autocomplete="family-name"
                    maxlength="255"
                    pattern="{{ $patronNombre }}"
                    title="Solo letras, espacios, guion y apóstrofo."
                    aria-describedby="segundo_apellido-error"
                    aria-invalid="{{ $errors->has('segundo_apellido') ? 'true' : 'false' }}"
                />
                <div id="segundo_apellido-error">
                    <x-input-error :messages="$errors->get('segundo_apellido')" class="mt-2" />
                </div>
            </div>

            <!-- Cédula de Identidad -->
            <div>
                <x-input-label for="cedula" :value="__('Cédula')" />
                <x-text-input
                    id="cedula"
                    class="block mt-1 w-full"
                    type="text"
                    name="cedula"
                    :value="old('cedula')"
                    placeholder="V-12345678"
                    required
                    autocomplete="off"
                    inputmode="text"
                    maxlength="20"
                    pattern="{{ $patronCedula }}"
                    title="Formato venezolano: V-12345678 o 12345678."
                    aria-describedby="cedula-error"
                    aria-invalid="{{ $errors->has('cedula') ? 'true' : 'false' }}"
                />
                <div id="cedula-error">
                    <x-input-error :messages="$errors->get('cedula')" class="mt-2" />
                </div>
            </div>

            <!-- Teléfono de Contacto (opcional) -->
            <div>
                <x-input-label for="telefono" :value="__('Teléfono (opcional)')" />
                <x-text-input
                    id="telefono"
                    class="block mt-1 w-full"
                    type="tel"
                    name="telefono"
                    :value="old('telefono')"
                    placeholder="0414-0000000"
                    autocomplete="tel"
                    inputmode="tel"
                    maxlength="20"
                    pattern="{{ $patronTelefono }}"
                    title="Móvil venezolano: 0414-1234567."
                    aria-describedby="telefono-error"
                    aria-invalid="{{ $errors->has('telefono') ? 'true' : 'false' }}"
                />
                <div id="telefono-error">
                    <x-input-error :messages="$errors->get('telefono')" class="mt-2" />
                </div>
            </div>

            <!-- Correo Electrónico (ancho completo) -->
            <div class="sm:col-span-2">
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
            <div>
                <x-input-label for="password" :value="__('Contraseña')" />
                <x-text-input
                    id="password"
                    class="block mt-1 w-full"
                    type="password"
                    name="password"
                    placeholder="Crea una contraseña"
                    required
                    minlength="8"
                    autocomplete="new-password"
                    aria-describedby="password-help password-error"
                    aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                />
                <p id="password-help" class="mt-1 text-[11px] text-muted">Mínimo 8 caracteres.</p>
                <div id="password-error">
                    <x-input-error :messages="$errors->get('password')" class="mt-2" />
                </div>
            </div>

            <!-- Confirmar Contraseña -->
            <div>
                <x-input-label for="password_confirmation" :value="__('Confirmar Contraseña')" />
                <x-text-input
                    id="password_confirmation"
                    class="block mt-1 w-full"
                    type="password"
                    name="password_confirmation"
                    placeholder="Repite tu contraseña"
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
        </div>

        <!-- Botones y Acciones -->
        <div class="mt-4 flex flex-col items-center">
            <x-primary-button class="w-full justify-center py-2.5">
                {{ __('Registrar') }}
            </x-primary-button>

            <a class="mt-3 rounded-md text-xs font-medium text-coffee underline hover:text-ink focus:outline-none focus:ring-2 focus:ring-coffee focus:ring-offset-2"
                href="{{ route('login') }}">
                {{ __('¿Ya tienes cuenta? Inicia sesión') }}
            </a>
        </div>
    </form>
</x-guest-layout>
