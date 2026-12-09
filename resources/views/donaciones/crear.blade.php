@php
    $tiposRenglon = \App\Models\RenglonDonacion::tipos();
    $monedasRenglon = \App\Models\RenglonDonacion::monedas();
    $etiquetasDescripcion = [
        \App\Models\RenglonDonacion::TIPO_BIBLIOGRAFICA => 'Título de la obra',
        \App\Models\RenglonDonacion::TIPO_ARTICULOS => 'Nombre del artículo',
        \App\Models\RenglonDonacion::TIPO_MONETARIA => 'Concepto del aporte',
    ];

    $renglonesOld = old('renglones');

    if (! is_array($renglonesOld) || $renglonesOld === []) {
        $renglonesOld = [[
            'tipo' => \App\Models\RenglonDonacion::TIPO_BIBLIOGRAFICA,
            'descripcion' => '',
            'autor' => '',
            'cantidad' => '1',
            'monto' => '',
            'moneda' => '',
        ]];
    } else {
        $renglonesOld = array_values($renglonesOld);
    }

    $renglonesIniciales = [];

    foreach ($renglonesOld as $indice => $renglon) {
        $renglon = is_array($renglon) ? $renglon : [];

        $renglonesIniciales[] = [
            'clave' => $indice,
            'tipo' => (string) ($renglon['tipo'] ?? \App\Models\RenglonDonacion::TIPO_BIBLIOGRAFICA),
            'descripcion' => (string) ($renglon['descripcion'] ?? ''),
            'autor' => (string) ($renglon['autor'] ?? ''),
            'cantidad' => (string) ($renglon['cantidad'] ?? ''),
            'monto' => (string) ($renglon['monto'] ?? ''),
            'moneda' => (string) ($renglon['moneda'] ?? ''),
            'errores' => [
                'tipo' => $errors->get("renglones.{$indice}.tipo"),
                'descripcion' => $errors->get("renglones.{$indice}.descripcion"),
                'autor' => $errors->get("renglones.{$indice}.autor"),
                'cantidad' => $errors->get("renglones.{$indice}.cantidad"),
                'monto' => $errors->get("renglones.{$indice}.monto"),
                'moneda' => $errors->get("renglones.{$indice}.moneda"),
            ],
        ];
    }
@endphp

