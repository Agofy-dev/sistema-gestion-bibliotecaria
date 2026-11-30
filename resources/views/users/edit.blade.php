<x-app-layout>
    <div class="min-h-screen bg-paper py-8 sm:py-10">
        <div class="mx-auto max-w-4xl space-y-6 px-4 sm:px-6 lg:px-8">

            <x-page-header
                eyebrow="Administración"
                title="Editar Usuario: {{ $user->name }} {{ $user->last_name }}"
                description="Modifique los datos personales, de contacto y credenciales del usuario.">
                <x-slot:breadcrumb>
                    <a href="{{ route('users.index') }}"
                        class="inline-flex items-center gap-1.5 text-muted transition-colors duration-150 hover:text-coffee">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                        </svg>
                        Volver al listado de usuarios
                    </a>
                </x-slot:breadcrumb>
            </x-page-header>

            <x-panel :padded="false" class="p-6 sm:p-8">
                <form method="POST" action="{{ route('users.update', $user->id) }}" class="space-y-6">
                    @csrf
                    @method('PUT')

                    {{-- Nombres --}}
                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                        <div>
                            <label for="name" class="block text-xs font-bold uppercase tracking-wider text-coffee">Primer Nombre *</label>
                            <x-text-input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" class="mt-1 block w-full" required autofocus
                                :aria-describedby="$errors->has('name') ? 'name-error' : null"
                                aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}" />
                            <x-input-error :messages="$errors->get('name')" name="name" class="mt-2" />
                        </div>

                        <div>
                            <label for="second_name" class="block text-xs font-bold uppercase tracking-wider text-coffee">Segundo Nombre</label>
                            <x-text-input id="second_name" name="second_name" type="text" value="{{ old('second_name', $user->second_name) }}" class="mt-1 block w-full"
                                :aria-describedby="$errors->has('second_name') ? 'second_name-error' : null"
                                aria-invalid="{{ $errors->has('second_name') ? 'true' : 'false' }}" />
                            <x-input-error :messages="$errors->get('second_name')" name="second_name" class="mt-2" />
                        </div>
                    </div>

                    {{-- Apellidos --}}
                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                        <div>
                            <label for="last_name" class="block text-xs font-bold uppercase tracking-wider text-coffee">Primer Apellido *</label>
                            <x-text-input id="last_name" name="last_name" type="text" value="{{ old('last_name', $user->last_name) }}" class="mt-1 block w-full" required
                                :aria-describedby="$errors->has('last_name') ? 'last_name-error' : null"
                                aria-invalid="{{ $errors->has('last_name') ? 'true' : 'false' }}" />
                            <x-input-error :messages="$errors->get('last_name')" name="last_name" class="mt-2" />
                        </div>

                        <div>
                            <label for="second_last_name" class="block text-xs font-bold uppercase tracking-wider text-coffee">Segundo Apellido</label>
                            <x-text-input id="second_last_name" name="second_last_name" type="text" value="{{ old('second_last_name', $user->second_last_name) }}" class="mt-1 block w-full"
                                :aria-describedby="$errors->has('second_last_name') ? 'second_last_name-error' : null"
                                aria-invalid="{{ $errors->has('second_last_name') ? 'true' : 'false' }}" />
                            <x-input-error :messages="$errors->get('second_last_name')" name="second_last_name" class="mt-2" />
                        </div>
                    </div>

                    {{-- Cédula y Teléfono --}}
                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                        <div>
                            <label for="cedula" class="block text-xs font-bold uppercase tracking-wider text-coffee">Cédula *</label>
                            <x-text-input id="cedula" name="cedula" type="text" value="{{ old('cedula', $user->cedula) }}" class="mt-1 block w-full" required
                                :aria-describedby="$errors->has('cedula') ? 'cedula-error' : null"
                                aria-invalid="{{ $errors->has('cedula') ? 'true' : 'false' }}" />
                            <x-input-error :messages="$errors->get('cedula')" name="cedula" class="mt-2" />
                        </div>

                        <div>
                            <label for="telefono" class="block text-xs font-bold uppercase tracking-wider text-coffee">Teléfono</label>
                            <x-text-input id="telefono" name="telefono" type="text" value="{{ old('telefono', $user->telefono) }}" class="mt-1 block w-full"
                                :aria-describedby="$errors->has('telefono') ? 'telefono-error' : null"
                                aria-invalid="{{ $errors->has('telefono') ? 'true' : 'false' }}" />
                            <x-input-error :messages="$errors->get('telefono')" name="telefono" class="mt-2" />
                        </div>
                    </div>

                    {{-- Correo y Rol --}}
                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                        <div>
                            <label for="email" class="block text-xs font-bold uppercase tracking-wider text-coffee">Correo Electrónico *</label>
                            <x-text-input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" class="mt-1 block w-full" required
                                :aria-describedby="$errors->has('email') ? 'email-error' : null"
                                aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}" />
                            <x-input-error :messages="$errors->get('email')" name="email" class="mt-2" />
                        </div>

                        {{-- Selector de rol exclusivo para SuperAdmin --}}
                        @if (Auth::user()->hasRole('superadmin'))
                            <div>
                                <label for="role_id" class="block text-xs font-bold uppercase tracking-wider text-coffee">Rol de Usuario *</label>
                                <select id="role_id" name="role_id" required
                                    @if ($errors->has('role_id')) aria-describedby="role_id-error" @endif
                                    aria-invalid="{{ $errors->has('role_id') ? 'true' : 'false' }}"
                                    class="mt-1 block w-full rounded-md border-line-strong bg-parchment text-sm text-ink shadow-sm focus:border-coffee focus:ring-coffee">
                                    @foreach ($roles as $role)
                                        <option value="{{ $role->id }}" {{ old('role_id', $user->role_id) == $role->id ? 'selected' : '' }}>
                                            {{ $role->name }} ({{ $role->key }})
                                        </option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('role_id')" name="role_id" class="mt-2" />
                            </div>
                        @else
                            <input type="hidden" name="role_id" value="{{ $user->role_id }}">
                            <div>
                                <label for="role_display" class="block text-xs font-bold uppercase tracking-wider text-coffee">Rol de Usuario</label>
                                <input type="text" id="role_display" disabled value="{{ $user->role->name ?? 'Lector' }}"
                                    aria-describedby="role-help"
                                    class="mt-1 block w-full cursor-not-allowed rounded-md border-line-strong bg-guest-parchment text-sm text-muted shadow-sm" />
                                <p id="role-help" class="mt-1 text-xs text-muted">La modificación de roles está restringida exclusivamente al SuperAdmin.</p>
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
                        <a href="{{ route('users.index') }}"
                            class="inline-flex items-center rounded-md border border-line-strong bg-parchment px-4 py-2 text-xs font-bold uppercase tracking-wider text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-guest-parchment hover:text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment">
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
