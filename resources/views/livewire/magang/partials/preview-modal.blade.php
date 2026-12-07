{{-- Dipicu dengan: $dispatch('magang-preview', { url, name, kind: 'pdf' | 'image' | 'other' }) --}}
<div
    wire:ignore
    x-data="{ url: '', name: '', kind: 'other' }"
    x-on:magang-preview.window="url = $event.detail.url; name = $event.detail.name; kind = $event.detail.kind; $dispatch('open-modal-magang-preview')"
>
    <x-ui.modal name="magang-preview" title="Pratinjau Dokumen" maxWidth="2xl">
        <p class="mb-3 truncate text-sm font-medium text-text-primary dark:text-slate-100" x-text="name"></p>

        <template x-if="kind === 'pdf'">
            <iframe :src="url" class="h-[70vh] w-full rounded-lg border border-border dark:border-slate-700" title="Pratinjau PDF"></iframe>
        </template>

        <template x-if="kind === 'image'">
            <div class="flex justify-center rounded-lg bg-slate-50 p-2 dark:bg-slate-800">
                <img :src="url" :alt="name" class="max-h-[70vh] w-auto rounded" />
            </div>
        </template>

        <template x-if="kind === 'other'">
            <div class="rounded-lg border border-dashed border-border p-8 text-center text-sm text-text-secondary dark:border-slate-700">
                Pratinjau tidak tersedia untuk format ini. Gunakan tombol "Buka Dokumen".
            </div>
        </template>

        <x-slot:footer>
            <x-ui.button variant="ghost" x-on:click="$dispatch('close-modal', { name: 'magang-preview' })">Tutup</x-ui.button>
            <a :href="url" target="_blank" rel="noopener" class="ds-focus inline-flex h-10 items-center gap-2 rounded-[var(--radius-md)] bg-primary px-4 text-sm font-medium text-white shadow-soft hover:bg-primary-700">
                <x-heroicon-o-arrow-top-right-on-square class="h-4 w-4" />
                Buka Dokumen
            </a>
        </x-slot:footer>
    </x-ui.modal>
</div>
