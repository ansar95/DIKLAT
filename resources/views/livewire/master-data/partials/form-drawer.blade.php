@props(['title' => 'Form', 'width' => '32rem'])

<div
    x-data="{ open: @entangle('showForm') }"
    x-effect="document.body.classList.toggle('overflow-hidden', open)"
    x-cloak
>
    <template x-teleport="body">
        <div
            x-show="open"
            class="fixed inset-0 z-[var(--ds-z-modal)]"
            role="dialog"
            aria-modal="true"
            @keydown.escape.window="open = false; $wire.closePanels()"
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
                @click="open = false; $wire.closePanels()"
            ></div>

            <div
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
                    <h2 class="text-lg font-semibold text-text-primary dark:text-white">{{ $title }}</h2>
                    <button
                        type="button"
                        class="ds-focus inline-flex h-8 w-8 items-center justify-center rounded-lg text-text-secondary transition hover:bg-slate-100 dark:hover:bg-slate-800"
                        @click="open = false; $wire.closePanels()"
                        aria-label="Tutup"
                    >
                        <x-heroicon-o-x-mark class="h-5 w-5" />
                    </button>
                </div>

                <div class="flex-1 overflow-y-auto px-5 py-4 ds-scrollbar">
                    {{ $slot }}
                </div>

                @isset($footer)
                    <div class="border-t border-border/80 px-5 py-4 dark:border-slate-800">
                        {{ $footer }}
                    </div>
                @else
                    <div class="flex items-center justify-end gap-2 border-t border-border/80 px-5 py-4 dark:border-slate-800">
                        <x-ui.button variant="ghost" wire:click="closePanels">Batal</x-ui.button>
                        <x-ui.button
                            wire:click="save"
                            wire:loading.attr="disabled"
                            wire:target="save"
                        >
                            <span wire:loading.remove wire:target="save">Simpan</span>
                            <span wire:loading wire:target="save">Menyimpan...</span>
                        </x-ui.button>
                    </div>
                @endisset
            </div>
        </div>
    </template>
</div>
