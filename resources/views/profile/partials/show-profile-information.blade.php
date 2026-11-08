<section>
    <header>
        <h2 class="text-lg font-medium text-gray-900">
            {{ __('Información del Perfil') }}
        </h2>

        <p class="mt-1 text-sm text-gray-600">
            {{ __('Consulta tus datos registrados en la biblioteca. Para modificarlos usa el formulario de actualización.') }}
        </p>
    </header>

    <dl class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-4">
        <div class="bg-[#f7f5f0] border border-[#e2dcce] rounded-lg p-3 shadow-sm">
            <dt class="text-xs font-semibold uppercase tracking-wider text-[#7c735a]">{{ __('Primer Nombre') }}</dt>
            <dd class="mt-1 text-sm font-medium text-[#373222]">{{ $user->name }}</dd>
        </div>

        <div class="bg-[#f7f5f0] border border-[#e2dcce] rounded-lg p-3 shadow-sm">
            <dt class="text-xs font-semibold uppercase tracking-wider text-[#7c735a]">{{ __('Segundo Nombre') }}</dt>
            <dd class="mt-1 text-sm font-medium text-[#373222]">{{ $user->second_name ?: '—' }}</dd>
        </div>

        <div class="bg-[#f7f5f0] border border-[#e2dcce] rounded-lg p-3 shadow-sm">
            <dt class="text-xs font-semibold uppercase tracking-wider text-[#7c735a]">{{ __('Primer Apellido') }}</dt>
            <dd class="mt-1 text-sm font-medium text-[#373222]">{{ $user->last_name }}</dd>
        </div>

        <div class="bg-[#f7f5f0] border border-[#e2dcce] rounded-lg p-3 shadow-sm">
            <dt class="text-xs font-semibold uppercase tracking-wider text-[#7c735a]">{{ __('Segundo Apellido') }}</dt>
            <dd class="mt-1 text-sm font-medium text-[#373222]">{{ $user->second_last_name ?: '—' }}</dd>
        </div>

        <div class="bg-[#f7f5f0] border border-[#e2dcce] rounded-lg p-3 shadow-sm">
            <dt class="text-xs font-semibold uppercase tracking-wider text-[#7c735a]">{{ __('Cédula') }}</dt>
            <dd class="mt-1 text-sm font-medium text-[#373222]">{{ $user->cedula }}</dd>
        </div>

        <div class="bg-[#f7f5f0] border border-[#e2dcce] rounded-lg p-3 shadow-sm">
            <dt class="text-xs font-semibold uppercase tracking-wider text-[#7c735a]">{{ __('Teléfono') }}</dt>
            <dd class="mt-1 text-sm font-medium text-[#373222]">{{ $user->telefono ?: '—' }}</dd>
        </div>

        <div class="sm:col-span-2 bg-[#f7f5f0] border border-[#e2dcce] rounded-lg p-3 shadow-sm">
            <dt class="text-xs font-semibold uppercase tracking-wider text-[#7c735a]">{{ __('Correo') }}</dt>
            <dd class="mt-1 text-sm font-medium text-[#373222]">{{ $user->email }}</dd>
        </div>
    </dl>

    @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
        <p class="mt-4 text-sm text-[#7c735a]">
            {{ __('Tu dirección de correo no está verificada.') }}
        </p>
    @endif
</section>
