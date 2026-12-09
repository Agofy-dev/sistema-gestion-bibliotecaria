<x-app-layout>
    @php
        $patronNombre = \App\Support\PatronesValidacion::NOMBRE_HTML;
        $patronCedula = \App\Support\PatronesValidacion::CEDULA_HTML;
        $patronTelefono = \App\Support\PatronesValidacion::TELEFONO_HTML;
    @endphp

    <div class="min-h-screen bg-paper py-8 sm:py-10">
        <div class="mx-auto max-w-4xl space-y-6 px-4 sm:px-6 lg:px-8">

            <x-encabezado-pagina
                eyebrow="Administración"
                title="Crear Nuevo Usuario"
                description="Complete los campos requeridos para registrar un nuevo usuario en la plataforma.">
            </x-encabezado-pagina>

            <x-panel :padded="false" class="p-6 sm:p-8">
                <form method="POST" action="{{ route('usuarios.guardar') }}" class="space-y-6">
                    @csrf

                    {{-- Nombres --}}
                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                        <div>
                            <label for="primer_nombre" class="block text-xs font-bold uppercase tracking-wider text-coffee">Primer Nombre *</label>
                            <x-text-input id="primer_nombre" name="primer_nombre" type="text" value="{{ old('primer_nombre') }}" class="mt-1 block w-full" required autofocus
                                autocomplete="given-name" maxlength="255" pattern="{{ $patronNombre }}" title="Solo letras, espacios, guion y apóstrofo."
                                :aria-describedby="$errors->has('primer_nombre') ? 'primer_nombre-error' : null"
                                aria-invalid="{{ $errors->has('primer_nombre') ? 'true' : 'false' }}" />
                            <x-input-error :messages="$errors->get('primer_nombre')" name="primer_nombre" class="mt-2" />
                        </div>

                        <div>
                            <label for="segundo_nombre" class="block text-xs font-bold uppercase tracking-wider text-coffee">Segundo Nombre</label>
                            <x-text-input id="segundo_nombre" name="segundo_nombre" type="text" value="{{ old('segundo_nombre') }}" class="mt-1 block w-full"
                                autocomplete="additional-name" maxlength="255" pattern="{{ $patronNombre }}" title="Solo letras, espacios, guion y apóstrofo."
                                :aria-describedby="$errors->has('segundo_nombre') ? 'second_primer_nombre-error' : null"
                                aria-invalid="{{ $errors->has('segundo_nombre') ? 'true' : 'false' }}" />
                            <x-input-error :messages="$errors->get('segundo_nombre')" name="segundo_nombre" class="mt-2" />
                        </div>
                    </div>

                    {{-- Apellidos --}}
                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                        <div>
                            <label for="primer_apellido" class="block text-xs font-bold uppercase tracking-wider text-coffee">Primer Apellido *</label>
                            <x-text-input id="primer_apellido" name="primer_apellido" type="text" value="{{ old('primer_apellido') }}" class="mt-1 block w-full" required
                                autocomplete="family-name" maxlength="255" pattern="{{ $patronNombre }}" title="Solo letras, espacios, guion y apóstrofo."
                                :aria-describedby="$errors->has('primer_apellido') ? 'last_primer_nombre-error' : null"
                                aria-invalid="{{ $errors->has('primer_apellido') ? 'true' : 'false' }}" />
                            <x-input-error :messages="$errors->get('primer_apellido')" name="primer_apellido" class="mt-2" />
                        </div>

                        <div>
                            <label for="segundo_apellido" class="block text-xs font-bold uppercase tracking-wider text-coffee">Segundo Apellido</label>
                            <x-text-input id="segundo_apellido" name="segundo_apellido" type="text" value="{{ old('segundo_apellido') }}" class="mt-1 block w-full"
                                autocomplete="family-name" maxlength="255" pattern="{{ $patronNombre }}" title="Solo letras, espacios, guion y apóstrofo."
                                :aria-describedby="$errors->has('segundo_apellido') ? 'second_last_primer_nombre-error' : null"
                                aria-invalid="{{ $errors->has('segundo_apellido') ? 'true' : 'false' }}" />
                            <x-input-error :messages="$errors->get('segundo_apellido')" name="segundo_apellido" class="mt-2" />
                        </div>
                    </div>

                    {{-- Cédula y Teléfono --}}
                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                        <div>
                            <label for="cedula" class="block text-xs font-bold uppercase tracking-wider text-coffee">Cédula *</label>
                            <x-text-input id="cedula" name="cedula" type="text" value="{{ old('cedula') }}" class="mt-1 block w-full" required
                                autocomplete="off" inputmode="text" maxlength="20" pattern="{{ $patronCedula }}" title="Formato venezolano: V-12345678 o 12345678."
                                :aria-describedby="$errors->has('cedula') ? 'cedula-error' : null"
                                aria-invalid="{{ $errors->has('cedula') ? 'true' : 'false' }}" />
                            <x-input-error :messages="$errors->get('cedula')" name="cedula" class="mt-2" />
                        </div>

                        <div>
                            <label for="telefono" class="block text-xs font-bold uppercase tracking-wider text-coffee">Teléfono</label>
                            <x-text-input id="telefono" name="telefono" type="tel" value="{{ old('telefono') }}" class="mt-1 block w-full"
                                autocomplete="tel" inputmode="tel" maxlength="20" pattern="{{ $patronTelefono }}" title="Móvil venezolano: 0414-1234567."
                                :aria-describedby="$errors->has('telefono') ? 'telefono-error' : null"
                                aria-invalid="{{ $errors->has('telefono') ? 'true' : 'false' }}" />
                            <x-input-error :messages="$errors->get('telefono')" name="telefono" class="mt-2" />
                        </div>
                    </div>

                    {{-- Correo Electrónico y Contraseña --}}
                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                        <div>
                            <label for="email" class="block text-xs font-bold uppercase tracking-wider text-coffee">Correo Electrónico *</label>
                            <x-text-input id="email" name="email" type="email" value="{{ old('email') }}" class="mt-1 block w-full" required
                                autocomplete="email" inputmode="email" maxlength="255"
                                :aria-describedby="$errors->has('email') ? 'email-error' : null"
                                aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}" />
                            <x-input-error :messages="$errors->get('email')" name="email" class="mt-2" />
                        </div>

                        <div>
                            <label for="password" class="block text-xs font-bold uppercase tracking-wider text-coffee">Contraseña *</label>
                            <x-text-input id="password" name="password" type="password" class="mt-1 block w-full" required autocomplete="new-password"
                                :aria-describedby="$errors->has('password') ? 'password-error' : null"
                                aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}" />
                            <x-input-error :messages="$errors->get('password')" name="password" class="mt-2" />
                        </div>

                        <div>
                            <label for="password_confirmation" class="block text-xs font-bold uppercase tracking-wider text-coffee">Confirmar Contraseña *</label>
                            <x-text-input id="password_confirmation" name="password_confirmation" type="password" class="mt-1 block w-full" required autocomplete="new-password"
                                :aria-describedby="$errors->has('password_confirmation') ? 'password_confirmation-error' : null"
                                aria-invalid="{{ $errors->has('password_confirmation') ? 'true' : 'false' }}" />
                            <x-input-error :messages="$errors->get('password_confirmation')" name="password_confirmation" class="mt-2" />
                        </div>
                    </div>

                    {{-- Rol de Usuario (selector solo para SuperAdmin) --}}
                    @if (Auth::user()->tieneRol('superadmin'))
                        <div>
                            <label for="rol_id" class="block text-xs font-bold uppercase tracking-wider text-coffee">Rol de Usuario *</label>
                            <select id="rol_id" name="rol_id" required
                                @if ($errors->has('rol_id')) aria-describedby="rol_id-error" @endif
                                aria-invalid="{{ $errors->has('rol_id') ? 'true' : 'false' }}"
                                class="mt-1 block w-full rounded-md border-line-strong bg-parchment text-sm text-ink shadow-sm focus:border-coffee focus:ring-coffee">
                                <option value="" disabled {{ old('rol_id') ? '' : 'selected' }}>Seleccione un rol...</option>
                                @foreach ($roles as $rol)
                                    <option value="{{ $rol->id }}" {{ old('rol_id') == $rol->id ? 'selected' : '' }}>
                                        {{ $rol->nombre }}
                                    </option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('rol_id')" name="rol_id" class="mt-2" />
                        </div>
                    @else
                        <input type="hidden" name="rol_id" value="{{ $lectorRole->id }}">
                        <div class="rounded-md border border-line bg-surface-muted p-3 text-xs text-muted">
                            <div class="flex items-start gap-2">
                                <svg class="mt-0.5 h-4 w-4 shrink-0 text-coffee" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <p>
                                    El usuario será registrado automáticamente con el rol de
                                    <strong class="font-semibold text-ink">Lector</strong>.
                                    Solamente el SuperAdmin del sistema posee privilegios para otorgar otros roles.
                                </p>
                            </div>
                        </div>
                    @endif

                    {{-- Botones --}}
                    <div class="flex flex-wrap items-center justify-end gap-4 border-t border-line pt-4">
                        <a href="{{ route('usuarios.listar') }}"
                            class="inline-flex items-center rounded-md border border-line-strong bg-parchment px-4 py-2 text-xs font-bold uppercase tracking-wider text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-surface-muted hover:text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment">
                            Cancelar
                        </a>

                        <button type="submit"
                            class="inline-flex items-center rounded-md bg-primary px-5 py-2.5 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment active:bg-primary-active">
                            Guardar Usuario
                        </button>
                    </div>
                </form>
            </x-panel>

        </div>
    </div>
</x-app-layout>
