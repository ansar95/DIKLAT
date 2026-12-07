<div>
    <x-layout.page-header
        :title="$title"
        :description="$description"
        :breadcrumbs="[
            ['label' => 'Master Data', 'url' => route('master-data.index')],
            ['label' => 'Template Surat', 'url' => route('master-data.letter-templates')],
            ['label' => $mode === 'create' ? 'Tambah' : 'Edit'],
        ]"
    >
        <x-slot:actions>
            <x-ui.button variant="outline" :href="route('master-data.letter-templates')" wire:navigate>Kembali</x-ui.button>
            <x-ui.button variant="outline" icon="heroicon-o-eye" wire:click="refreshPreview" wire:loading.attr="disabled">
                Perbarui Preview
            </x-ui.button>
            <x-ui.button icon="heroicon-o-check" wire:click="save" wire:loading.attr="disabled">
                <span wire:loading.remove wire:target="save">{{ $mode === 'create' ? 'Simpan Template' : 'Simpan Perubahan' }}</span>
                <span wire:loading wire:target="save">Menyimpan...</span>
            </x-ui.button>
        </x-slot:actions>
    </x-layout.page-header>

    <div class="grid gap-6 xl:grid-cols-12">
        <div class="space-y-6 xl:col-span-7">
            <x-ui.card title="Pengaturan Template" subtitle="Identitas template surat">
                <div class="space-y-4">
                    <x-ui.select label="Jenis Surat" wire:model.live="letter_type" required :error="$errors->first('letter_type')" hint="Surat Keterangan Selesai diterbitkan setelah penyelesaian kegiatan disetujui.">
                        @foreach ($letterTypes as $letterTypeOption)
                            <option value="{{ $letterTypeOption->value }}">{{ $letterTypeOption->label() }}</option>
                        @endforeach
                    </x-ui.select>
                    <x-ui.select label="Layanan" wire:model="service_id" hint="Kosongkan untuk template umum" :error="$errors->first('service_id')">
                        <option value="">Template Umum</option>
                        @foreach ($services as $service)
                            <option value="{{ $service->id }}">{{ $service->name }}</option>
                        @endforeach
                    </x-ui.select>
                    <div class="ds-grid-2">
                        <x-ui.input label="Nama Template" wire:model="name" required :error="$errors->first('name')" />
                        <x-ui.input label="Versi" wire:model="version" :error="$errors->first('version')" />
                    </div>
                    <x-ui.toggle label="Status Aktif" wire:model="is_active" :checked="$is_active" />
                </div>
            </x-ui.card>

            <x-ui.card title="Isi Surat" subtitle="Editor mirip Word — termasuk tabel untuk jenis izin, nomor surat, dan data pemohon.">
                <x-ui.rich-editor
                    label="Body Surat"
                    property="body"
                    height="420px"
                    required
                    :error="$errors->first('body')"
                    hint="Gunakan tombol “Jenis izin + nomor” dan “Tabel data pemohon”, atau sisip tabel kosong (2×2 / 3×3 / 4×2). Klik sel tabel lalu + Baris / + Kolom untuk mengubah ukuran."
                />
            </x-ui.card>
        </div>

        <div class="space-y-6 xl:col-span-5">
            <x-ui.card title="Placeholder Tersedia" subtitle="Klik untuk menyisipkan ke posisi kursor">
                <div class="flex flex-wrap gap-2">
                    @foreach ($placeholders as $item)
                        <button
                            type="button"
                            wire:click="insertPlaceholder('{{ $item['key'] }}')"
                            class="rounded-full border border-border bg-white px-3 py-1.5 text-xs font-medium text-text-primary transition hover:border-primary/40 hover:bg-primary/5 dark:bg-slate-950"
                            title="{{ '{'.'{'.$item['key'].'}'.'}' }}"
                        >
                            {{ $item['label'] }}
                        </button>
                    @endforeach
                </div>
                <p class="mt-4 text-xs text-text-secondary">
                    Contoh: <code class="rounded bg-slate-100 px-1 dark:bg-slate-900">@{{nama_pemohon}}</code>
                </p>
            </x-ui.card>

            <x-ui.card title="Preview Isi Surat" subtitle="Contoh dengan data sampel">
                <div class="letter-preview prose prose-sm max-w-none rounded-[var(--radius-lg)] border border-border bg-slate-50 p-4 dark:border-slate-800 dark:bg-slate-900 dark:prose-invert">
                    {!! $previewHtml ?: '<p class="text-text-secondary">Isi surat masih kosong. Klik “Perbarui Preview” setelah menulis.</p>' !!}
                </div>
                <style>
                    .letter-preview { font-family: "Times New Roman", Times, serif; }
                    .letter-preview .judul-surat { text-align: center; font-weight: 700; text-transform: uppercase; text-decoration: underline; margin-bottom: 0.25rem; }
                    .letter-preview .nomor-surat { text-align: center; margin-bottom: 0.85rem; }
                    .letter-preview .mengizinkan { text-align: center; font-weight: 700; letter-spacing: 0.25em; margin: 1rem 0; }
                    .letter-preview table { width: 100%; border-collapse: collapse; margin: 0.75rem 0; }
                    .letter-preview table.surat-info td { border: 1px solid #111; padding: 0.4rem 0.55rem; vertical-align: top; }
                    .letter-preview table.surat-info .col-label { width: 22%; font-weight: 700; text-align: center; vertical-align: middle; }
                    .letter-preview table.surat-info .col-note { width: 16%; font-weight: 700; text-align: center; }
                    .letter-preview table.surat-kepada td,
                    .letter-preview table.surat-detail td { border: 0; padding: 0.15rem 0; }
                    .letter-preview table.surat-kepada .k-label,
                    .letter-preview table.surat-detail .d-label { width: 140px; font-weight: 700; }
                    .letter-preview table.surat-detail.lebar .d-label { width: 210px; }
                    .letter-preview .paragraf { text-align: justify; margin: 0.6rem 0; }
                    .letter-preview table.surat-kepada .k-colon,
                    .letter-preview table.surat-detail .d-colon { width: 14px; text-align: center; }
                </style>
            </x-ui.card>

            <x-ui.alert type="info" title="Catatan">
                Perubahan template hanya berlaku untuk surat yang diterbitkan setelah disimpan. Surat lama tidak berubah otomatis.
            </x-ui.alert>
        </div>
    </div>
</div>
