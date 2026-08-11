<div>
    <div
        x-data="{ open: @entangle('open') }"
        x-on:keydown.escape.window="if (open) $wire.cancel()"
        x-cloak
    >
        <template x-teleport="body">
            <div
                x-show="open"
                class="fixed inset-0 z-[var(--ds-z-modal)] flex items-end justify-center p-4 sm:items-center"
                role="dialog"
                aria-modal="true"
                :aria-hidden="!open"
            >
                <div
                    x-show="open"
                    x-transition.opacity
                    class="ds-overlay"
                    @click="$wire.cancel()"
                ></div>

                <div
                    x-show="open"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 scale-95"
                    x-transition:enter-end="opacity-100 scale-100"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="opacity-100 scale-100"
                    x-transition:leave-end="opacity-0 scale-95"
                    class="relative z-10 w-full max-w-md animate-scale-in rounded-[var(--radius-lg)] border border-border bg-white p-5 shadow-elevated dark:border-slate-800 dark:bg-slate-950"
                >
                    <h3 class="text-base font-semibold text-text-primary dark:text-white">{{ $title }}</h3>
                    <p class="mt-2 text-sm text-text-secondary">{{ $message }}</p>

                    <div class="mt-5 flex flex-wrap justify-end gap-2">
                        <x-ui.button variant="ghost" wire:click="cancel">{{ $cancelLabel }}</x-ui.button>
                        <x-ui.button wire:click="confirm" wireTarget="confirm">{{ $confirmLabel }}</x-ui.button>
                    </div>
                </div>
            </div>
        </template>
    </div>
</div>
