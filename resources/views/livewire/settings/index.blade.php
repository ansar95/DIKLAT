<div>
    <x-layout.page-header
        :title="$title"
        :description="$description"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Pengaturan'],
        ]"
    />

    <div class="grid gap-6 xl:grid-cols-12">
        <div class="space-y-6 xl:col-span-7">
            <x-ui.card
                title="Format Nomor Surat Izin"
                subtitle="Atur pola nomor yang dipakai saat surat izin diterbitkan."
            >
                <form wire:submit="saveLetterNumberFormat" class="space-y-5">
                    <x-ui.alert type="info" title="Placeholder tersedia">
                        Gunakan: <code>{PREFIX}</code>, <code>{SERVICE}</code>, <code>{YEAR}</code>,
                        <code>{MONTH}</code> (angka 01–12), <code>{MONTH_ROMAN}</code> (I–XII), <code>{SEQ}</code>.
                        Wajib menyertakan <code>{SEQ}</code>. Zona waktu aplikasi: Makassar (WITA).
                    </x-ui.alert>

                    <x-ui.input
                        label="Format Nomor"
                        wire:model.live.debounce.300ms="letter_number_format"
                        required
                        :error="$errors->first('letter_number_format')"
                        hint="Contoh Romawi: {PREFIX}/SRT/{SERVICE}/{YEAR}/{MONTH_ROMAN}/{SEQ}"
                        :disabled="! $canUpdate"
                    />

                    <div class="ds-grid-2">
                        <x-ui.input
                            label="Prefix"
                            wire:model.live.debounce.300ms="letter_number_prefix"
                            required
                            :error="$errors->first('letter_number_prefix')"
                            :disabled="! $canUpdate"
                        />
                        <x-ui.input
                            label="Panjang Nomor Urut"
                            type="number"
                            min="1"
                            max="8"
                            wire:model.live="letter_number_seq_padding"
                            required
                            :error="$errors->first('letter_number_seq_padding')"
                            hint="Contoh 4 → 0001"
                            :disabled="! $canUpdate"
                        />
                    </div>

                    <div class="rounded-[var(--radius-lg)] border border-border bg-slate-50 p-4 dark:bg-slate-900">
                        <p class="text-xs font-semibold uppercase tracking-wide text-text-secondary">Contoh hasil</p>
                        <p class="mt-1 font-mono text-sm font-semibold text-primary">{{ $letterNumberPreview }}</p>
                    </div>

                    @if ($canUpdate)
                        <div class="flex flex-wrap justify-end gap-3">
                            <x-ui.button
                                type="button"
                                variant="outline"
                                wire:click="resetLetterNumberFormat"
                                wire:confirm="Kembalikan format nomor surat ke default sistem?"
                            >
                                Reset Default
                            </x-ui.button>
                            <x-ui.button type="submit" icon="heroicon-o-check" wire:loading.attr="disabled">
                                <span wire:loading.remove wire:target="saveLetterNumberFormat">Simpan Format Nomor</span>
                                <span wire:loading wire:target="saveLetterNumberFormat">Menyimpan...</span>
                            </x-ui.button>
                        </div>
                    @else
                        <x-ui.alert type="warning" title="Hanya lihat">
                            Anda tidak memiliki izin untuk mengubah pengaturan.
                        </x-ui.alert>
                    @endif
                </form>
            </x-ui.card>

            <x-ui.card
                title="Kop Surat Izin"
                subtitle="File gambar kop resmi yang ditampilkan di bagian atas PDF surat izin."
            >
                <form wire:submit="saveLetterhead" class="space-y-5" novalidate>
                    <x-ui.alert type="info" title="Panduan">
                        Unggah gambar kop surat (JPG/PNG). Disarankan lebar ±210mm (A4), tinggi proporsional, latar putih, resolusi jelas. Perubahan berlaku untuk surat yang diterbitkan setelah ini.
                    </x-ui.alert>

                    @if ($hasLetterhead && $letterheadUrl)
                        <div class="rounded-[var(--radius-lg)] border border-border bg-slate-50 p-4 dark:bg-slate-900">
                            <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-text-secondary">Kop Surat Saat Ini</p>
                            <img
                                src="{{ $letterheadUrl }}"
                                alt="Kop surat"
                                class="mx-auto max-h-40 w-full object-contain"
                            />
                            <p class="mt-2 text-xs text-text-secondary">{{ $letterheadPath }}</p>
                        </div>
                    @else
                        <x-ui.empty-state
                            title="Belum ada kop surat"
                            description="Tanpa file kop, surat izin memakai header teks nama institusi."
                            icon="heroicon-o-photo"
                        />
                    @endif

                    @if ($canUpdate)
                        <x-ui.file-upload
                            label="Unggah Kop Surat"
                            wire:model="letterhead"
                            accept=".jpg,.jpeg,.png,image/jpeg,image/png"
                            :max-size-mb="$proofMaxMb"
                            :required="! $hasLetterhead"
                            :hint="'Format JPG, JPEG, atau PNG. Maksimal '.$proofMaxMb.' MB.'"
                            :error="$errors->first('letterhead')"
                        />
                        <div wire:loading wire:target="letterhead" class="text-xs text-text-secondary">Mengunggah file...</div>

                        @if ($letterhead)
                            <div class="rounded-[var(--radius-lg)] border border-border bg-white p-4 text-sm dark:bg-slate-950">
                                <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-text-secondary">Preview File Baru</p>
                                <p class="font-medium">{{ $letterhead->getClientOriginalName() }}</p>
                                @if (str_starts_with((string) $letterhead->getMimeType(), 'image/'))
                                    <img src="{{ $letterhead->temporaryUrl() }}" alt="Preview kop" class="mt-3 max-h-40 rounded-[var(--radius-md)] object-contain" />
                                @endif
                            </div>
                        @endif

                        <div class="flex flex-wrap justify-end gap-3">
                            @if ($hasLetterhead)
                                <x-ui.button
                                    type="button"
                                    variant="danger"
                                    wire:click="removeLetterhead"
                                    wire:confirm="Hapus kop surat saat ini?"
                                >
                                    Hapus Kop
                                </x-ui.button>
                            @endif
                            <x-ui.button type="submit" icon="heroicon-o-check" wire:loading.attr="disabled">
                                <span wire:loading.remove wire:target="saveLetterhead">Simpan Kop Surat</span>
                                <span wire:loading wire:target="saveLetterhead">Menyimpan...</span>
                            </x-ui.button>
                        </div>
                    @else
                        <x-ui.alert type="warning" title="Hanya lihat">
                            Anda tidak memiliki izin untuk mengubah pengaturan.
                        </x-ui.alert>
                    @endif
                </form>
            </x-ui.card>
        </div>

        <div class="space-y-6 xl:col-span-5">
            <x-ui.card title="Identitas Institusi" subtitle="Dipakai sebagai header teks jika kop belum diunggah">
                <div class="space-y-3 text-sm">
                    <div>
                        <p class="text-xs text-text-secondary">Nama Institusi</p>
                        <p class="font-medium">{{ $institution['name'] ?? '—' }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-text-secondary">Unit / Bidang</p>
                        <p class="font-medium">{{ $institution['unit'] ?? '—' }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-text-secondary">Kota</p>
                        <p class="font-medium">{{ $institution['city'] ?? '—' }}</p>
                    </div>
                </div>
                <p class="mt-4 text-xs text-text-secondary">
                    Nilai ini diambil dari konfigurasi aplikasi (.env). Ubah melalui administrator sistem jika diperlukan.
                </p>
            </x-ui.card>

            <x-ui.card title="Dampak pada Surat">
                <ul class="list-disc space-y-2 pl-5 text-sm text-text-secondary">
                    <li>Format nomor hanya berlaku untuk surat yang diterbitkan setelah disimpan.</li>
                    <li>Generate ulang surat lama tidak mengubah nomor yang sudah terbit.</li>
                    <li>Kop surat muncul di bagian atas PDF surat izin.</li>
                </ul>
            </x-ui.card>
        </div>
    </div>
</div>
