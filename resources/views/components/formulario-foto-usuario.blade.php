<!--
    Subida de la foto de perfil.

    El círculo es a la vez vista previa, zona de arrastrar-y-soltar y botón de
    selección. Tipo y tamaño se validan en el navegador antes de enviar y otra
    vez en el servidor (`ActualizarFotoPerfilRequest`). Se reutiliza en la
    tarjeta «Su cuenta» de Inicio y en Perfil.
-->
@props(['usuario', 'tamano' => 'h-16 w-16', 'mostrarQuitar' => true])

@php
    $urlFoto = $usuario?->urlFoto();
    $iniciales = $usuario?->iniciales() ?? 'A';
    $idCampo = 'foto-'.$usuario->id.'-'.($tamano === 'h-16 w-16' ? 'perfil' : 'inicio');
@endphp

<div x-data="{
        arrastrando: false,
        error: null,
        validar(archivo) {
            const permitidos = ['image/jpeg', 'image/png', 'image/webp'];

            if (! permitidos.includes(archivo.type)) {
                return 'Formato no permitido. Use una imagen JPG, PNG o WebP.';
            }

            if (archivo.size > 2 * 1024 * 1024) {
                return 'La imagen supera el límite de 2 MB.';
            }

            return null;
        },
        enviar(archivo, origen) {
            this.error = this.validar(archivo);

            if (this.error) {
                if (origen) {
                    origen.value = '';
                }

                if (this.$refs.archivo) {
                    this.$refs.archivo.value = '';
                }

                return;
            }

            this.$refs.formulario.submit();
        },
        soltar(evento) {
            const archivo = evento.dataTransfer.files[0];

            if (! archivo) {
                return;
            }

            const transferencia = new DataTransfer();
            transferencia.items.add(archivo);
            this.$refs.archivo.files = transferencia.files;
            this.enviar(archivo, this.$refs.archivo);
        }
    }"
    class="flex flex-col items-center gap-2">
    <form x-ref="formulario"
          method="POST"
          action="{{ route('perfil.foto') }}"
          enctype="multipart/form-data"
          class="flex flex-col items-center gap-2">
        @csrf
        @method('patch')

        <label for="{{ $idCampo }}"
               @dragover.prevent="arrastrando = true"
               @dragleave.prevent="arrastrando = false"
               @drop.prevent="arrastrando = false; soltar($event)"
               :class="arrastrando ? 'ring-2 ring-coffee ring-offset-2 ring-offset-parchment' : ''"
               class="group relative inline-flex cursor-pointer items-center justify-center rounded-full transition focus-within:ring-2 focus-within:ring-coffee focus-within:ring-offset-2 focus-within:ring-offset-parchment"
               title="Arrastre una imagen o pulse para seleccionarla">
            <x-avatar-usuario :usuario="$usuario" :tamano="$tamano">
                <span class="{{ $tamano }} flex items-center justify-center rounded-full bg-primary font-serif text-lg font-bold text-parchment shrink-0"
                      aria-hidden="true">{{ $iniciales }}</span>
            </x-avatar-usuario>

            <span class="pointer-events-none absolute inset-0 flex items-center justify-center rounded-full bg-primary/55 text-[9px] font-bold uppercase tracking-wider text-parchment opacity-0 transition group-hover:opacity-100 group-focus-within:opacity-100"
                  aria-hidden="true">Cambiar</span>

            <input x-ref="archivo"
                   id="{{ $idCampo }}"
                   name="foto"
                   type="file"
                   accept="image/jpeg,image/png,image/webp"
                   class="sr-only"
                   @change="enviar($event.target.files[0], $event.target)">
        </label>

        <p class="text-center text-[11px] leading-snug text-muted">
            Arrastre una imagen JPG, PNG o WebP (máx. 2 MB) o pulse el círculo.
        </p>

        <p x-show="error" x-text="error" x-cloak role="alert" class="text-center text-[11px] font-semibold text-danger"></p>

        @error('foto')
            <p role="alert" class="text-center text-[11px] font-semibold text-danger">{{ $message }}</p>
        @enderror
    </form>

    @if ($mostrarQuitar && $urlFoto)
        <form method="POST" action="{{ route('perfil.foto.eliminar') }}">
            @csrf
            @method('delete')

            <button type="submit"
                    class="text-[11px] font-semibold text-coffee underline-offset-2 transition hover:text-ink hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment">
                Quitar foto
            </button>
        </form>
    @endif
</div>
