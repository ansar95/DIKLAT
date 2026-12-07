<div>
    @php
        $backUrl = $record ? route('magang.orientasi.show', $record) : route('magang.orientasi.index');
    @endphp

    <x-layout.page-header
        :title="$title"
        :description="$record ? $record->code.' · '.$record->status->label() : 'Jadwal orientasi ditentukan oleh DIKLAT dan dapat diikuti banyak peserta.'"
        :breadcrumbs="array_values(array_filter([
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Orientasi', 'url' => route('magang.orientasi.index')],
            $record ? ['label' => $record->code, 'url' => route('magang.orientasi.show', $record)] : null,
            ['label' => $record ? 'Ubah' : 'Tambah'],
        ]))"
    >
        <x-slot:actions>
            <x-ui.button variant="outline" icon="heroicon-o-arrow-left" :href="$backUrl" wire:navigate>Kembali</x-ui.button>
        </x-slot:actions>
    </x-layout.page-header>

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="min-w-0 space-y-6 xl:col-span-2">
            @if ($isScheduled && $participantCount > 0)
                <x-ui.alert type="info" title="Jadwal sudah diterbitkan">
                    Perubahan akan dicatat pada riwayat dan email pemberitahuan perubahan jadwal dikirim ke {{ $participantCount }} peserta.
                </x-ui.alert>
            @endif

            <x-ui.card title="Informasi Jadwal" subtitle="Tanggal, waktu, dan lokasi pelaksanaan orientasi.">
                <div class="grid gap-5 sm:grid-cols-3">
                    <x-ui.input type="date" label="Tanggal" wire:model="date" required :error="$errors->first('date')" />
                    <x-ui.input type="time" label="Waktu Mulai" wire:model="start_time" required :error="$errors->first('start_time')" />
                    <x-ui.input type="time" label="Waktu Selesai" wire:model="end_time" required :error="$errors->first('end_time')" />
                    <div class="sm:col-span-3">
                        <x-ui.input label="Lokasi" wire:model="location" placeholder="Contoh: Aula RSUD Daya" required :error="$errors->first('location')" />
                    </div>
                    <div class="sm:col-span-3">
                        <x-ui.input label="Judul" wire:model="orientation_title" placeholder="Contoh: Orientasi Peserta Magang Periode Oktober" required :error="$errors->first('title')" />
                    </div>
                    <div class="sm:col-span-3">
                        <x-ui.textarea label="Catatan (opsional)" wire:model="notes" :rows="3" hint="Contoh: Peserta wajib membawa identitas dan menggunakan pakaian rapi. Ditampilkan pada email peserta." :error="$errors->first('notes')" />
                    </div>
                    @if ($record)
                        <div class="sm:col-span-3">
                            <x-ui.textarea label="Keterangan Perubahan (opsional)" wire:model="change_note" :rows="2" hint="Dicatat pada riwayat dan disertakan pada email perubahan jadwal." :error="$errors->first('change_note')" />
                        </div>
                    @endif
                </div>
            </x-ui.card>
        </div>

        <div class="min-w-0 space-y-6">
            <x-ui.card title="Simpan Jadwal">
                <div class="space-y-3 text-sm text-text-secondary">
                    @if ($record)
                        <p>Status saat ini: <x-ui.badge :variant="$record->status->color()">{{ $record->status->label() }}</x-ui.badge></p>
                        <p>Jumlah peserta: <strong class="text-text-primary dark:text-white">{{ $participantCount }}</strong></p>
                    @else
                        <p><strong class="text-text-primary dark:text-white">Simpan sebagai Draft</strong> bila jadwal masih disusun. Email belum dikirim ke peserta.</p>
                        <p><strong class="text-text-primary dark:text-white">Simpan &amp; Terbitkan</strong> untuk langsung berstatus Terjadwal. Setiap peserta yang ditambahkan akan menerima email jadwal.</p>
                        <p>Kode jadwal (ORI-MAG-…) dibuat otomatis.</p>
                    @endif
                </div>
                <div class="mt-5 space-y-2">
                    @if ($record)
                        <x-ui.button class="w-full" icon="heroicon-o-check" wire:click="save" wireTarget="save">Simpan Perubahan</x-ui.button>
                    @else
                        @if ($canSchedule)
                            <x-ui.button class="w-full" icon="heroicon-o-calendar-days" wire:click="save(true)" wireTarget="save">Simpan &amp; Terbitkan</x-ui.button>
                        @endif
                        <x-ui.button class="w-full" :variant="$canSchedule ? 'outline' : 'primary'" icon="heroicon-o-document" wire:click="save(false)" wireTarget="save">Simpan sebagai Draft</x-ui.button>
                    @endif
                    <x-ui.button class="w-full" variant="ghost" :href="$backUrl" wire:navigate>Batal</x-ui.button>
                </div>
            </x-ui.card>
        </div>
    </div>
</div>