<x-app-layout>
    <div class="min-h-screen bg-paper py-8 sm:py-10">
        <div class="mx-auto max-w-4xl space-y-6 px-4 sm:px-6 lg:px-8">

            <x-encabezado-pagina
                eyebrow="Circulación"
                title="Registrar donación"
                description="Documente la entrega con uno o varios renglones. El Director decidirá su aceptación o rechazo.">
            </x-encabezado-pagina>

            @if ($donantes->isEmpty())
                <x-panel>
                    <x-estado-vacio
                        title="No hay donantes registrados"
                        description="Antes de registrar una donación debe existir el donante que la realiza.">
                        <x-slot name="action">
                            <a href="{{ route('donantes.crear') }}"
                               class="inline-flex items-center justify-center gap-2 rounded-md bg-primary px-4 py-2 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 active:bg-primary-active">
                                Registrar donante
                            </a>
                        </x-slot>
                    </x-estado-vacio>
                </x-panel>
            @else
                <form method="POST" action="{{ route('donaciones.guardar') }}" class="space-y-6"
                      x-data="{
                          renglones: @js($renglonesIniciales),
                          etiquetasDescripcion: @js($etiquetasDescripcion),
                          siguienteClave: {{ count($renglonesIniciales) }},
                          agregar() {
                              this.renglones.push({
                                  clave: this.siguienteClave++,
                                  tipo: @js(\App\Models\RenglonDonacion::TIPO_BIBLIOGRAFICA),
                                  descripcion: '',
                                  autor: '',
                                  cantidad: '1',
                                  monto: '',
                                  moneda: '',
                                  errores: {},
                              });
                              this.limpiarErrores();
                          },
                          quitar(indice) {
                              if (this.renglones.length <= 1) {
                                  return;
                              }
                              this.renglones.splice(indice, 1);
                              this.limpiarErrores();
                          },
                          limpiarErrores() {
                              this.renglones.forEach((renglon) => { renglon.errores = {}; });
                          },
                          erroresDe(renglon, campo) {
                              const lista = renglon.errores ? renglon.errores[campo] : null;
                              return Array.isArray(lista) ? lista : [];
                          },
                          llevaCantidad(tipo) {
                              return tipo === @js(\App\Models\RenglonDonacion::TIPO_BIBLIOGRAFICA)
                                  || tipo === @js(\App\Models\RenglonDonacion::TIPO_ARTICULOS);
                          },
                      }">
                    @csrf

                    <x-panel title="Datos de la entrega" description="El donante es obligatorio y debe estar registrado.">
                        <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                            <div>
                                <x-input-label for="donante_id" value="Donante *" />
                                <select id="donante_id" name="donante_id" required
                                    class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee"
                                    aria-describedby="donante_id-error" aria-invalid="{{ $errors->has('donante_id') ? 'true' : 'false' }}">
                                    <option value="">Seleccione un donante</option>
                                    @foreach ($donantes as $donante)
                                        <option value="{{ $donante->id }}" @selected(old('donante_id') == $donante->id)>
                                            {{ $donante->nombre }} — {{ \App\Models\Donante::tipos()[$donante->tipo_donante] ?? $donante->tipo_donante }}
                                        </option>
                                    @endforeach
                                </select>
                                <div id="donante_id-error">
                                    <x-input-error :messages="$errors->get('donante_id')" class="mt-2" />
                                </div>
                            </div>

                            <div>
                                <x-input-label for="recibida_en" value="Fecha de recepción *" />
                                <x-text-input id="recibida_en" name="recibida_en" type="date"
                                    value="{{ old('recibida_en', now()->format('Y-m-d')) }}" class="mt-1 block w-full" required
                                    aria-describedby="recibida_en-error" aria-invalid="{{ $errors->has('recibida_en') ? 'true' : 'false' }}" />
                                <div id="recibida_en-error">
                                    <x-input-error :messages="$errors->get('recibida_en')" class="mt-2" />
                                </div>
                            </div>

                            <div class="md:col-span-2">
                                <x-input-label for="observaciones" value="Observaciones" />
                                <textarea id="observaciones" name="observaciones" rows="2"
                                    class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm placeholder:text-muted focus:border-coffee focus:ring-2 focus:ring-coffee"
                                    placeholder="Notas adicionales sobre la entrega..."
                                    aria-describedby="observaciones-error" aria-invalid="{{ $errors->has('observaciones') ? 'true' : 'false' }}">{{ old('observaciones') }}</textarea>
                                <div id="observaciones-error">
                                    <x-input-error :messages="$errors->get('observaciones')" class="mt-2" />
                                </div>
                            </div>
                        </div>
                    </x-panel>

                    <x-panel title="Renglones de la donación"
                             description="Agregue un renglón por cada bien o aporte recibido: bibliográfico, artículos o monetario.">
                        <div class="space-y-5">
                            <template x-for="(renglon, indice) in renglones" :key="renglon.clave">
                                <fieldset class="rounded-lg border border-line bg-surface-muted/40 p-4">
                                    <legend class="sr-only">Renglón <span x-text="indice + 1"></span></legend>

                                    <div class="mb-4 flex items-start justify-between gap-3">
                                        <div>
                                            <p class="text-xs font-bold uppercase tracking-wider text-coffee">
                                                Renglón <span x-text="indice + 1"></span>
                                            </p>
                                            <p class="mt-0.5 text-xs text-muted" x-text="etiquetasDescripcion[renglon.tipo] ?? 'Descripción'"></p>
                                        </div>
                                        <button type="button" x-on:click="quitar(indice)"
                                                x-bind:disabled="renglones.length <= 1"
                                                class="inline-flex items-center gap-1 rounded-md border border-danger-line bg-parchment px-3 py-1.5 text-xs font-bold uppercase tracking-wider text-danger shadow-sm transition-colors duration-150 hover:bg-danger-soft focus:outline-none focus-visible:ring-2 focus-visible:ring-danger disabled:cursor-not-allowed disabled:opacity-40"
                                                title="Quitar renglón">
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                            Quitar
                                        </button>
                                    </div>

                                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                                        <div>
                                            <x-input-label value="Tipo de renglón *"
                                                           x-bind:for="`renglon-${indice}-tipo`" />
                                            <select x-bind:id="`renglon-${indice}-tipo`"
                                                    x-bind:name="`renglones[${indice}][tipo]`"
                                                    x-model="renglon.tipo"
                                                    x-bind:aria-invalid="erroresDe(renglon, 'tipo').length ? 'true' : 'false'"
                                                    x-bind:aria-describedby="`renglon-${indice}-tipo-error`"
                                                    class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee">
                                                @foreach ($tiposRenglon as $clave => $etiqueta)
                                                    <option value="{{ $clave }}">{{ $etiqueta }}</option>
                                                @endforeach
                                            </select>
                                            <ul x-show="erroresDe(renglon, 'tipo').length" x-cloak
                                                x-bind:id="`renglon-${indice}-tipo-error`"
                                                class="mt-2 space-y-1 text-sm text-red-700" role="alert">
                                                <template x-for="mensaje in erroresDe(renglon, 'tipo')" :key="mensaje">
                                                    <li x-text="mensaje"></li>
                                                </template>
                                            </ul>
                                        </div>

                                        <div>
                                            <x-input-label x-bind:for="`renglon-${indice}-descripcion`">
                                                <span x-text="etiquetasDescripcion[renglon.tipo] ?? 'Descripción'"></span> *
                                            </x-input-label>
                                            <x-text-input type="text" class="mt-1 block w-full"
                                                x-bind:id="`renglon-${indice}-descripcion`"
                                                x-bind:name="`renglones[${indice}][descripcion]`"
                                                x-model="renglon.descripcion"
                                                x-bind:required="true"
                                                maxlength="5000"
                                                placeholder="Detalle del bien o aporte recibido..."
                                                x-bind:aria-invalid="erroresDe(renglon, 'descripcion').length ? 'true' : 'false'"
                                                x-bind:aria-describedby="`renglon-${indice}-descripcion-error`" />
                                            <ul x-show="erroresDe(renglon, 'descripcion').length" x-cloak
                                                x-bind:id="`renglon-${indice}-descripcion-error`"
                                                class="mt-2 space-y-1 text-sm text-red-700" role="alert">
                                                <template x-for="mensaje in erroresDe(renglon, 'descripcion')" :key="mensaje">
                                                    <li x-text="mensaje"></li>
                                                </template>
                                            </ul>
                                        </div>

                                        <template x-if="renglon.tipo === @js(\App\Models\RenglonDonacion::TIPO_BIBLIOGRAFICA)">
                                            <div>
                                                <x-input-label x-bind:for="`renglon-${indice}-autor`">
                                                    Autor *
                                                </x-input-label>
                                                <x-text-input type="text" class="mt-1 block w-full"
                                                    x-bind:id="`renglon-${indice}-autor`"
                                                    x-bind:name="`renglones[${indice}][autor]`"
                                                    x-model="renglon.autor"
                                                    x-bind:required="true"
                                                    maxlength="150"
                                                    placeholder="Autor de la obra..."
                                                    x-bind:aria-invalid="erroresDe(renglon, 'autor').length ? 'true' : 'false'"
                                                    x-bind:aria-describedby="`renglon-${indice}-autor-error`" />
                                                <ul x-show="erroresDe(renglon, 'autor').length" x-cloak
                                                    x-bind:id="`renglon-${indice}-autor-error`"
                                                    class="mt-2 space-y-1 text-sm text-red-700" role="alert">
                                                    <template x-for="mensaje in erroresDe(renglon, 'autor')" :key="mensaje">
                                                        <li x-text="mensaje"></li>
                                                    </template>
                                                </ul>
                                            </div>
                                        </template>

                                        <div x-show="llevaCantidad(renglon.tipo)" x-cloak>
                                            <x-input-label x-bind:for="`renglon-${indice}-cantidad`">
                                                Cantidad *
                                            </x-input-label>
                                            <x-text-input type="number" min="1" max="1000" step="1" class="mt-1 block w-full"
                                                x-bind:id="`renglon-${indice}-cantidad`"
                                                x-bind:name="`renglones[${indice}][cantidad]`"
                                                x-model="renglon.cantidad"
                                                x-bind:required="llevaCantidad(renglon.tipo)"
                                                x-bind:aria-invalid="erroresDe(renglon, 'cantidad').length ? 'true' : 'false'"
                                                x-bind:aria-describedby="`renglon-${indice}-cantidad-error`" />
                                            <p class="mt-1 text-xs text-muted">Entero entre 1 y 1000.</p>
                                            <ul x-show="erroresDe(renglon, 'cantidad').length" x-cloak
                                                x-bind:id="`renglon-${indice}-cantidad-error`"
                                                class="mt-2 space-y-1 text-sm text-red-700" role="alert">
                                                <template x-for="mensaje in erroresDe(renglon, 'cantidad')" :key="mensaje">
                                                    <li x-text="mensaje"></li>
                                                </template>
                                            </ul>
                                        </div>

                                        <template x-if="renglon.tipo === @js(\App\Models\RenglonDonacion::TIPO_MONETARIA)">
                                            <div class="md:col-span-2 grid grid-cols-1 gap-4 rounded-md border border-line bg-parchment p-4 md:grid-cols-2">
                                                <div>
                                                    <x-input-label x-bind:for="`renglon-${indice}-monto`">
                                                        Importe *
                                                    </x-input-label>
                                                    <x-text-input type="number" step="0.01" min="0.01" class="mt-1 block w-full"
                                                        x-bind:id="`renglon-${indice}-monto`"
                                                        x-bind:name="`renglones[${indice}][monto]`"
                                                        x-model="renglon.monto"
                                                        x-bind:required="true"
                                                        placeholder="0,00"
                                                        x-bind:aria-invalid="erroresDe(renglon, 'monto').length ? 'true' : 'false'"
                                                        x-bind:aria-describedby="`renglon-${indice}-monto-error`" />
                                                    <p class="mt-1 text-xs text-muted">Mayor que cero, hasta dos decimales.</p>
                                                    <ul x-show="erroresDe(renglon, 'monto').length" x-cloak
                                                        x-bind:id="`renglon-${indice}-monto-error`"
                                                        class="mt-2 space-y-1 text-sm text-red-700" role="alert">
                                                        <template x-for="mensaje in erroresDe(renglon, 'monto')" :key="mensaje">
                                                            <li x-text="mensaje"></li>
                                                        </template>
                                                    </ul>
                                                </div>

                                                <div>
                                                    <x-input-label x-bind:for="`renglon-${indice}-moneda`">
                                                        Moneda *
                                                    </x-input-label>
                                                    <select x-bind:id="`renglon-${indice}-moneda`"
                                                            x-bind:name="`renglones[${indice}][moneda]`"
                                                            x-model="renglon.moneda"
                                                            x-bind:required="true"
                                                            x-bind:aria-invalid="erroresDe(renglon, 'moneda').length ? 'true' : 'false'"
                                                            x-bind:aria-describedby="`renglon-${indice}-moneda-error`"
                                                            class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee">
                                                        <option value="">Seleccione una moneda</option>
                                                        @foreach ($monedasRenglon as $clave => $etiqueta)
                                                            <option value="{{ $clave }}">{{ $etiqueta }}</option>
                                                        @endforeach
                                                    </select>
                                                    <ul x-show="erroresDe(renglon, 'moneda').length" x-cloak
                                                        x-bind:id="`renglon-${indice}-moneda-error`"
                                                        class="mt-2 space-y-1 text-sm text-red-700" role="alert">
                                                        <template x-for="mensaje in erroresDe(renglon, 'moneda')" :key="mensaje">
                                                            <li x-text="mensaje"></li>
                                                        </template>
                                                    </ul>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </fieldset>
                            </template>

                            <div>
                                <button type="button" x-on:click="agregar()"
                                        class="inline-flex items-center justify-center gap-2 rounded-md border border-line-strong bg-parchment px-4 py-2 text-xs font-bold uppercase tracking-widest text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-surface-muted hover:text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                                    </svg>
                                    Agregar renglón
                                </button>
                            </div>

                            <div>
                                <x-input-error :messages="$errors->get('renglones')" class="mt-2" />
                            </div>
                        </div>
                    </x-panel>

                    <div class="flex flex-wrap items-center justify-end gap-4 border-t border-line pt-4">
                        <a href="{{ route('donaciones.listar') }}"
                            class="inline-flex items-center rounded-md border border-line-strong bg-parchment px-4 py-2 text-xs font-bold uppercase tracking-wider text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-surface-muted hover:text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment">
                            Cancelar
                        </a>

                        <button type="submit"
                            class="inline-flex items-center rounded-md bg-primary px-5 py-2.5 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment active:bg-primary-active">
                            Registrar donación
                        </button>
                    </div>
                </form>
            @endif

        </div>
    </div>
</x-app-layout>
