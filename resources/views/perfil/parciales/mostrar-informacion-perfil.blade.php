<section>
    <header>
        <h2 class="text-lg font-medium font-serif text-ink">
            {{ __('Información del Perfil') }}
        </h2>

        <p class="mt-1 text-sm text-muted">
            {{ __('Consulta tus datos registrados en la biblioteca. Para modificarlos usa el formulario de actualización.') }}
        </p>
    </header>

    <dl class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-4">
        <div class="bg-paper border border-line rounded-lg p-3 shadow-sm">
            <dt class="text-xs font-semibold uppercase tracking-wider text-muted">{{ __('Primer Nombre') }}</dt>
            <dd class="mt-1 text-sm font-medium text-ink">{{ $usuario->primer_nombre }}</dd>
        </div>

        <div class="bg-paper border border-line rounded-lg p-3 shadow-sm">
            <dt class="text-xs font-semibold uppercase tracking-wider text-muted">{{ __('Segundo Nombre') }}</dt>
            <dd class="mt-1 text-sm font-medium text-ink">{{ $usuario->segundo_nombre ?: '—' }}</dd>
        </div>

        <div class="bg-paper border border-line rounded-lg p-3 shadow-sm">
            <dt class="text-xs font-semibold uppercase tracking-wider text-muted">{{ __('Primer Apellido') }}</dt>
            <dd class="mt-1 text-sm font-medium text-ink">{{ $usuario->primer_apellido }}</dd>
        </div>

        <div class="bg-paper border border-line rounded-lg p-3 shadow-sm">
            <dt class="text-xs font-semibold uppercase tracking-wider text-muted">{{ __('Segundo Apellido') }}</dt>
            <dd class="mt-1 text-sm font-medium text-ink">{{ $usuario->segundo_apellido ?: '—' }}</dd>
        </div>

        <div class="bg-paper border border-line rounded-lg p-3 shadow-sm">
            <dt class="text-xs font-semibold uppercase tracking-wider text-muted">{{ __('Cédula') }}</dt>
            <dd class="mt-1 text-sm font-medium text-ink">{{ $usuario->cedula }}</dd>
        </div>

        <div class="bg-paper border border-line rounded-lg p-3 shadow-sm">
            <dt class="text-xs font-semibold uppercase tracking-wider text-muted">{{ __('Teléfono') }}</dt>
            <dd class="mt-1 text-sm font-medium text-ink">{{ $usuario->telefono ?: '—' }}</dd>
        </div>

        <div class="sm:col-span-2 bg-paper border border-line rounded-lg p-3 shadow-sm">
            <dt class="text-xs font-semibold uppercase tracking-wider text-muted">{{ __('Correo') }}</dt>
            <dd class="mt-1 text-sm font-medium text-ink">{{ $usuario->email }}</dd>
        </div>
    </dl>

    @if ($usuario instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $usuario->hasVerifiedEmail())
        <p class="mt-4 text-sm text-muted">
            {{ __('Tu dirección de correo no está verificada.') }}
        </p>
    @endif
</section>
