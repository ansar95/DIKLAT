@props([
    'name',
    'title' => null,
    'width' => '24rem',
    'closable' => true,
])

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
    x-on:open-drawer-{{ $name }}.window="open = true; focusFirst()"
    x-on:close-drawer.window="if (!$event.detail || $event.detail.name === @js($name) || !$event.detail.name) open = false"
    x-on:keydown.escape.window="if (open && @js($closable)) open = false"
    x-effect="document.body.classList.toggle('overflow-hidden', open)"
    x-cloak
    {{ $attributes }}
>
    <template x-teleport="body">
        <div
            x-show="open"
            class="fixed inset-0 z-[var(--ds-z-modal)]"
            role="dialog"
            aria-modal="true"
            :aria-hidden="!open"
        >
            <div
                x-show="open"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                class="ds-overlay"
                @if ($closable)
                    @click="open = false"
                @endif
            ></div>

            <div
                x-ref="panel"
                x-show="open"
                x-transition:enter="transition ease-out duration-300"
                x-transition:enter-start="translate-x-full"
                x-transition:enter-end="translate-x-0"
                x-transition:leave="transition ease-in duration-200"
                x-transition:leave-start="translate-x-0"
                x-transition:leave-end="translate-x-full"
                @click.stop
                class="fixed inset-y-0 right-0 z-20 flex flex-col border-l border-border bg-white shadow-elevated dark:border-slate-800 dark:bg-slate-950"
                style="width: min(100vw, {{ $width }});"
            >
                <div class="flex items-center justify-between gap-4 border-b border-border/80 px-5 py-4 dark:border-slate-800">
                    @if ($title)
                        <h2 id="drawer-title-{{ $name }}" class="text-lg font-semibold text-text-primary dark:text-white">{{ $title }}</h2>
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

                <div class="flex-1 overflow-y-auto px-5 py-4 ds-scrollbar">
                    {{ $slot }}
                </div>

                @isset($footer)
                    <div class="border-t border-border/80 px-5 py-4 dark:border-slate-800">
                        {{ $footer }}
                    </div>
                @endisset
            </div>
        </div>
    </template>
</div>
