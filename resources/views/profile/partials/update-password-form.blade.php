<section>
    <header>
        <h2 class="text-lg font-medium font-serif text-ink">
            {{ __('Actualizar Contraseña') }}
        </h2>

        <p class="mt-1 text-sm text-muted">
            {{ __('Asegúrate de que tu cuenta esté utilizando una contraseña larga y aleatoria para mantenerla segura.') }}
        </p>
    </header>

    <form method="post" action="{{ route('password.update') }}" class="mt-6 space-y-6">
        @csrf
        @method('put')

        <div>
            <x-input-label for="update_password_current_password" :value="__('Contraseña Actual')" />
            <x-text-input id="update_password_current_password" name="current_password" type="password" class="mt-1 block w-full" autocomplete="current-password" placeholder="Escribe tu contraseña actual"
                :aria-describedby="$errors->updatePassword->has('current_password') ? 'update_password_current_password-error' : null"
                aria-invalid="{{ $errors->updatePassword->has('current_password') ? 'true' : 'false' }}" />
            <x-input-error :messages="$errors->updatePassword->get('current_password')" id="update_password_current_password-error" class="mt-2" />
        </div>

        <div>
            <x-input-label for="update_password_password" :value="__('Nueva Contraseña')" />
            <x-text-input id="update_password_password" name="password" type="password" class="mt-1 block w-full" autocomplete="new-password" placeholder="Escribe tu nueva contraseña"
                :aria-describedby="$errors->updatePassword->has('password') ? 'update_password_password-error' : null"
                aria-invalid="{{ $errors->updatePassword->has('password') ? 'true' : 'false' }}" />
            <x-input-error :messages="$errors->updatePassword->get('password')" id="update_password_password-error" class="mt-2" />
        </div>

        <div>
            <x-input-label for="update_password_password_confirmation" :value="__('Confirmar Contraseña')" />
            <x-text-input id="update_password_password_confirmation" name="password_confirmation" type="password" class="mt-1 block w-full" autocomplete="new-password" placeholder="Confirma tu nueva contraseña"
                :aria-describedby="$errors->updatePassword->has('password_confirmation') ? 'update_password_password_confirmation-error' : null"
                aria-invalid="{{ $errors->updatePassword->has('password_confirmation') ? 'true' : 'false' }}" />
            <x-input-error :messages="$errors->updatePassword->get('password_confirmation')" id="update_password_password_confirmation-error" class="mt-2" />
        </div>

        <div class="flex items-center gap-4">
            <x-primary-button>{{ __('Guardar') }}</x-primary-button>
        </div>
    </form>
</section>
