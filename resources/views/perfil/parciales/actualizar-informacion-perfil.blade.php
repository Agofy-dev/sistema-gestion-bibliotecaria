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

    <form method="post" action="{{ route('perfil.actualizar') }}" class="mt-6 space-y-6" autocomplete="off">
        @csrf
        @method('patch')

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <x-input-label for="primer_nombre" :value="__('Primer Nombre')" />
                <x-text-input id="primer_nombre" name="primer_nombre" type="text" class="mt-1 block w-full" :value="old('primer_nombre', $usuario->primer_nombre)" required autofocus autocomplete="off" placeholder="Escribe tu Primer Nombre"
                    :aria-describedby="$errors->has('primer_nombre') ? 'primer_nombre-error' : null"
                    aria-invalid="{{ $errors->has('primer_nombre') ? 'true' : 'false' }}" />
                <x-input-error class="mt-2" :messages="$errors->get('primer_nombre')" name="primer_nombre" />
            </div>

            <div>
                <x-input-label for="segundo_nombre" :value="__('Segundo Nombre')" />
                <x-text-input id="segundo_nombre" name="segundo_nombre" type="text" class="mt-1 block w-full" :value="old('segundo_nombre', $usuario->segundo_nombre)" autocomplete="off" placeholder="Escribe tu Segundo Nombre"
                    :aria-describedby="$errors->has('segundo_nombre') ? 'second_primer_nombre-error' : null"
                    aria-invalid="{{ $errors->has('segundo_nombre') ? 'true' : 'false' }}" />
                <x-input-error class="mt-2" :messages="$errors->get('segundo_nombre')" name="segundo_nombre" />
            </div>

            <div>
                <x-input-label for="primer_apellido" :value="__('Primer Apellido')" />
                <x-text-input id="primer_apellido" name="primer_apellido" type="text" class="mt-1 block w-full" :value="old('primer_apellido', $usuario->primer_apellido)" required autocomplete="off" placeholder="Escribe tu Primer Apellido"
                    :aria-describedby="$errors->has('primer_apellido') ? 'last_primer_nombre-error' : null"
                    aria-invalid="{{ $errors->has('primer_apellido') ? 'true' : 'false' }}" />
                <x-input-error class="mt-2" :messages="$errors->get('primer_apellido')" name="primer_apellido" />
            </div>

            <div>
                <x-input-label for="segundo_apellido" :value="__('Segundo Apellido')" />
                <x-text-input id="segundo_apellido" name="segundo_apellido" type="text" class="mt-1 block w-full" :value="old('segundo_apellido', $usuario->segundo_apellido)" autocomplete="off" placeholder="Escribe tu Segundo Apellido"
                    :aria-describedby="$errors->has('segundo_apellido') ? 'second_last_primer_nombre-error' : null"
                    aria-invalid="{{ $errors->has('segundo_apellido') ? 'true' : 'false' }}" />
                <x-input-error class="mt-2" :messages="$errors->get('segundo_apellido')" name="segundo_apellido" />
            </div>

            <div>
                <x-input-label for="cedula" :value="__('Cédula')" />
                <x-text-input id="cedula" name="cedula" type="text" class="mt-1 block w-full" :value="old('cedula', $usuario->cedula)" required autocomplete="off" placeholder="Cédula"
                    :aria-describedby="$errors->has('cedula') ? 'cedula-error' : null"
                    aria-invalid="{{ $errors->has('cedula') ? 'true' : 'false' }}" />
                <x-input-error class="mt-2" :messages="$errors->get('cedula')" name="cedula" />
            </div>

            <div>
                <x-input-label for="telefono" :value="__('Teléfono')" />
                <x-text-input id="telefono" name="telefono" type="text" class="mt-1 block w-full" :value="old('telefono', $usuario->telefono)" required autocomplete="off" placeholder="Teléfono"
                    :aria-describedby="$errors->has('telefono') ? 'telefono-error' : null"
                    aria-invalid="{{ $errors->has('telefono') ? 'true' : 'false' }}" />
                <x-input-error class="mt-2" :messages="$errors->get('telefono')" name="telefono" />
            </div>
        </div>

        <div>
            <x-input-label for="email" :value="__('Correo')" />
            <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email', $usuario->email)" required autocomplete="off" placeholder="Escribe tu Correo Electrónico"
                :aria-describedby="$errors->has('email') ? 'email-error' : null"
                aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}" />
            <x-input-error class="mt-2" :messages="$errors->get('email')" name="email" />

            @if ($usuario instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $usuario->hasVerifiedEmail())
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
