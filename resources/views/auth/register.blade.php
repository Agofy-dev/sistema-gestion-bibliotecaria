<x-guest-layout>
    <form method="POST" action="{{ route('register') }}">
        @csrf

        <!-- Nombres -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <x-input-label for="name" :value="__('Primer Nombre')" />
                <x-text-input 
                    id="name" 
                    class="block mt-1 w-full" 
                    type="text" 
                    name="name" 
                    :value="old('name')" 
                    placeholder="Primer nombre"
                    required 
                    autofocus 
                    autocomplete="given-name" 
                />
                <x-input-error :messages="$errors->get('name')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="second_name" :value="__('Segundo Nombre')" />
                <x-text-input 
                    id="second_name" 
                    class="block mt-1 w-full" 
                    type="text" 
                    name="second_name" 
                    :value="old('second_name')" 
                    placeholder="Segundo nombre (opcional)"
                    required 
                    autocomplete="additional-name" 
                />
                <x-input-error :messages="$errors->get('second_name')" class="mt-2" />
            </div>
        </div>

        <!-- Apellidos -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4">
            <div>
                <x-input-label for="last_name" :value="__('Primer Apellido')" />
                <x-text-input 
                    id="last_name" 
                    class="block mt-1 w-full" 
                    type="text" 
                    name="last_name" 
                    :value="old('last_name')" 
                    placeholder="Primer apellido"
                    required 
                    autocomplete="family-name" 
                />
                <x-input-error :messages="$errors->get('last_name')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="second_last_name" :value="__('Segundo Apellido')" />
                <x-text-input 
                    id="second_last_name" 
                    class="block mt-1 w-full" 
                    type="text" 
                    name="second_last_name" 
                    :value="old('second_last_name')" 
                    placeholder="Segundo apellido"
                    required 
                    autocomplete="family-name" 
                />
                <x-input-error :messages="$errors->get('second_last_name')" class="mt-2" />
            </div>
        </div>

        <!-- Cédula de Identidad -->
        <div class="mt-4">
            <x-input-label for="cedula" :value="__('Cédula')" />
            <x-text-input 
                id="cedula" 
                class="block mt-1 w-full" 
                type="text" 
                name="cedula" 
                :value="old('cedula')" 
                placeholder="V-12345678"
                required 
            />
            <x-input-error :messages="$errors->get('cedula')" class="mt-2" />
        </div>

        <!-- Teléfono de Contacto -->
        <div class="mt-4">
            <x-input-label for="telefono" :value="__('Teléfono')" />
            <x-text-input 
                id="telefono" 
                class="block mt-1 w-full" 
                type="text" 
                name="telefono" 
                :value="old('telefono')" 
                placeholder="0400-0000000"
                required 
            />
            <x-input-error :messages="$errors->get('telefono')" class="mt-2" />
        </div>

        <!-- Correo Electrónico -->
        <div class="mt-4">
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
            />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Contraseña -->
        <div class="mt-4">
            <x-input-label for="password" :value="__('Contraseña')" />
            <x-text-input 
                id="password" 
                class="block mt-1 w-full"
                type="password"
                name="password"
                placeholder="Crea una contraseña"
                required 
                autocomplete="new-password" 
            />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Confirmar Contraseña -->
        <div class="mt-4">
            <x-input-label for="password_confirmation" :value="__('Confirmar Contraseña')" />
            <x-text-input 
                id="password_confirmation" 
                class="block mt-1 w-full"
                type="password"
                name="password_confirmation" 
                placeholder="Confirma tu contraseña"
                required 
                autocomplete="new-password" 
            />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <!-- Botones y Acciones -->
        <div class="mt-6 flex flex-col space-y-3">
            <x-primary-button class="w-full justify-center py-3 !bg-[#4a432e] hover:!bg-[#373222] focus:!bg-[#373222] text-white uppercase tracking-wider font-bold">
                {{ __('REGISTRAR') }}
            </x-primary-button>

            <div class="text-right">
                <a class="underline text-sm text-[#5c3e21] hover:text-[#373222] font-medium rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#5c3e21]" href="{{ route('login') }}">
                    {{ __('¿Ya estás registrado?') }}
                </a>
            </div>
        </div>
    </form>
</x-guest-layout>