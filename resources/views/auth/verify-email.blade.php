<x-guest-layout title="Verificar correo electrónico">
    <div class="mb-5 text-center">
        <h1 class="font-serif text-xl font-bold text-ink">Verifica tu correo electrónico</h1>
        <p class="mt-1 text-sm text-muted">Solo falta un paso para activar tu cuenta.</p>
    </div>

    <div class="mb-4 text-sm leading-relaxed text-ink">
        {{ __('Gracias por registrarte. Antes de comenzar, verifica tu dirección de correo electrónico haciendo clic en el enlace que acabamos de enviarte. Si no recibiste el correo, con gusto te enviaremos otro.') }}
    </div>

    @if (session('status') == 'verification-link-sent')
        <div class="mb-4 rounded-md border border-success-line bg-success-soft px-3 py-2 text-sm font-medium text-success" role="status">
            {{ __('Se envió un nuevo enlace de verificación a la dirección de correo que registraste.') }}
        </div>
    @endif

    <div class="mt-6 flex flex-col space-y-3">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf

            <x-primary-button class="w-full justify-center py-3">
                {{ __('Reenviar correo de verificación') }}
            </x-primary-button>
        </form>

        <form method="POST" action="{{ route('logout') }}" class="text-right">
            @csrf

            <button type="submit" class="rounded-md text-sm font-medium text-coffee underline hover:text-ink focus:outline-none focus:ring-2 focus:ring-coffee focus:ring-offset-2">
                {{ __('Cerrar sesión') }}
            </button>
        </form>
    </div>
</x-guest-layout>
