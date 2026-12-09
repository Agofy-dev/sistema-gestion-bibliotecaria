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
                title="Editar Usuario: {{ $usuario->primer_nombre }} {{ $usuario->primer_apellido }}"
                description="Modifique los datos personales, de contacto y credenciales del usuario.">
            </x-encabezado-pagina>

            <x-panel :padded="false" class="p-6 sm:p-8">
                <form method="POST" action="{{ route('usuarios.actualizar', $usuario->id) }}" class="space-y-6">
                    @csrf
                    @method('PUT')

                    {{-- Nombres --}}
                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                        <div>
                            <label for="primer_nombre" class="block text-xs font-bold uppercase tracking-wider text-coffee">Primer Nombre *</label>
                            <x-text-input id="primer_nombre" name="primer_nombre" type="text" value="{{ old('primer_nombre', $usuario->primer_nombre) }}" class="mt-1 block w-full" required autofocus
                                autocomplete="given-name" maxlength="255" pattern="{{ $patronNombre }}" title="Solo letras, espacios, guion y apóstrofo."
                                :aria-describedby="$errors->has('primer_nombre') ? 'primer_nombre-error' : null"
                                aria-invalid="{{ $errors->has('primer_nombre') ? 'true' : 'false' }}" />
                            <x-input-error :messages="$errors->get('primer_nombre')" name="primer_nombre" class="mt-2" />
                        </div>

                        <div>
                            <label for="segundo_nombre" class="block text-xs font-bold uppercase tracking-wider text-coffee">Segundo Nombre</label>
                            <x-text-input id="segundo_nombre" name="segundo_nombre" type="text" value="{{ old('segundo_nombre', $usuario->segundo_nombre) }}" class="mt-1 block w-full"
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
                            <x-text-input id="primer_apellido" name="primer_apellido" type="text" value="{{ old('primer_apellido', $usuario->primer_apellido) }}" class="mt-1 block w-full" required
                                autocomplete="family-name" maxlength="255" pattern="{{ $patronNombre }}" title="Solo letras, espacios, guion y apóstrofo."
                                :aria-describedby="$errors->has('primer_apellido') ? 'last_primer_nombre-error' : null"
                                aria-invalid="{{ $errors->has('primer_apellido') ? 'true' : 'false' }}" />
                            <x-input-error :messages="$errors->get('primer_apellido')" name="primer_apellido" class="mt-2" />
                        </div>

                        <div>
                            <label for="segundo_apellido" class="block text-xs font-bold uppercase tracking-wider text-coffee">Segundo Apellido</label>
                            <x-text-input id="segundo_apellido" name="segundo_apellido" type="text" value="{{ old('segundo_apellido', $usuario->segundo_apellido) }}" class="mt-1 block w-full"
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
                            <x-text-input id="cedula" name="cedula" type="text" value="{{ old('cedula', $usuario->cedula) }}" class="mt-1 block w-full" required
                                autocomplete="off" inputmode="text" maxlength="20" pattern="{{ $patronCedula }}" title="Formato venezolano: V-12345678 o 12345678."
                                :aria-describedby="$errors->has('cedula') ? 'cedula-error' : null"
                                aria-invalid="{{ $errors->has('cedula') ? 'true' : 'false' }}" />
                            <x-input-error :messages="$errors->get('cedula')" name="cedula" class="mt-2" />
                        </div>

                        <div>
                            <label for="telefono" class="block text-xs font-bold uppercase tracking-wider text-coffee">Teléfono</label>
                            <x-text-input id="telefono" name="telefono" type="tel" value="{{ old('telefono', $usuario->telefono) }}" class="mt-1 block w-full"
                                autocomplete="tel" inputmode="tel" maxlength="20" pattern="{{ $patronTelefono }}" title="Móvil venezolano: 0414-1234567."
                                :aria-describedby="$errors->has('telefono') ? 'telefono-error' : null"
                                aria-invalid="{{ $errors->has('telefono') ? 'true' : 'false' }}" />
                            <x-input-error :messages="$errors->get('telefono')" name="telefono" class="mt-2" />
                        </div>
                    </div>

                    {{-- Correo y Rol --}}
                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                        <div>
                            <label for="email" class="block text-xs font-bold uppercase tracking-wider text-coffee">Correo Electrónico *</label>
                            <x-text-input id="email" name="email" type="email" value="{{ old('email', $usuario->email) }}" class="mt-1 block w-full" required
                                autocomplete="email" inputmode="email" maxlength="255"
                                :aria-describedby="$errors->has('email') ? 'email-error' : null"
                                aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}" />
                            <x-input-error :messages="$errors->get('email')" name="email" class="mt-2" />
                        </div>

                        {{-- Selector de rol exclusivo para SuperAdmin --}}
                        @if (Auth::user()->tieneRol('superadmin'))
                            <div>
                                <label for="rol_id" class="block text-xs font-bold uppercase tracking-wider text-coffee">Rol de Usuario *</label>
                                <select id="rol_id" name="rol_id" required
                                    @if ($errors->has('rol_id')) aria-describedby="rol_id-error" @endif
                                    aria-invalid="{{ $errors->has('rol_id') ? 'true' : 'false' }}"
                                    class="mt-1 block w-full rounded-md border-line-strong bg-parchment text-sm text-ink shadow-sm focus:border-coffee focus:ring-coffee">
                                    @foreach ($roles as $rol)
                                        <option value="{{ $rol->id }}" {{ old('rol_id', $usuario->rol_id) == $rol->id ? 'selected' : '' }}>
                                            {{ $rol->nombre }}
                                        </option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('rol_id')" name="rol_id" class="mt-2" />
                            </div>
                        @else
                            <input type="hidden" name="rol_id" value="{{ $usuario->rol_id }}">
                            <div>
                                <label for="rol_display" class="block text-xs font-bold uppercase tracking-wider text-coffee">Rol de Usuario</label>
                                <input type="text" id="rol_display" disabled value="{{ $usuario->rol->nombre ?? 'Lector' }}"
                                    aria-describedby="rol-help"
                                    class="mt-1 block w-full cursor-not-allowed rounded-md border-line-strong bg-surface-muted text-sm text-muted shadow-sm" />
                                <p id="rol-help" class="mt-1 text-xs text-muted">La modificación de roles está restringida exclusivamente al SuperAdmin.</p>
                            </div>
                        @endif
                    </div>

                    {{-- Cambiar Contraseña (Opcional) --}}
                    <div class="border-t border-line pt-4">
                        <label for="password" class="block text-xs font-bold uppercase tracking-wider text-coffee">Nueva Contraseña (Opcional)</label>
                        <p class="mb-2 text-xs text-muted">Déjelo en blanco si no desea modificar la contraseña actual del usuario.</p>
                        <x-text-input id="password" name="password" type="password" class="block w-full" autocomplete="new-password"
                            :aria-describedby="$errors->has('password') ? 'password-error' : null"
                            aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}" />
                        <x-input-error :messages="$errors->get('password')" name="password" class="mt-2" />

                        <label for="password_confirmation" class="mt-3 block text-xs font-bold uppercase tracking-wider text-coffee">Confirmar Nueva Contraseña</label>
                        <x-text-input id="password_confirmation" name="password_confirmation" type="password" class="block w-full" autocomplete="new-password"
                            :aria-describedby="$errors->has('password_confirmation') ? 'password_confirmation-error' : null"
                            aria-invalid="{{ $errors->has('password_confirmation') ? 'true' : 'false' }}" />
                        <x-input-error :messages="$errors->get('password_confirmation')" name="password_confirmation" class="mt-2" />
                    </div>

                    {{-- Botones --}}
                    <div class="flex flex-wrap items-center justify-end gap-4 border-t border-line pt-4">
                        <a href="{{ route('usuarios.listar') }}"
                            class="inline-flex items-center rounded-md border border-line-strong bg-parchment px-4 py-2 text-xs font-bold uppercase tracking-wider text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-surface-muted hover:text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment">
                            Cancelar
                        </a>

                        <button type="submit"
                            class="inline-flex items-center rounded-md bg-primary px-5 py-2.5 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment active:bg-primary-active">
                            Actualizar Usuario
                        </button>
                    </div>
                </form>
            </x-panel>

        </div>
    </div>
</x-app-layout>
