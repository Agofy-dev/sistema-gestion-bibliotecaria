<x-app-layout>
    @php
        $typeLabel = match ($transaction->type) {
            'prestamo' => 'Préstamo',
            'reserva' => 'Reserva',
            'donacion' => 'Donación',
            default => ucfirst($transaction->type),
        };

        $statusLabel = match ($transaction->status) {
            'activa' => 'Activa',
            'completada' => 'Completada',
            'cancelada' => 'Cancelada',
            'vencida' => 'Vencida',
            default => ucfirst($transaction->status),
        };
    @endphp

    <div class="min-h-screen bg-paper py-8 sm:py-10">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

            <x-page-header
                eyebrow="Circulación"
                title="Detalle de la Transacción"
                description="Información registrada de la transacción en la biblioteca.">
                <x-slot:breadcrumb>
                    <a href="{{ route('transactions.index') }}" class="transition hover:text-coffee">Transacciones</a>
                    <span aria-hidden="true"> / </span>
                    <span>{{ $transaction->code }}</span>
                </x-slot:breadcrumb>

                <x-slot:actions>
                    <div
                        class="flex flex-wrap items-center gap-2"
                        x-data="{
                            showCancel: false,
                            showDelete: false,
                            trigger: null,
                            backgroundHidden: [],
                            focusableElements(root) {
                                const selector = 'a[href], button:not([disabled]), input:not([type=\'hidden\']):not([disabled]), textarea:not([disabled]), select:not([disabled]), [tabindex]:not([tabindex=\'-1\'])';
                                return [...root.querySelectorAll(selector)]
                                    .filter(el => ! el.hasAttribute('disabled') && el.getClientRects().length > 0);
                            },
                            trapFocus(event, dialog) {
                                if (! dialog || event.key !== 'Tab') {
                                    return;
                                }

                                const items = this.focusableElements(dialog);
                                if (items.length === 0) {
                                    event.preventDefault();
                                    dialog.focus();
                                    return;
                                }

                                const active = document.activeElement;
                                const currentIndex = items.indexOf(active);
                                const nextIndex = event.shiftKey
                                    ? (currentIndex <= 0 ? items.length - 1 : currentIndex - 1)
                                    : (currentIndex < 0 ? 0 : (currentIndex + 1) % items.length);

                                event.preventDefault();
                                items[nextIndex].focus();
                            },
                            hideBackground(dialog) {
                                if (this.backgroundHidden.length > 0) {
                                    return;
                                }

                                let node = dialog;
                                while (node && node.parentElement && node !== document.body) {
                                    const parent = node.parentElement;
                                    [...parent.children].forEach(sibling => {
                                        if (sibling === node || ['SCRIPT', 'STYLE', 'LINK', 'META'].includes(sibling.tagName)) {
                                            return;
                                        }
                                        if (sibling.hasAttribute('aria-hidden') || sibling.hasAttribute('inert')) {
                                            return;
                                        }

                                        sibling.setAttribute('aria-hidden', 'true');
                                        sibling.setAttribute('inert', '');
                                        this.backgroundHidden.push(sibling);
                                    });
                                    node = parent;
                                }
                            },
                            restoreBackground() {
                                this.backgroundHidden.forEach(element => {
                                    element.removeAttribute('aria-hidden');
                                    element.removeAttribute('inert');
                                });
                                this.backgroundHidden = [];
                            },
                            focusDialog(dialog) {
                                let attempts = 3;
                                const attempt = () => {
                                    dialog.focus();

                                    if (! dialog.contains(document.activeElement) && attempts > 0) {
                                        attempts -= 1;
                                        window.requestAnimationFrame(attempt);
                                    }
                                };

                                attempt();
                            },
                            openDialog(state, dialog, event) {
                                if (! dialog) {
                                    return;
                                }

                                this.trigger = event.currentTarget instanceof HTMLElement ? event.currentTarget : document.activeElement;
                                this[state] = true;
                                document.body.classList.add('overflow-y-hidden');

                                setTimeout(() => {
                                    this.focusDialog(dialog);
                                    this.hideBackground(dialog);
                                }, 0);
                            },
                            closeDialog(state) {
                                this[state] = false;

                                if (this.showCancel || this.showDelete) {
                                    return;
                                }

                                document.body.classList.remove('overflow-y-hidden');
                                this.restoreBackground();

                                const target = this.trigger;
                                this.trigger = null;

                                if (target && target.isConnected) {
                                    setTimeout(() => target.focus(), 0);
                                }
                            }
                        }"
                        @keydown.escape.window="showCancel ? closeDialog('showCancel') : (showDelete ? closeDialog('showDelete') : null)"
                        @keydown.window="if ((showCancel || showDelete) && $event.key === 'Tab') { trapFocus($event, showCancel ? $refs.cancelDialog : $refs.deleteDialog) }"
                        @focusin.window="if ((showCancel || showDelete) && !(showCancel ? $refs.cancelDialog : $refs.deleteDialog).contains($event.target)) { focusDialog(showCancel ? $refs.cancelDialog : $refs.deleteDialog) }">
                        <x-action-link :href="route('transactions.index')" variant="view">Volver</x-action-link>

                        @if($transaction->status === \App\Models\Transaction::STATUS_ACTIVA && auth()->user()->hasPermission('transactions','update'))
                            <button @click="openDialog('showCancel', $refs.cancelDialog, $event)" type="button"
                                aria-haspopup="dialog"
                                class="inline-flex items-center justify-center gap-1.5 rounded-md border border-line-strong bg-parchment px-2.5 py-1 text-xs font-semibold uppercase tracking-wider text-coffee shadow-sm transition duration-150 ease-in-out hover:bg-guest-parchment focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">
                                Cancelar
                            </button>
                        @endif

                        @if(auth()->user()->hasPermission('transactions','delete'))
                            <button @click="openDialog('showDelete', $refs.deleteDialog, $event)" type="button"
                                aria-haspopup="dialog"
                                class="inline-flex items-center justify-center gap-1.5 rounded-md border border-red-300 bg-red-50 px-2.5 py-1 text-xs font-semibold uppercase tracking-wider text-red-800 shadow-sm transition duration-150 ease-in-out hover:bg-red-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-red-800 focus-visible:ring-offset-2">
                                Eliminar
                            </button>
                        @endif

                        <!-- Modal Cancelar -->
                        <div
                            x-show="showCancel"
                            x-cloak
                            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50"
                            @click.self="closeDialog('showCancel')">
                            <div
                                x-ref="cancelDialog"
                                role="dialog"
                                aria-modal="true"
                                aria-labelledby="cancel-transaction-title"
                                aria-describedby="cancel-transaction-description"
                                tabindex="-1"
                                class="w-full max-w-md rounded-lg border border-line bg-parchment p-6 shadow-lg focus:outline-none">
                                <h2 id="cancel-transaction-title" class="font-serif text-lg font-bold text-ink">Cancelar transacción</h2>
                                <p id="cancel-transaction-description" class="mt-2 text-sm text-muted">¿Confirma cancelar {{ $transaction->code }}? Se liberarán los ejemplares prestados.</p>
                                <div class="mt-6 flex justify-end gap-3">
                                    <button @click="closeDialog('showCancel')" type="button"
                                        aria-label="Cerrar el diálogo de cancelación"
                                        class="rounded-md border border-line-strong bg-guest-parchment px-4 py-2 text-xs font-semibold uppercase tracking-wider text-primary transition hover:bg-line focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment">Cerrar</button>
                                    <form method="POST" action="{{ route('transactions.cancel', $transaction) }}">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="rounded-md bg-primary px-5 py-2.5 text-xs font-semibold uppercase tracking-widest text-parchment shadow transition hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment">Confirmar Cancelación</button>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <!-- Modal Eliminar -->
                        <div
                            x-show="showDelete"
                            x-cloak
                            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50"
                            @click.self="closeDialog('showDelete')">
                            <div
                                x-ref="deleteDialog"
                                role="dialog"
                                aria-modal="true"
                                aria-labelledby="delete-transaction-title"
                                aria-describedby="delete-transaction-description"
                                tabindex="-1"
                                class="w-full max-w-md rounded-lg border border-line bg-parchment p-6 shadow-lg focus:outline-none">
                                <h2 id="delete-transaction-title" class="font-serif text-lg font-bold text-ink">Eliminar transacción</h2>
                                <p id="delete-transaction-description" class="mt-2 text-sm text-red-800">Esta acción archivará la transacción (borrado lógico). ¿Continuar?</p>
                                <div class="mt-6 flex justify-end gap-3">
                                    <button @click="closeDialog('showDelete')" type="button"
                                        aria-label="Cerrar el diálogo de eliminación"
                                        class="rounded-md border border-line-strong bg-guest-parchment px-4 py-2 text-xs font-semibold uppercase tracking-wider text-primary transition hover:bg-line focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment">Cerrar</button>
                                    <form method="POST" action="{{ route('transactions.destroy', $transaction) }}">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="rounded-md bg-red-800 px-5 py-2.5 text-xs font-semibold uppercase tracking-widest text-parchment shadow transition hover:bg-red-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-red-800 focus-visible:ring-offset-2 focus-visible:ring-offset-parchment">Eliminar</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </x-slot:actions>
            </x-page-header>

            @if (session('success'))
                <x-alert type="success" :message="session('success')" />
            @endif

            @if (session('error'))
                <x-alert type="error" :message="session('error')" />
            @endif

            <!-- Ficha de la Transacción -->
            <x-panel :padded="false" :title="$transaction->code" :description="'Transacción #'.$transaction->id.' · '.$typeLabel.' · '.$statusLabel">
                <dl class="divide-y divide-line">
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Código</dt>
                        <dd class="text-sm font-semibold text-coffee sm:col-span-2">{{ $transaction->code }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Tipo</dt>
                        <dd class="text-sm text-ink sm:col-span-2">{{ $typeLabel }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Estado</dt>
                        <dd class="sm:col-span-2">
                            @if ($transaction->status === 'activa')
                                <x-status-badge variant="success">Activa</x-status-badge>
                            @elseif ($transaction->status === 'completada')
                                <x-status-badge variant="success">Completada</x-status-badge>
                            @elseif ($transaction->status === 'cancelada')
                                <x-status-badge variant="danger">Cancelada</x-status-badge>
                            @elseif ($transaction->status === 'vencida')
                                <x-status-badge variant="warning">Vencida</x-status-badge>
                            @else
                                <x-status-badge variant="neutral">{{ ucfirst($transaction->status) }}</x-status-badge>
                            @endif
                        </dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Usuario</dt>
                        <dd class="text-sm text-ink sm:col-span-2">{{ $transaction->user?->name ?? '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Donante</dt>
                        <dd class="text-sm text-ink sm:col-span-2">{{ $transaction->donor?->name ?? '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Mesa / Sala</dt>
                        <dd class="text-sm text-ink sm:col-span-2">{{ $transaction->reading_desk ?? '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Fecha de transacción</dt>
                        <dd class="text-sm text-muted sm:col-span-2">{{ $transaction->transaction_date?->format('d/m/Y H:i') ?? '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Fecha de vencimiento</dt>
                        <dd class="text-sm text-muted sm:col-span-2">{{ $transaction->due_date?->format('d/m/Y H:i') ?? '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Fecha de devolución</dt>
                        <dd class="text-sm text-muted sm:col-span-2">{{ $transaction->return_date?->format('d/m/Y H:i') ?? '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Registrada</dt>
                        <dd class="text-sm text-muted sm:col-span-2">{{ $transaction->created_at?->format('d/m/Y H:i') ?? '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Actualizada</dt>
                        <dd class="text-sm text-muted sm:col-span-2">{{ $transaction->updated_at?->format('d/m/Y H:i') ?? '—' }}</dd>
                    </div>
                </dl>
            </x-panel>

            @if (in_array($transaction->status, [\App\Models\Transaction::STATUS_ACTIVA, \App\Models\Transaction::STATUS_VENCIDA]))
                @php $prestados = $transaction->details->where('status', \App\Models\TransactionDetail::STATUS_PRESTADO); @endphp
                @if ($prestados->isNotEmpty())
                    <div x-data="{ open: false }">
                        <x-panel :padded="false" title="Procesar Devolución">
                            <x-slot:actions>
                                <button @click="open = !open" type="button" class="rounded-md bg-primary px-4 py-2 text-xs uppercase tracking-widest text-parchment shadow transition hover:bg-primary-hover">
                                    <span x-text="open ? 'Cancelar' : 'Devolver ejemplares'"></span>
                                </button>
                            </x-slot:actions>

                            <div x-show="open" x-cloak class="p-6">
                                <form method="POST" action="{{ route('transactions.return', $transaction) }}">
                                    @csrf
                                    @method('PATCH')
                                    <div class="space-y-3">
                                        @foreach ($prestados as $detail)
                                            <div class="flex flex-col justify-between gap-3 rounded-md border border-line-strong bg-parchment p-3 sm:flex-row sm:items-center">
                                                <span class="text-sm font-semibold text-ink">
                                                    #{{ $detail->bookCopy?->id ?? $detail->book_copy_id }} — {{ $detail->bookCopy?->book?->titulo ?? 'Sin título' }}
                                                    <span class="text-xs text-muted">({{ $detail->bookCopy?->cota ?? '—' }} / {{ $detail->bookCopy?->barcode ?? '—' }})</span>
                                                    <input type="hidden" name="items[{{ $loop->index }}][detail_id]" value="{{ $detail->id }}">
                                                </span>
                                                <label for="return-status-{{ $loop->index }}" class="sr-only">Estado de devolución del ejemplar #{{ $detail->bookCopy?->id ?? $detail->book_copy_id }} — {{ $detail->bookCopy?->book?->titulo ?? 'Sin título' }}</label>
                                                <select id="return-status-{{ $loop->index }}" name="items[{{ $loop->index }}][status]" required
                                                    class="block w-full rounded-md border-line-strong bg-parchment text-sm text-ink shadow-sm focus:border-coffee focus:ring-coffee sm:w-48">
                                                    <option value="">Seleccione estado</option>
                                                    <option value="devuelto">Devuelto</option>
                                                    <option value="dañado">Dañado</option>
                                                    <option value="perdido">Perdido</option>
                                                </select>
                                            </div>
                                        @endforeach
                                    </div>
                                    <x-input-error :messages="$errors->get('items')" class="mt-3" />
                                    <x-input-error :messages="$errors->get('items.*.detail_id')" class="mt-2" />
                                    <x-input-error :messages="$errors->get('items.*.status')" class="mt-2" />
                                    <div class="mt-6 flex justify-end">
                                        <button type="submit" class="rounded-md bg-primary px-5 py-2.5 text-xs font-semibold uppercase tracking-widest text-parchment shadow transition hover:bg-primary-hover">
                                            Confirmar Devolución
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </x-panel>
                    </div>
                @endif
            @endif

            <!-- Detalles de la transacción -->
            <x-panel :padded="false" :title="'Ejemplares asociados ('.$transaction->details->count().')'">
                @if ($transaction->details->isEmpty())
                    <x-empty-state
                        title="Sin ejemplares asociados"
                        description="Esta transacción aún no tiene ejemplares asociados." />
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm text-ink">
                            <thead class="border-b border-line-strong bg-guest-parchment text-xs font-bold uppercase text-primary">
                                <tr>
                                    <th scope="col" class="px-6 py-4">Ejemplar</th>
                                    <th scope="col" class="px-6 py-4">Libro</th>
                                    <th scope="col" class="px-6 py-4">Cota / Código de barras</th>
                                    <th scope="col" class="px-6 py-4">Estante</th>
                                    <th scope="col" class="px-6 py-4">Estado</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                @foreach ($transaction->details as $detail)
                                    <tr class="transition duration-150 hover:bg-paper">
                                        <td class="px-6 py-4 font-bold text-coffee">
                                            #{{ $detail->bookCopy?->id ?? $detail->book_copy_id }}
                                        </td>
                                        <td class="px-6 py-4 font-semibold text-primary-active">
                                            {{ $detail->bookCopy?->book?->titulo ?? '—' }}
                                        </td>
                                        <td class="px-6 py-4 text-sm text-ink">
                                            {{ $detail->bookCopy?->cota ?? '—' }} / {{ $detail->bookCopy?->barcode ?? '—' }}
                                        </td>
                                        <td class="px-6 py-4 text-sm text-ink">
                                            {{ $detail->bookCopy?->bookCase?->name ?? '—' }}
                                        </td>
                                        <td class="px-6 py-4 text-sm">
                                            @if($detail->status === 'prestado')
                                                <x-status-badge variant="warning">Prestado</x-status-badge>
                                            @elseif($detail->status === 'devuelto')
                                                <x-status-badge variant="success">Devuelto</x-status-badge>
                                            @elseif($detail->status === 'dañado')
                                                <x-status-badge variant="danger">Dañado</x-status-badge>
                                            @elseif($detail->status === 'perdido')
                                                <x-status-badge variant="danger">Perdido</x-status-badge>
                                            @else
                                                <x-status-badge variant="neutral">{{ ucfirst($detail->status) }}</x-status-badge>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-panel>

        </div>
    </div>
</x-app-layout>
