@props([
    'name',
    'title' => null,
    'maxWidth' => 'lg',
    'closable' => true,
])

@php
    $maxWidths = [
        'sm' => 'max-w-sm',
        'md' => 'max-w-md',
        'lg' => 'max-w-lg',
        'xl' => 'max-w-xl',
        '2xl' => 'max-w-2xl',
    ];
@endphp

<div
    x-data="{
        open: false,
        focusFirst() {
            this.$nextTick(() => {
                const panel = this.$refs.panel;
                if (!panel) return;
                const focusable = panel.querySelectorAll(
                    'a[href], button:not([disabled]), textarea:not([disabled]), input:not([disabled]), select:not([disabled]), [tabindex]:not([tabindex=\'-1\'])'
                );
                if (focusable.length) focusable[0].focus();
            });
        },
    }"
    x-on:open-modal-{{ $name }}.window="open = true; focusFirst()"
    x-on:close-modal.window="if (!$event.detail || $event.detail.name === @js($name) || !$event.detail.name) open = false"
    x-on:keydown.escape.window="if (open && @js($closable)) open = false"
    x-effect="document.body.classList.toggle('overflow-hidden', open)"
    x-cloak
    {{ $attributes }}
>
    <template x-teleport="body">
        <div
            x-show="open"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="fixed inset-0 z-[var(--ds-z-modal)] flex items-end justify-center p-4 sm:items-center"
            role="dialog"
            aria-modal="true"
            :aria-hidden="!open"
        >
            <div
                class="ds-overlay"
                @if ($closable)
                    @click="open = false"
                @endif
            ></div>

            <div
                x-ref="panel"
                x-show="open"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                @click.stop
                class="relative z-20 w-full {{ $maxWidths[$maxWidth] ?? $maxWidths['lg'] }}"
            >
                <div class="ds-card overflow-hidden shadow-elevated animate-scale-in">
                    @if ($title || $closable)
                        <div class="flex items-start justify-between gap-4 border-b border-border/80 px-5 py-4 dark:border-slate-800">
                            @if ($title)
                                <h2 id="modal-title-{{ $name }}" class="text-lg font-semibold text-text-primary dark:text-white">{{ $title }}</h2>
                            @else
                                <span></span>
                            @endif

                            @if ($closable)
                                <button
                                    type="button"
                                    class="ds-focus ds-ripple inline-flex h-8 w-8 items-center justify-center rounded-lg text-text-secondary transition hover:bg-slate-100 dark:hover:bg-slate-800"
                                    @click="open = false"
                                    aria-label="Tutup"
                                >
                                    <x-heroicon-o-x-mark class="h-5 w-5" />
                                </button>
                            @endif
                        </div>
                    @endif

                    <div class="px-5 py-4">
                        {{ $slot }}
                    </div>

                    @isset($footer)
                        <div class="flex items-center justify-end gap-2 border-t border-border/80 px-5 py-4 dark:border-slate-800">
                            {{ $footer }}
                        </div>
                    @endisset
                </div>
            </div>
        </div>
    </template>
</div>
