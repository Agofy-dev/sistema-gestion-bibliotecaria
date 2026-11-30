@props([
    'name',
    'show' => false,
    'maxWidth' => '2xl',
    'title' => null,
    'labelledby' => null,
    'describedby' => null,
])

@php
$maxWidth = [
    'sm' => 'sm:max-w-sm',
    'md' => 'sm:max-w-md',
    'lg' => 'sm:max-w-lg',
    'xl' => 'sm:max-w-xl',
    '2xl' => 'sm:max-w-2xl',
][$maxWidth];

$dialogId = 'modal-'.\Illuminate\Support\Str::slug($name).'-dialog';
$dialogTitleId = $dialogId.'-title';
@endphp

<div
    x-data="{
        show: @js($show),
        dialog: null,
        previouslyFocused: null,
        pendingTrigger: null,
        backgroundHidden: [],
        preferFirstFocusable: {{ $attributes->has('focusable') ? 'true' : 'false' }},
        focusableElements(root) {
            const selector = 'a[href], button:not([disabled]), input:not([type=\'hidden\']):not([disabled]), textarea:not([disabled]), select:not([disabled]), details, [tabindex]:not([tabindex=\'-1\'])';
            return [...root.querySelectorAll(selector)]
                .filter(el => ! el.hasAttribute('disabled') && el.getClientRects().length > 0);
        },
        trapFocus(event) {
            const dialog = this.dialog;
            if (! dialog) {
                return;
            }

            const items = this.focusableElements(dialog);
            if (items.length === 0) {
                event.preventDefault();
                dialog.focus();
                return;
            }

            const first = items[0];
            const last = items[items.length - 1];
            const active = document.activeElement;

            if (event.shiftKey && (active === first || active === dialog || ! dialog.contains(active))) {
                event.preventDefault();
                last.focus();
            } else if (! event.shiftKey && (active === last || active === dialog || ! dialog.contains(active))) {
                event.preventDefault();
                first.focus();
            }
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
        ensureAccessibleName(dialog) {
            if (dialog.hasAttribute('aria-labelledby') || dialog.hasAttribute('aria-label')) {
                return;
            }

            const heading = dialog.querySelector('h1, h2, h3, h4, h5, h6');
            if (! heading) {
                dialog.setAttribute('aria-label', 'Diálogo');
                return;
            }

            if (! heading.id) {
                heading.id = '{{ $dialogTitleId }}';
            }
            dialog.setAttribute('aria-labelledby', heading.id);
        },
        focusDialog(dialog) {
            let attempts = 3;
            const attempt = () => {
                const first = this.preferFirstFocusable ? this.focusableElements(dialog)[0] : null;
                (first || dialog).focus();

                const focused = document.activeElement;
                const done = dialog.contains(focused) && (! this.preferFirstFocusable || focused !== dialog);

                if (! done && attempts > 0) {
                    attempts -= 1;
                    window.requestAnimationFrame(attempt);
                }
            };

            attempt();
        },
        openDialog() {
            const dialog = document.getElementById('{{ $dialogId }}');
            if (! dialog) {
                return;
            }

            this.dialog = dialog;
            this.previouslyFocused = this.pendingTrigger instanceof HTMLElement && this.pendingTrigger.isConnected
                ? this.pendingTrigger
                : (document.activeElement instanceof HTMLElement ? document.activeElement : null);
            this.pendingTrigger = null;
            document.body.classList.add('overflow-y-hidden');
            this.ensureAccessibleName(dialog);

            setTimeout(() => {
                if (! this.show) {
                    return;
                }

                this.focusDialog(dialog);
                this.hideBackground(dialog);
            }, 0);
        },
        closeDialog() {
            document.body.classList.remove('overflow-y-hidden');
            this.restoreBackground();

            const target = this.previouslyFocused;
            this.previouslyFocused = null;
            this.dialog = null;

            if (target && target.isConnected) {
                setTimeout(() => target.focus(), 0);
            }
        },
    }"
    x-init="$watch('show', value => value ? openDialog() : closeDialog()); if (show) openDialog()"
    x-on:open-modal.window="if ($event.detail == '{{ $name }}') { pendingTrigger = $event.target instanceof Element ? ($event.target.closest('button, a[href], [tabindex]') || $event.target) : null; show = true }"
    x-on:close-modal.window="$event.detail == '{{ $name }}' ? show = false : null"
    x-on:close.stop="show = false"
    x-on:keydown.escape.window="show = false"
    x-on:keydown.window="if (show && $event.key === 'Tab') { trapFocus($event) }"
    x-on:focusin.window="if (show && dialog && ! dialog.contains($event.target)) { focusDialog(dialog) }"
    x-show="show"
    class="fixed inset-0 overflow-y-auto px-4 py-6 sm:px-0 z-50"
    style="display: {{ $show ? 'block' : 'none' }};"
>
    <div
        x-show="show"
        aria-hidden="true"
        class="fixed inset-0 transform transition-all"
        x-on:click="show = false"
        x-transition:enter="ease-out duration-300"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="ease-in duration-200"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
    >
        <div class="absolute inset-0 bg-primary-active opacity-75"></div>
    </div>

    <div
        id="{{ $dialogId }}"
        x-ref="dialog"
        x-show="show"
        role="dialog"
        aria-modal="true"
        @if ($labelledby)
            aria-labelledby="{{ $labelledby }}"
        @elseif ($title)
            aria-labelledby="{{ $dialogTitleId }}"
        @endif
        @if ($describedby)
            aria-describedby="{{ $describedby }}"
        @endif
        tabindex="-1"
        class="mb-6 rounded-lg border border-line bg-parchment overflow-hidden shadow-xl transform transition-all sm:w-full {{ $maxWidth }} sm:mx-auto focus:outline-none"
        x-transition:enter="ease-out duration-300"
        x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
        x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
        x-transition:leave="ease-in duration-200"
        x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
        x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
    >
        @if ($title)
            <h2 id="{{ $dialogTitleId }}" class="sr-only">{{ $title }}</h2>
        @endif

        {{ $slot }}
    </div>
</div>
