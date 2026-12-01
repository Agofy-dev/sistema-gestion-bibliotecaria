<section class="space-y-6">
    <header>
        <h2 class="text-lg font-medium font-serif text-ink">
            {{ __('Eliminar cuenta') }}
        </h2>

        <p class="mt-1 text-sm text-muted">
            {{ __('Una vez que se elimine su cuenta, todos sus recursos y datos se borrarán de forma permanente. Antes de eliminarla, descargue cualquier información que desee conservar.') }}
        </p>
    </header>

    <x-danger-button
        x-data=""
        x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
    >{{ __('Eliminar cuenta') }}</x-danger-button>

    <x-modal name="confirm-user-deletion" :show="$errors->eliminacionUsuario->isNotEmpty()" focusable>
        <form method="post" action="{{ route('perfil.eliminar') }}" class="p-6">
            @csrf
            @method('delete')

            <h2 class="text-lg font-medium font-serif text-ink">
                {{ __('¿Estás seguro de que quieres eliminar tu cuenta?') }}
            </h2>

            <p class="mt-1 text-sm text-muted">
                {{ __('Una vez que se elimine su cuenta, todos sus recursos y datos se borrarán de forma permanente. Por favor, ingrese su contraseña para confirmar que desea eliminar permanentemente su cuenta.') }}
            </p>

            <div class="mt-6">
                <x-input-label for="password" value="{{ __('Contraseña') }}" class="sr-only" />

                <x-text-input
                    id="password"
                    name="password"
                    type="password"
                    class="mt-1 block w-3/4"
                    required
                    autocomplete="current-password"
                    :aria-describedby="$errors->eliminacionUsuario->has('password') ? 'password-error' : null"
                    aria-invalid="{{ $errors->eliminacionUsuario->has('password') ? 'true' : 'false' }}"
                />

                <x-input-error :messages="$errors->eliminacionUsuario->get('password')" id="password-error" class="mt-2" />
            </div>

            <div class="mt-6 flex justify-end">
                <x-secondary-button x-on:click="$dispatch('close')">
                    {{ __('Cancelar') }}
                </x-secondary-button>

                <x-danger-button class="ms-3">
                    {{ __('Eliminar cuenta') }}
                </x-danger-button>
            </div>
        </form>
    </x-modal>
</section>
