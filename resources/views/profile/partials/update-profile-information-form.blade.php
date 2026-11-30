<section>
    <header>
        <h2 class="text-lg font-medium font-serif text-ink">
            {{ __('Actualizar Información del Perfil') }}
        </h2>

        <p class="mt-1 text-sm text-muted">
            {{ __("Actualiza la información de tu perfil y tu dirección de correo electrónico.") }}
        </p>
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" class="mt-6 space-y-6" autocomplete="off">
        @csrf
        @method('patch')

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <x-input-label for="name" :value="__('Primer Nombre')" />
                <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $user->name)" required autofocus autocomplete="off" placeholder="Escribe tu Primer Nombre"
                    :aria-describedby="$errors->has('name') ? 'name-error' : null"
                    aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}" />
                <x-input-error class="mt-2" :messages="$errors->get('name')" name="name" />
            </div>

            <div>
                <x-input-label for="second_name" :value="__('Segundo Nombre')" />
                <x-text-input id="second_name" name="second_name" type="text" class="mt-1 block w-full" :value="old('second_name', $user->second_name)" autocomplete="off" placeholder="Escribe tu Segundo Nombre"
                    :aria-describedby="$errors->has('second_name') ? 'second_name-error' : null"
                    aria-invalid="{{ $errors->has('second_name') ? 'true' : 'false' }}" />
                <x-input-error class="mt-2" :messages="$errors->get('second_name')" name="second_name" />
            </div>

            <div>
                <x-input-label for="last_name" :value="__('Primer Apellido')" />
                <x-text-input id="last_name" name="last_name" type="text" class="mt-1 block w-full" :value="old('last_name', $user->last_name)" required autocomplete="off" placeholder="Escribe tu Primer Apellido"
                    :aria-describedby="$errors->has('last_name') ? 'last_name-error' : null"
                    aria-invalid="{{ $errors->has('last_name') ? 'true' : 'false' }}" />
                <x-input-error class="mt-2" :messages="$errors->get('last_name')" name="last_name" />
            </div>

            <div>
                <x-input-label for="second_last_name" :value="__('Segundo Apellido')" />
                <x-text-input id="second_last_name" name="second_last_name" type="text" class="mt-1 block w-full" :value="old('second_last_name', $user->second_last_name)" autocomplete="off" placeholder="Escribe tu Segundo Apellido"
                    :aria-describedby="$errors->has('second_last_name') ? 'second_last_name-error' : null"
                    aria-invalid="{{ $errors->has('second_last_name') ? 'true' : 'false' }}" />
                <x-input-error class="mt-2" :messages="$errors->get('second_last_name')" name="second_last_name" />
            </div>

            <div>
                <x-input-label for="cedula" :value="__('Cédula')" />
                <x-text-input id="cedula" name="cedula" type="text" class="mt-1 block w-full" :value="old('cedula', $user->cedula)" required autocomplete="off" placeholder="Cédula"
                    :aria-describedby="$errors->has('cedula') ? 'cedula-error' : null"
                    aria-invalid="{{ $errors->has('cedula') ? 'true' : 'false' }}" />
                <x-input-error class="mt-2" :messages="$errors->get('cedula')" name="cedula" />
            </div>

            <div>
                <x-input-label for="telefono" :value="__('Teléfono')" />
                <x-text-input id="telefono" name="telefono" type="text" class="mt-1 block w-full" :value="old('telefono', $user->telefono)" required autocomplete="off" placeholder="Teléfono"
                    :aria-describedby="$errors->has('telefono') ? 'telefono-error' : null"
                    aria-invalid="{{ $errors->has('telefono') ? 'true' : 'false' }}" />
                <x-input-error class="mt-2" :messages="$errors->get('telefono')" name="telefono" />
            </div>
        </div>

        <div>
            <x-input-label for="email" :value="__('Correo')" />
            <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email', $user->email)" required autocomplete="off" placeholder="Escribe tu Correo Electrónico"
                :aria-describedby="$errors->has('email') ? 'email-error' : null"
                aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}" />
            <x-input-error class="mt-2" :messages="$errors->get('email')" name="email" />

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <div>
                    <p class="text-sm mt-2 text-ink">
                        {{ __('Tu dirección de correo no está verificada.') }}

                        <button form="send-verification" class="rounded-md text-sm font-medium text-coffee underline hover:text-ink focus:outline-none focus:ring-2 focus:ring-coffee focus:ring-offset-2">
                            {{ __('Haz clic aquí para reenviar el correo de verificación.') }}
                        </button>
                    </p>

                    @if (session('status') === 'verification-link-sent')
                        <p class="mt-2 font-medium text-sm text-success">
                            {{ __('Se ha enviado un nuevo enlace de verificación a tu dirección de correo.') }}
                        </p>
                    @endif
                </div>
            @endif
        </div>

        <div class="flex items-center gap-4">
            <x-primary-button>{{ __('Guardar') }}</x-primary-button>
        </div>
    </form>
</section>
