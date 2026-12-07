<div>
    @php
        $status = \App\Support\Enums\MagangSeminarStatus::class;
        $yes = \App\Models\Magang\MagangSeminarPengajuan::OPTION_YES;
        $no = \App\Models\Magang\MagangSeminarPengajuan::OPTION_NO;
        $participating = $current?->isParticipating() === true;
        $canYes = in_array($yes, $options, true);
        $canNo = in_array($no, $options, true);
        $actor = $portal ? 'Anda' : 'Peserta';
    @endphp

    <x-layout.page-header
        title="Seminar Magang"
        :description="$record->full_name.' · '.$record->registration_number"
        :breadcrumbs="$portal
            ? [
                ['label' => 'Permohonan Magang', 'url' => route('magang.portal.index')],
                ['label' => $record->suratMasuk?->letter_number ?? 'Permohonan', 'url' => $backUrl],
                ['label' => 'Seminar'],
            ]
            : [
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'Seminar', 'url' => route('magang.seminar.index')],
                ['label' => $record->full_name],
            ]"
    >
        <x-slot:actions>
            <x-ui.button variant="outline" icon="heroicon-o-arrow-left" :href="$backUrl" wire:navigate>Kembali</x-ui.button>
            @if ($canVerifyPage)
                <x-ui.button variant="outline" icon="heroicon-o-clipboard-document-check" :href="route('magang.seminar.show', $current)" wire:navigate>Halaman Verifikasi</x-ui.button>
            @endif
        </x-slot:actions>
    </x-layout.page-header>

    <x-ui.alert type="info" title="Seminar bersifat opsional" class="mb-6">
        Seminar bersifat opsional. {{ $portal ? 'Anda' : 'Peserta' }} tetap dapat melanjutkan proses penyelesaian magang apabila tidak mengikuti seminar.
    </x-ui.alert>

    @if ($errors->has('option'))
        <x-ui.alert type="danger" title="Pilihan tidak dapat disimpan" class="mb-6">{{ $errors->first('option') }}</x-ui.alert>
    @endif

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="min-w-0 space-y-6 xl:col-span-2">
            <x-ui.card title="Data Peserta">
                @include('livewire.magang.seminar.partials.peserta-info', ['peserta' => $record, 'pengajuan' => $current])
            </x-ui.card>

            {{-- 1. Pilihan --}}
            <x-ui.card title="1. Pilihan Seminar" subtitle="Tentukan apakah peserta mengikuti seminar magang.">
                @if (! $final)
                    <x-ui.alert type="warning" title="Belum dapat memilih">{{ \App\Services\Magang\MagangSeminarService::NOT_FINAL_MESSAGE }}</x-ui.alert>
                @elseif ($showForm)
                    <div class="space-y-4">
                        <x-ui.input label="Judul Seminar" wire:model="seminar_title" required placeholder="Contoh: Asuhan Keperawatan pada Pasien Hipertensi di Ruang Interna" :error="$errors->first('title')" />
                        <x-ui.textarea label="Catatan (opsional)" wire:model="notes" :rows="3" hint="Informasi tambahan untuk petugas DIKLAT." :error="$errors->first('notes')" />
                        <p class="text-xs text-text-secondary">Belum ada dokumen pendukung yang wajib diunggah. Judul masih dapat diubah sampai pengajuan diverifikasi.</p>
                        <div class="flex flex-wrap justify-end gap-2">
                            <x-ui.button variant="ghost" wire:click="cancelForm">Batal</x-ui.button>
                            <x-ui.button icon="heroicon-o-paper-airplane" wire:click="submitYes" wireTarget="submitYes">Kirim Pengajuan Seminar</x-ui.button>
                        </div>
                    </div>
                @elseif ($current === null)
                    <div class="grid gap-4 sm:grid-cols-2">
                        <button type="button" wire:click="openYes" class="ds-focus group rounded-[var(--radius-lg)] border-2 border-primary/30 bg-primary/5 p-5 text-left transition hover:border-primary">
                            <x-heroicon-o-presentation-chart-bar class="h-7 w-7 text-primary" />
                            <p class="mt-3 text-base font-semibold text-primary">Ya, Ajukan Seminar</p>
                            <p class="mt-1 text-sm text-text-secondary">Isi judul seminar. Pengajuan akan diverifikasi DIKLAT lalu dijadwalkan.</p>
                        </button>
                        <button type="button" wire:click="$set('confirmNo', true)" class="ds-focus group rounded-[var(--radius-lg)] border-2 border-border p-5 text-left transition hover:border-slate-400 dark:border-slate-700">
                            <x-heroicon-o-forward class="h-7 w-7 text-text-secondary" />
                            <p class="mt-3 text-base font-semibold">Tidak Mengikuti Seminar</p>
                            <p class="mt-1 text-sm text-text-secondary">Proses langsung dapat dilanjutkan ke Surat Keterangan Selesai Magang.</p>
                        </button>
                    </div>
                @else
                    <div class="space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-3 text-sm">
                            <div>
                                <p class="font-semibold">{{ $current->optionLabel() }}</p>
                                <p class="text-xs text-text-secondary">Dipilih {{ $current->chosen_at?->translatedFormat('d F Y H:i') }} oleh {{ $current->chooser?->name ?? '-' }}</p>
                            </div>
                            <x-ui.badge :variant="$current->status->color()">{{ $current->status->label() }}</x-ui.badge>
                        </div>

                        @if ($current->status === $status::NotParticipating)
                            <x-ui.alert type="success" title="Tidak mengikuti seminar">
                                {{ $portal ? 'Anda memilih' : 'Peserta memilih' }} tidak mengikuti seminar. Proses dapat dilanjutkan ke Surat Keterangan Selesai Magang.
                            </x-ui.alert>
                        @elseif ($current->status === $status::Rejected)
                            <x-ui.alert type="danger" title="Pengajuan seminar ditolak">
                                Alasan: {{ $current->rejection_reason }}
                                <span class="mt-1 block">Seminar bersifat opsional; pilih Tidak Mengikuti Seminar untuk melanjutkan ke Surat Keterangan Selesai.</span>
                            </x-ui.alert>
                        @endif

                        @if ($canYes || $canNo)
                            <div class="flex flex-wrap gap-2">
                                @if ($canYes)
                                    <x-ui.button variant="outline" icon="heroicon-o-presentation-chart-bar" wire:click="openYes">{{ $current->status === $status::Rejected ? 'Ajukan Seminar Baru' : 'Ubah Pilihan: Ajukan Seminar' }}</x-ui.button>
                                @endif
                                @if ($canNo)
                                    <x-ui.button variant="outline" icon="heroicon-o-forward" wire:click="$set('confirmNo', true)">Tidak Mengikuti Seminar</x-ui.button>
                                @endif
                            </div>
                        @endif
                    </div>
                @endif
            </x-ui.card>

            @if ($participating)
                {{-- 2. Pengajuan --}}
                <x-ui.card title="2. Pengajuan Seminar" :subtitle="'Diajukan '.($current->submitted_at?->translatedFormat('d F Y H:i') ?? '-').($current->revision_count > 0 ? ' · revisi '.$current->revision_count.'x' : '')">
                    @if ($current->status === $status::RevisionRequired)
                        <x-ui.alert type="warning" title="Pengajuan perlu revisi" class="mb-4">
                            {{ $current->revision_notes }}
                            <span class="mt-1 block text-xs">Diminta oleh {{ $current->revisionRequester?->name ?? '-' }} pada {{ $current->revision_requested_at?->translatedFormat('d F Y H:i') }}.</span>
                        </x-ui.alert>
                    @endif

                    @if ($current->isEditable())
                        <div class="space-y-4">
                            <x-ui.input label="Judul Seminar" wire:model="seminar_title" required :error="$errors->first('title')" />
                            <x-ui.textarea label="Catatan (opsional)" wire:model="notes" :rows="3" :error="$errors->first('notes')" />
                            <div class="flex justify-end">
                                <x-ui.button :icon="$current->status === $status::RevisionRequired ? 'heroicon-o-paper-airplane' : 'heroicon-o-check'" wire:click="saveSubmission" wireTarget="saveSubmission">
                                    {{ $current->status === $status::RevisionRequired ? 'Ajukan Ulang' : 'Simpan Perubahan' }}
                                </x-ui.button>
                            </div>
                        </div>
                    @else
                        <dl class="space-y-3 text-sm">
                            <div><dt class="text-xs text-text-secondary">Judul Seminar</dt><dd class="mt-0.5 font-semibold">{{ $current->title }}</dd></div>
                            <div><dt class="text-xs text-text-secondary">Catatan</dt><dd class="mt-0.5 whitespace-pre-line">{{ filled($current->notes) ? $current->notes : '—' }}</dd></div>
                        </dl>
                    @endif
                </x-ui.card>

                {{-- 3. Verifikasi --}}
                <x-ui.card title="3. Verifikasi">
                    @switch(true)
                        @case($current->status === $status::Submitted)
                            <p class="text-sm text-text-secondary">Menunggu verifikasi petugas DIKLAT.</p>
                            @break
                        @case($current->status === $status::RevisionRequired)
                            <p class="text-sm text-text-secondary">Petugas meminta revisi. Perbaiki pengajuan lalu ajukan ulang.</p>
                            @break
                        @case($current->status === $status::Rejected)
                            <p class="text-sm">Ditolak oleh {{ $current->rejecter?->name ?? '-' }} pada {{ $current->rejected_at?->translatedFormat('d F Y H:i') }}.</p>
                            @break
                        @default
                            <p class="text-sm">Disetujui oleh {{ $current->approver?->name ?? '-' }} pada {{ $current->approved_at?->translatedFormat('d F Y H:i') }}.</p>
                    @endswitch
                </x-ui.card>

                {{-- 4. Jadwal & Kehadiran --}}
                <x-ui.card title="4. Jadwal & Kehadiran">
                    @if ($card['code'])
                        <dl class="grid gap-4 text-sm sm:grid-cols-2">
                            <div><dt class="text-xs text-text-secondary">Kode Seminar</dt><dd class="mt-0.5 font-semibold">{{ $card['code'] }}</dd></div>
                            <div><dt class="text-xs text-text-secondary">Tanggal</dt><dd class="mt-0.5 font-medium">{{ $card['date'] }}</dd></div>
                            <div><dt class="text-xs text-text-secondary">Waktu</dt><dd class="mt-0.5 font-medium">{{ $card['time'] }}</dd></div>
                            <div><dt class="text-xs text-text-secondary">Lokasi</dt><dd class="mt-0.5 font-medium">{{ $card['location'] }}</dd></div>
                            <div><dt class="text-xs text-text-secondary">Kehadiran</dt><dd class="mt-1"><x-ui.badge :variant="$card['attendance_color']">{{ $card['attendance'] ?? 'Belum Diisi' }}</x-ui.badge></dd></div>
                        </dl>
                    @else
                        <p class="text-sm text-text-secondary">
                            {{ in_array($current->status, [$status::Approved, $status::Absent], true) ? 'Menunggu penjadwalan seminar oleh DIKLAT.' : 'Jadwal ditentukan setelah pengajuan disetujui.' }}
                        </p>
                    @endif
                    @if ($current->status === $status::Absent)
                        <x-ui.alert type="warning" title="Tidak hadir seminar" class="mt-4">{{ $actor }} tidak hadir pada jadwal seminar. DIKLAT dapat menjadwalkan ulang.</x-ui.alert>
                    @endif
                </x-ui.card>
            @endif

            {{-- 5. Penyelesaian --}}
            <x-ui.card title="{{ $participating ? '5' : '2' }}. Kesiapan Surat Keterangan Selesai">
                <div class="flex flex-wrap items-center gap-3">
                    <x-ui.badge :variant="$readiness['color']" size="lg">{{ $readiness['label'] }}</x-ui.badge>
                    @if ($readiness['reason'])
                        <span class="text-sm text-text-secondary">{{ $readiness['reason'] }}</span>
                    @endif
                </div>
                <p class="mt-3 text-xs text-text-secondary">Syarat: Penilaian Akhir selesai dan seminar berstatus Tidak Mengikuti atau Selesai.</p>
            </x-ui.card>
        </div>

        <div class="min-w-0 space-y-6">
            <x-ui.card title="Timeline Seminar">
                <x-ui.timeline :items="$timeline" />
            </x-ui.card>

            <x-ui.card title="Riwayat Aktivitas">
                @if ($histories->isNotEmpty())
                    <ul class="space-y-3 text-sm">
                        @foreach ($histories as $history)
                            <li class="border-b border-border/60 pb-3 last:border-0 last:pb-0 dark:border-slate-800" wire:key="history-{{ $history->id }}">
                                <p class="font-medium">{{ $history->event?->label() }}</p>
                                @if ($history->subject)<p class="text-text-secondary">{{ $history->subject }}</p>@endif
                                @if ($history->notes)<p class="whitespace-pre-line text-text-secondary">{{ $history->notes }}</p>@endif
                                <p class="mt-0.5 text-xs text-text-secondary">{{ $history->occurred_at?->translatedFormat('d M Y H:i') }} · {{ $history->actor?->name ?? 'Sistem' }}</p>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="text-sm text-text-secondary">Belum ada aktivitas seminar.</p>
                @endif
            </x-ui.card>

            @if ($previous->isNotEmpty())
                <x-ui.card title="Pilihan / Pengajuan Sebelumnya" subtitle="Tetap tersimpan sebagai riwayat.">
                    <ul class="space-y-3 text-sm">
                        @foreach ($previous as $item)
                            <li wire:key="prev-{{ $item->id }}">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-medium">{{ $item->optionLabel() }}</span>
                                    <x-ui.badge size="sm" :variant="$item->status->color()">{{ $item->status->label() }}</x-ui.badge>
                                </div>
                                @if ($item->title)<p class="text-text-secondary">{{ $item->title }}</p>@endif
                                @if ($item->rejection_reason)<p class="text-xs text-danger">Alasan: {{ $item->rejection_reason }}</p>@endif
                                <p class="text-xs text-text-secondary">{{ $item->chosen_at?->translatedFormat('d M Y H:i') }}</p>
                            </li>
                        @endforeach
                    </ul>
                </x-ui.card>
            @endif
        </div>
    </div>

    {{-- Konfirmasi tidak mengikuti seminar --}}
    <div x-data="{ open: @entangle('confirmNo') }" x-cloak>
        <template x-teleport="body">
            <div x-show="open" x-transition.opacity class="fixed inset-0 z-[var(--ds-z-modal)] flex items-end justify-center p-4 sm:items-center" role="dialog" aria-modal="true">
                <div class="ds-overlay" @click="open = false"></div>
                <div class="relative z-20 w-full max-w-md" @click.stop>
                    <div class="ds-card overflow-hidden shadow-elevated">
                        <div class="border-b border-border/80 px-5 py-4 dark:border-slate-800">
                            <h2 class="text-lg font-semibold">Tidak Mengikuti Seminar</h2>
                        </div>
                        <div class="space-y-3 px-5 py-4 text-sm">
                            <p>{{ $record->full_name }} tidak akan mengikuti seminar magang. Tidak ada pengajuan maupun jadwal seminar yang dibuat.</p>
                            <p class="text-text-secondary">Proses dapat dilanjutkan ke Surat Keterangan Selesai Magang.</p>
                        </div>
                        <div class="flex justify-end gap-2 border-t border-border/80 px-5 py-4 dark:border-slate-800">
                            <x-ui.button variant="ghost" x-on:click="open = false">Batal</x-ui.button>
                            <x-ui.button icon="heroicon-o-check" wire:click="chooseNo" wireTarget="chooseNo">Ya, Tidak Mengikuti</x-ui.button>
                        </div>
                    </div>
                </div>
            </div>
        </template>
    </div>
</div>
