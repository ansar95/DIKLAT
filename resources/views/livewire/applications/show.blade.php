<div>
    <x-layout.page-header
        :title="$title"
        :description="$description"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Pengajuan', 'url' => route('applications.index')],
            ['label' => $application->displayNumber()],
        ]"
    >
        <x-slot:actions>
            <x-ui.button variant="outline" :href="route('applications.index')">Kembali</x-ui.button>
            @if ($letter && auth()->user()?->hasEffectivePermission('letters.download'))
                <x-ui.button variant="secondary" :href="route('letters.show', $letter)" wire:navigate>Lihat Surat Izin</x-ui.button>
                <x-ui.button icon="heroicon-o-arrow-down-tray" :href="$letter->downloadUrl()">Unduh Surat Izin</x-ui.button>
            @endif
            @if ($canConfirmCompletion)
                <x-ui.button icon="heroicon-o-flag" :href="route('completion.confirm', $application)" wire:navigate>Konfirmasi Selesai Kegiatan</x-ui.button>
            @endif
            @if ($application->isDraft())
                <x-ui.button variant="outline" :href="route('applications.edit', $application)">Ubah Draft</x-ui.button>
                <x-ui.button wire:click="submit" wire:confirm="Kirim pengajuan ini sekarang?">Kirim Pengajuan</x-ui.button>
                <x-ui.button variant="danger" wire:click="delete" wire:confirm="Hapus draft pengajuan ini?">Hapus</x-ui.button>
            @endif
        </x-slot:actions>
    </x-layout.page-header>

    <div class="mb-6 flex flex-wrap items-center gap-3">
        <x-ui.badge :variant="$application->status?->color() ?? 'gray'" size="lg">{{ $application->status?->label() }}</x-ui.badge>
        <x-ui.badge :variant="$application->slaTone()">SLA: {{ $application->slaLabel() }}</x-ui.badge>
        <span class="text-sm text-text-secondary">{{ $application->service?->name }} · {{ $application->type?->label() }}</span>
    </div>

    @if ($canReviseDocuments)
        <x-ui.alert type="warning" title="Pengajuan perlu revisi dokumen" class="mb-6">
            Unggah ulang hanya dokumen yang diminta revisi. Setelah seluruh dokumen revisi diganti, status akan kembali ke Menunggu Verifikasi.
        </x-ui.alert>
    @endif

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            <x-ui.card title="Informasi Pemohon">
                <div class="ds-grid-2 text-sm">
                    <div>
                        <p class="text-xs text-text-secondary">Nama</p>
                        <p class="font-medium">
                            <a href="{{ route('applicants.show', $application->applicant_id) }}" class="text-primary hover:underline" wire:navigate>
                                {{ $application->applicant?->full_name }}
                            </a>
                        </p>
                    </div>
                    <div>
                        <p class="text-xs text-text-secondary">Email</p>
                        <p class="font-medium">{{ $application->applicant?->email }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-text-secondary">Nomor HP</p>
                        <p class="font-medium">{{ $application->applicant?->phone }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-text-secondary">Kampus</p>
                        <p class="font-medium">{{ $application->applicant?->campus?->name }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-text-secondary">Program Studi</p>
                        <p class="font-medium">{{ $application->applicant?->studyProgram?->name }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-text-secondary">Jurusan</p>
                        <p class="font-medium">{{ $application->applicant?->major?->name }}</p>
                    </div>
                </div>
            </x-ui.card>

            <x-ui.card title="Informasi Pengajuan">
                <div class="ds-grid-2 text-sm">
                    <div class="md:col-span-2">
                        <p class="text-xs text-text-secondary">Judul / Tujuan</p>
                        <p class="font-medium">{{ $application->title }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-text-secondary">Nomor Registrasi</p>
                        <p class="font-medium">{{ $application->displayNumber() }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-text-secondary">{{ $application->isResearch() ? 'Lama Penelitian' : 'Periode' }}</p>
                        <p class="font-medium">
                            {{ $application->start_date?->format('d/m/Y') ?? '—' }}
                            —
                            {{ $application->end_date?->format('d/m/Y') ?? '—' }}
                        </p>
                    </div>
                    <div class="md:col-span-2">
                        <p class="text-xs text-text-secondary">Unit Tujuan</p>
                        <p class="font-medium">{{ $application->hospitalUnits->pluck('name')->implode(', ') ?: '—' }}</p>
                    </div>

                    @if ($application->isResearch())
                        <div>
                            <p class="text-xs text-text-secondary">Jenis Pengambilan Data</p>
                            <p class="font-medium">{{ $collectionTypeLabel !== '-' ? $collectionTypeLabel : '—' }}</p>
                        </div>
                        <div class="md:col-span-2">
                            <p class="text-xs text-text-secondary">Judul Penelitian</p>
                            <p class="font-medium">{{ $application->title }}</p>
                        </div>
                        <div class="md:col-span-2">
                            <p class="text-xs text-text-secondary">Latar Belakang</p>
                            <p class="font-medium whitespace-pre-line">{{ $form['background'] ?? '—' }}</p>
                        </div>
                        <div class="md:col-span-2">
                            <p class="text-xs text-text-secondary">Ketua Peneliti</p>
                            <p class="font-medium">{{ $form['lead_researcher_name'] ?? '—' }}</p>
                        </div>
                    @endif

                    @if ($application->isDataCollection())
                        <div>
                            <p class="text-xs text-text-secondary">Jenis Pengambilan Data</p>
                            <p class="font-medium">{{ $collectionTypeLabel !== '-' ? $collectionTypeLabel : '—' }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-text-secondary">Mode</p>
                            <p class="font-medium">{{ $participantMode?->label() ?? '—' }}</p>
                        </div>
                        <div class="md:col-span-2">
                            <p class="text-xs text-text-secondary">Tujuan</p>
                            <p class="font-medium whitespace-pre-line">{{ $form['purpose'] ?? '—' }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-text-secondary">Lokasi Pengambilan Data</p>
                            <p class="font-medium">{{ $form['location'] ?? '—' }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-text-secondary">Jumlah Anggota</p>
                            <p class="font-medium">{{ $form['member_count'] ?? '—' }}</p>
                        </div>
                        <div class="md:col-span-2">
                            <p class="text-xs text-text-secondary">Keterangan</p>
                            <p class="font-medium whitespace-pre-line">{{ $form['notes'] ?? '—' }}</p>
                        </div>
                    @endif
                </div>
            </x-ui.card>

            @if ($application->members->isNotEmpty())
                <x-ui.card title="Anggota">
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead>
                                <tr class="text-left text-xs uppercase text-text-secondary">
                                    <th class="py-2 pr-4">Nama</th>
                                    <th class="py-2 pr-4">NIM</th>
                                    <th class="py-2 pr-4">Prodi</th>
                                    <th class="py-2 pr-4">Email</th>
                                    <th class="py-2">HP</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($application->members as $member)
                                    <tr class="border-t border-border">
                                        <td class="py-2 pr-4 font-medium">{{ $member->name }}</td>
                                        <td class="py-2 pr-4">{{ $member->nim ?: '—' }}</td>
                                        <td class="py-2 pr-4">{{ $member->studyProgram?->name ?: '—' }}</td>
                                        <td class="py-2 pr-4">{{ $member->email ?: '—' }}</td>
                                        <td class="py-2">{{ $member->phone ?: '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </x-ui.card>
            @endif

            <x-ui.card title="Daftar Persyaratan & Dokumen">
                <div class="space-y-3">
                    @forelse ($requirements as $requirement)
                        @php
                            $doc = $application->documents->firstWhere('service_requirement_id', $requirement->id);
                            $needsRevision = $canReviseDocuments && $doc && $doc->needsRevision();
                            $mimes = collect(explode(',', (string) $requirement->allowed_mimes))->map(fn ($m) => trim($m))->filter();
                            $accept = $mimes->map(fn ($m) => '.'.$m)->implode(',');
                        @endphp
                        <div @class([
                            'rounded-[var(--radius-lg)] border p-4',
                            'border-amber-300 bg-amber-50/60 dark:border-amber-700 dark:bg-amber-950/20' => $needsRevision,
                            'border-border' => ! $needsRevision,
                        ])>
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <p class="text-sm font-semibold">{{ $requirement->name }}</p>
                                    <p class="text-xs text-text-secondary">
                                        {{ $requirement->is_required ? 'Wajib' : 'Opsional' }}
                                        · {{ $requirement->allowed_mimes }}
                                    </p>
                                    @if ($doc)
                                        <p class="mt-1 text-xs">{{ $doc->original_name }}</p>
                                        @if ($doc->document_number)
                                            <p class="mt-1 text-xs text-text-secondary">No. dokumen: {{ $doc->document_number }}</p>
                                        @endif
                                    @endif
                                    @if ($doc?->verification_status)
                                        <p class="mt-1 text-xs text-text-secondary">
                                            Status berkas: {{ $doc->verification_status->label() }}
                                        </p>
                                    @endif
                                    @if ($needsRevision && $doc->verification_notes)
                                        <p class="mt-2 text-xs text-amber-800 dark:text-amber-200">
                                            Catatan revisi: {{ $doc->verification_notes }}
                                        </p>
                                    @endif
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    @if ($doc)
                                        <x-ui.badge :variant="$needsRevision ? 'warning' : 'success'">
                                            {{ $needsRevision ? 'Perlu Revisi' : 'Terunggah' }}
                                        </x-ui.badge>
                                        <x-ui.button size="sm" variant="outline" :href="$doc->url()" target="_blank">Preview</x-ui.button>
                                        @if ($needsRevision)
                                            <x-ui.button size="sm" variant="secondary" wire:click="openReplace('{{ $doc->id }}')">
                                                Unggah Ulang
                                            </x-ui.button>
                                        @endif
                                    @else
                                        <x-ui.badge variant="gray">Belum diunggah</x-ui.badge>
                                    @endif
                                </div>
                            </div>

                            @if ($needsRevision && $replacingDocumentId === $doc->id)
                                <div class="mt-4 space-y-3 rounded-[var(--radius-md)] border border-dashed border-amber-300 bg-white p-4 dark:border-amber-700 dark:bg-slate-950">
                                    <x-ui.input
                                        label="Nomor Surat / Nomor Dokumen"
                                        wire:model="replacementDocumentNumber"
                                        placeholder="Contoh: 123/UN/2026"
                                        required
                                        :error="$errors->first('replacementDocumentNumber')"
                                    />
                                    <x-ui.file-upload
                                        label="Unggah file pengganti"
                                        wire:model="replacementFile"
                                        :accept="$accept"
                                        :max-size-mb="max(1, (int) ceil($requirement->max_size_kb / 1024))"
                                        required
                                        :error="$errors->first('replacementFile')"
                                    />
                                    <div class="flex gap-2">
                                        <x-ui.button size="sm" wire:click="replaceDocument" wire:loading.attr="disabled">Simpan Pengganti</x-ui.button>
                                        <x-ui.button size="sm" variant="ghost" wire:click="cancelReplace">Batal</x-ui.button>
                                    </div>
                                </div>
                            @endif
                        </div>
                    @empty
                        <x-ui.empty-state title="Tidak ada persyaratan" description="Master persyaratan belum dikonfigurasi untuk layanan ini." />
                    @endforelse
                </div>
            </x-ui.card>
        </div>

        <div class="space-y-6">
            <x-ui.card title="Status Saat Ini">
                <div class="space-y-3 text-sm">
                    <div class="flex justify-between gap-3">
                        <span class="text-text-secondary">Status</span>
                        <x-ui.badge :variant="$application->status?->color() ?? 'gray'">{{ $application->status?->label() }}</x-ui.badge>
                    </div>
                    <div class="flex justify-between gap-3">
                        <span class="text-text-secondary">Dikirim</span>
                        <span>{{ $application->submitted_at?->format('d/m/Y H:i') ?? 'Belum' }}</span>
                    </div>
                    <div class="flex justify-between gap-3">
                        <span class="text-text-secondary">Batas SLA</span>
                        <span>{{ $application->sla_due_at?->format('d/m/Y H:i') ?? '—' }}</span>
                    </div>
                </div>
            </x-ui.card>

            @if ($letter)
                <x-ui.card title="Surat Izin" subtitle="Surat telah diterbitkan">
                    <div class="space-y-3 text-sm">
                        <div class="flex justify-between gap-3">
                            <span class="text-text-secondary">Nomor Surat</span>
                            <span class="font-semibold">{{ $letter->letter_number }}</span>
                        </div>
                        <div class="flex justify-between gap-3">
                            <span class="text-text-secondary">Tanggal Terbit</span>
                            <span>{{ $letter->issued_at?->format('d/m/Y H:i') }}</span>
                        </div>
                        <div class="flex justify-between gap-3">
                            <span class="text-text-secondary">Penandatangan</span>
                            <span>{{ $letter->signatory?->name ?? '—' }}</span>
                        </div>
                        <div class="flex justify-between gap-3">
                            <span class="text-text-secondary">Status Surat</span>
                            <x-ui.badge :variant="$letter->status?->color() ?? 'gray'">{{ $letter->status?->label() }}</x-ui.badge>
                        </div>
                    </div>
                    <div class="mt-4 flex flex-wrap gap-2">
                        <x-ui.button size="sm" variant="outline" :href="route('letters.show', $letter)" wire:navigate>Lihat Surat Izin</x-ui.button>
                        @if (auth()->user()?->hasEffectivePermission('letters.download'))
                            <x-ui.button size="sm" icon="heroicon-o-arrow-down-tray" :href="$letter->downloadUrl()">Unduh PDF</x-ui.button>
                        @endif
                        <x-ui.button size="sm" variant="ghost" :href="$letter->verificationUrl()" target="_blank">Verifikasi QR</x-ui.button>
                    </div>
                </x-ui.card>

                <x-ui.card title="Penyelesaian Kegiatan" subtitle="Konfirmasi selesai {{ strtolower($application->activityTypeLabel()) }}">
                    <div class="space-y-3 text-sm">
                        <div class="flex justify-between gap-3">
                            <span class="text-text-secondary">Status</span>
                            @if ($completion)
                                <x-ui.badge :variant="$completion->status?->color() ?? 'gray'">{{ $completion->status?->label() }}</x-ui.badge>
                            @else
                                <x-ui.badge variant="info">Belum dikonfirmasi</x-ui.badge>
                            @endif
                        </div>
                        @if ($completion?->submitted_at)
                            <div class="flex justify-between gap-3">
                                <span class="text-text-secondary">Dikirim</span>
                                <span>{{ $completion->submitted_at->format('d/m/Y H:i') }}</span>
                            </div>
                        @endif
                        @if ($completionLetter)
                            <div class="flex justify-between gap-3">
                                <span class="text-text-secondary">Surat Keterangan</span>
                                <span class="text-right font-semibold">{{ $completionLetter->letter_number }}</span>
                            </div>
                            <div class="flex justify-between gap-3">
                                <span class="text-text-secondary">Tanggal Terbit</span>
                                <span>{{ $completionLetter->issued_at?->format('d/m/Y H:i') }}</span>
                            </div>
                        @endif
                    </div>
                    <div class="mt-4 flex flex-wrap gap-2">
                        @if ($canConfirmCompletion)
                            <x-ui.button size="sm" icon="heroicon-o-flag" :href="route('completion.confirm', $application)" wire:navigate>
                                {{ $completion?->isRevision() ? 'Perbaiki Konfirmasi' : 'Konfirmasi Selesai Kegiatan' }}
                            </x-ui.button>
                        @endif
                        @if ($completionLetter)
                            <x-ui.button size="sm" variant="outline" :href="route('letters.show', $completionLetter)" wire:navigate>Lihat Surat Keterangan</x-ui.button>
                            @if (auth()->user()?->hasEffectivePermission('letters.download'))
                                <x-ui.button size="sm" icon="heroicon-o-arrow-down-tray" :href="$completionLetter->downloadUrl()">Unduh PDF</x-ui.button>
                            @endif
                        @endif
                    </div>
                </x-ui.card>
            @endif

            <x-ui.card title="Timeline Aktivitas">
                @php
                    $timeline = $application->activities->map(fn ($activity) => [
                        'title' => $activity->title,
                        'description' => $activity->description,
                        'time' => $activity->occurred_at?->format('d/m/Y H:i'),
                        'status' => $activity->type?->value === 'submitted' ? 'current' : 'completed',
                    ])->all();
                @endphp
                @if (count($timeline))
                    <x-ui.timeline :items="$timeline" />
                @else
                    <x-ui.empty-state title="Belum ada aktivitas" description="Riwayat akan muncul setelah ada perubahan data." icon="heroicon-o-clock" />
                @endif
            </x-ui.card>

            <x-ui.card title="Riwayat Aktivitas">
                <ul class="space-y-3">
                    @forelse ($application->activities as $activity)
                        <li class="border-b border-border pb-3 last:border-0 last:pb-0">
                            <p class="text-sm font-medium">{{ $activity->title }}</p>
                            <p class="text-xs text-text-secondary">{{ $activity->description }}</p>
                            <p class="mt-1 text-xs text-text-secondary">
                                {{ $activity->occurred_at?->format('d/m/Y H:i') }}
                                @if ($activity->performer)
                                    · {{ $activity->performer->name }}
                                @endif
                            </p>
                        </li>
                    @empty
                        <li class="text-sm text-text-secondary">Belum ada riwayat.</li>
                    @endforelse
                </ul>
            </x-ui.card>
        </div>
    </div>
</div>
