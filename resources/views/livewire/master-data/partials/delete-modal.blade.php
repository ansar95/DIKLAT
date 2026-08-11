<div
    x-data="{ open: @entangle('confirmingDelete') }"
    x-cloak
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
            @keydown.escape.window="open = false; $wire.closePanels()"
        >
            <div
                class="ds-overlay"
                @click="open = false; $wire.closePanels()"
            ></div>

            <div
                x-show="open"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                @click.stop
                class="relative z-10 w-full max-w-md"
            >
                <div class="ds-card overflow-hidden shadow-elevated">
                    <div class="border-b border-border/80 px-5 py-4 dark:border-slate-800">
                        <h2 class="text-lg font-semibold text-text-primary dark:text-white">
                            {{ $title ?? 'Konfirmasi Hapus' }}
                        </h2>
                    </div>

                    <div class="px-5 py-4">
                        <p class="text-sm text-text-secondary">
                            {{ $message ?? 'Data yang dihapus tidak dapat dikembalikan. Apakah Anda yakin ingin melanjutkan?' }}
                        </p>
                    </div>

                    <div class="flex items-center justify-end gap-2 border-t border-border/80 px-5 py-4 dark:border-slate-800">
                        <x-ui.button variant="ghost" wire:click="closePanels">
                            Batal
                        </x-ui.button>
                        <x-ui.button
                            variant="danger"
                            wire:click="delete"
                            wire:loading.attr="disabled"
                            wire:target="delete"
                        >
                            <span wire:loading.remove wire:target="delete">Ya, Hapus</span>
                            <span wire:loading wire:target="delete">Menghapus...</span>
                        </x-ui.button>
                    </div>
                </div>
            </div>
        </div>
    </template>
</div>
