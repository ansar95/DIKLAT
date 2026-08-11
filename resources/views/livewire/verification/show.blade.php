<div>
    <x-layout.page-header
        :title="$title"
        :description="$description"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Verifikasi Berkas', 'url' => route('verification.index')],
            ['label' => $application->displayNumber()],
        ]"
    >
        <x-slot:actions>
            <x-ui.button variant="outline" :href="route('verification.index')">Kembali</x-ui.button>
            <x-ui.button variant="ghost" :href="route('applications.show', $application)" wire:navigate>Detail Pengajuan</x-ui.button>
        </x-slot:actions>
    </x-layout.page-header>

    <div class="mb-6 flex flex-wrap items-center gap-3">
        <x-ui.badge :variant="$application->status?->color() ?? 'gray'" size="lg">{{ $application->status?->label() }}</x-ui.badge>
        <x-ui.badge :variant="$application->slaTone()">SLA: {{ $application->slaLabel() }}</x-ui.badge>
        <span class="text-sm text-text-secondary">Menunggu {{ $application->waitingDurationLabel() }}</span>
    </div>

    <div class="grid gap-6 xl:grid-cols-12">
        {{-- Left: info --}}
        <div class="space-y-6 xl:col-span-4">
            <x-ui.card title="Informasi Pemohon">
                <div class="space-y-3 text-sm">
                    <div>
                        <p class="text-xs text-text-secondary">Nama</p>
                        <p class="font-medium">{{ $application->applicant?->full_name }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-text-secondary">Kampus</p>
                        <p class="font-medium">{{ $application->applicant?->campus?->name ?: '—' }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-text-secondary">Program Studi</p>
                        <p class="font-medium">{{ $application->applicant?->studyProgram?->name ?: '—' }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-text-secondary">Jurusan</p>
                        <p class="font-medium">{{ $application->applicant?->major?->name ?: '—' }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-text-secondary">Nomor HP</p>
                        <p class="font-medium">{{ $application->applicant?->phone }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-text-secondary">Email</p>
                        <p class="font-medium">{{ $application->applicant?->email }}</p>
                    </div>
                </div>
            </x-ui.card>

            <x-ui.card title="Informasi Permohonan">
                <div class="space-y-3 text-sm">
                    <div>
                        <p class="text-xs text-text-secondary">Nomor Registrasi</p>
                        <p class="font-medium">{{ $application->displayNumber() }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-text-secondary">Jenis Layanan</p>
                        <p class="font-medium">{{ $application->service?->name }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-text-secondary">Judul / Tujuan</p>
                        <p class="font-medium">{{ $application->title }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-text-secondary">Periode</p>
                        <p class="font-medium">
                            {{ $application->start_date?->format('d/m/Y') ?? '—' }}
                            —
                            {{ $application->end_date?->format('d/m/Y') ?? '—' }}
                        </p>
                    </div>
                    <div>
                        <p class="text-xs text-text-secondary">Unit Tujuan</p>
                        <p class="font-medium">{{ $application->hospitalUnits->pluck('name')->implode(', ') ?: '—' }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-text-secondary">Tanggal Pengajuan</p>
                        <p class="font-medium">{{ $application->submitted_at?->format('d/m/Y H:i') }}</p>
                    </div>
                </div>
            </x-ui.card>

            <x-ui.card title="Timeline">
                @php
                    $timeline = $application->activities->take(8)->map(fn ($activity) => [
                        'title' => $activity->title,
                        'description' => $activity->description,
                        'time' => $activity->occurred_at?->format('d/m/Y H:i'),
                        'status' => in_array($activity->type?->value, ['verification_approved', 'submitted', 'verification_started'], true)
                            ? 'current'
                            : 'completed',
                    ])->all();
                @endphp
                @if (count($timeline))
                    <x-ui.timeline :items="$timeline" />
                @else
                    <x-ui.empty-state title="Belum ada timeline" description="Aktivitas verifikasi akan muncul di sini." icon="heroicon-o-clock" />
                @endif
            </x-ui.card>

            <x-ui.card title="Riwayat Aktivitas">
                <ul class="max-h-80 space-y-3 overflow-y-auto">
                    @forelse ($application->activities as $activity)
                        <li class="border-b border-border pb-3 last:border-0 last:pb-0">
                            <p class="text-sm font-medium">{{ $activity->title }}</p>
                            <p class="text-xs text-text-secondary">{{ $activity->description }}</p>
                            <p class="mt-1 text-xs text-text-secondary">
                                {{ $activity->occurred_at?->format('d/m/Y H:i') }}
                                @if ($activity->performer) · {{ $activity->performer->name }} @endif
                            </p>
                        </li>
                    @empty
                        <li class="text-sm text-text-secondary">Belum ada riwayat.</li>
                    @endforelse
                </ul>
            </x-ui.card>
        </div>

        {{-- Right: documents --}}
        <div class="space-y-6 xl:col-span-8">
            <x-ui.card title="Daftar Persyaratan & Verifikasi" subtitle="Persyaratan diambil dari master layanan">
                <div class="space-y-4">
                    @forelse ($checklist as $item)
                        @php
                            $requirement = $item['requirement'];
                            $document = $item['document'];
                            $docStatus = $document?->verification_status;
                            $isActive = $document && $activeDocument?->id === $document->id;
                        @endphp
                        <div
                            @class([
                                'rounded-[var(--radius-lg)] border p-4 transition',
                                'border-primary bg-primary/5' => $isActive,
                                'border-border' => ! $isActive,
                            ])
                            wire:key="check-{{ $requirement->id }}"
                        >
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p class="text-sm font-semibold">{{ $requirement->name }}</p>
                                        <x-ui.badge :variant="$requirement->is_required ? 'danger' : 'gray'">
                                            {{ $requirement->is_required ? 'Wajib' : 'Opsional' }}
                                        </x-ui.badge>
                                        @if ($docStatus)
                                            <x-ui.badge :variant="$docStatus->color()">{{ $docStatus->label() }}</x-ui.badge>
                                        @elseif (! $document)
                                            <x-ui.badge variant="warning">Belum diunggah</x-ui.badge>
                                        @endif
                                    </div>
                                    @if ($document)
                                        <p class="mt-1 text-xs text-text-secondary">
                                            {{ $document->original_name }}
                                            · {{ $document->formattedSize() }}
                                            · {{ $document->created_at?->format('d/m/Y H:i') }}
                                        </p>
                                        @if ($document->document_number)
                                            <p class="mt-1 text-xs text-text-secondary">No. dokumen: {{ $document->document_number }}</p>
                                        @endif
                                        @if ($document->verification_notes)
                                            <p class="mt-2 text-xs text-warning">Catatan: {{ $document->verification_notes }}</p>
                                        @endif
                                    @else
                                        <p class="mt-1 text-xs text-danger">Dokumen belum diunggah oleh pemohon.</p>
                                    @endif
                                </div>

                                @if ($document)
                                    <div class="flex flex-wrap gap-2">
                                        <x-ui.button size="sm" variant="outline" wire:click="selectDocument('{{ $document->id }}')">Preview</x-ui.button>
                                        <x-ui.button size="sm" variant="ghost" wire:click="download('{{ $document->id }}')">Download</x-ui.button>
                                        @if ($canVerify)
                                            <x-ui.button size="sm" variant="success" wire:click="confirmApprove('{{ $document->id }}')">Setujui</x-ui.button>
                                            <x-ui.button size="sm" variant="outline" wire:click="openNoteDrawer('{{ $document->id }}', 'revision_required')">Minta Revisi</x-ui.button>
                                            <x-ui.button size="sm" variant="danger" wire:click="openNoteDrawer('{{ $document->id }}', 'rejected')">Tolak</x-ui.button>
                                        @endif
                                        @if ($application->status->value === 'revision_required' && $document->needsRevision())
                                            <x-ui.button size="sm" variant="secondary" wire:click="openReplace('{{ $document->id }}')">Ganti File</x-ui.button>
                                        @elseif ($document->isApproved())
                                            {{-- Super Admin can still replace --}}
                                            <x-ui.button size="sm" variant="ghost" wire:click="openReplace('{{ $document->id }}')">Ganti (Admin)</x-ui.button>
                                        @endif
                                    </div>
                                @endif
                            </div>

                            @if ($replacingDocumentId === ($document->id ?? null))
                                <div class="mt-4 space-y-3 rounded-[var(--radius-md)] border border-dashed border-border p-4">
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
                                        :accept="collect(explode(',', $requirement->allowed_mimes))->map(fn($m)=>'.'.trim($m))->implode(',')"
                                        :max-size-mb="max(1, (int) ceil($requirement->max_size_kb / 1024))"
                                        required
                                        :error="$errors->first('replacementFile')"
                                    />
                                    <div class="flex gap-2">
                                        <x-ui.button size="sm" wire:click="replaceDocument">Simpan Pengganti</x-ui.button>
                                        <x-ui.button size="sm" variant="ghost" wire:click="cancelReplace">Batal</x-ui.button>
                                    </div>
                                </div>
                            @endif
                        </div>
                    @empty
                        <x-ui.empty-state title="Tidak ada persyaratan" description="Konfigurasi master persyaratan terlebih dahulu." />
                    @endforelse
                </div>
            </x-ui.card>

            <x-ui.card title="Preview Dokumen">
                @if ($activeDocument)
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <p class="text-sm font-semibold">{{ $activeDocument->requirement?->name }}</p>
                            <p class="text-xs text-text-secondary">{{ $activeDocument->original_name }}</p>
                        </div>
                        <x-ui.button size="sm" variant="outline" wire:click="download('{{ $activeDocument->id }}')">Download</x-ui.button>
                    </div>

                    @if ($activeDocument->isPdf())
                        <iframe
                            src="{{ $activeDocument->url() }}"
                            class="h-[36rem] w-full rounded-[var(--radius-lg)] border border-border bg-white"
                            title="Preview PDF"
                        ></iframe>
                    @elseif ($activeDocument->isImage())
                        <img
                            src="{{ $activeDocument->url() }}"
                            alt="{{ $activeDocument->original_name }}"
                            class="max-h-[36rem] w-full rounded-[var(--radius-lg)] border border-border object-contain bg-slate-50"
                        >
                    @else
                        <x-ui.empty-state
                            title="Preview tidak tersedia"
                            description="Format file ini tidak dapat ditampilkan di browser. Silakan unduh untuk melihat isi dokumen."
                            icon="heroicon-o-document"
                        >
                            <x-slot:actions>
                                <x-ui.button size="sm" wire:click="download('{{ $activeDocument->id }}')">Download</x-ui.button>
                            </x-slot:actions>
                        </x-ui.empty-state>
                    @endif
                @else
                    <x-ui.empty-state title="Belum ada dokumen" description="Pilih dokumen yang sudah diunggah untuk melihat preview." icon="heroicon-o-eye" />
                @endif
            </x-ui.card>
        </div>
    </div>

    {{-- Note drawer / modal --}}
    <div
        x-data="{ open: @entangle('showNoteDrawer') }"
        x-cloak
    >
        <template x-teleport="body">
            <div
                x-show="open"
                class="fixed inset-0 z-[var(--ds-z-modal)] flex justify-end"
                role="dialog"
                aria-modal="true"
            >
                <div class="ds-overlay" @click="$wire.closeNoteDrawer()"></div>
                <div
                    x-show="open"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="translate-x-full"
                    x-transition:enter-end="translate-x-0"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="translate-x-0"
                    x-transition:leave-end="translate-x-full"
                    class="relative z-10 flex h-full w-full max-w-md flex-col bg-white shadow-elevated dark:bg-slate-900"
                    @click.stop
                >
                    <div class="border-b border-border px-5 py-4 dark:border-slate-800">
                        <h2 class="text-lg font-semibold">
                            @if ($pendingStatus === 'approved')
                                Konfirmasi Persetujuan Dokumen
                            @elseif ($pendingStatus === 'revision_required')
                                Minta Revisi Dokumen
                            @elseif ($pendingStatus === 'rejected')
                                Tolak Dokumen
                            @else
                                Catatan Verifikasi
                            @endif
                        </h2>
                    </div>
                    <div class="flex-1 space-y-4 overflow-y-auto px-5 py-4">
                        @if ($pendingStatus === 'approved')
                            <x-ui.alert type="info" title="Setujui dokumen ini?">
                                Dokumen akan ditandai sesuai. Pastikan isi file sudah diperiksa.
                            </x-ui.alert>
                            <x-ui.textarea label="Catatan (opsional)" wire:model="noteText" :rows="4" />
                        @else
                            <x-ui.alert type="warning" title="Catatan wajib diisi">
                                Jelaskan alasan revisi atau penolakan untuk dokumen ini.
                            </x-ui.alert>
                            <x-ui.textarea
                                label="Catatan Verifikasi"
                                wire:model="noteText"
                                required
                                :rows="6"
                                :error="$errors->first('notes')"
                                hint="Contoh: Halaman persetujuan dosen pembimbing belum ditandatangani."
                            />
                        @endif
                    </div>
                    <div class="flex justify-end gap-2 border-t border-border px-5 py-4 dark:border-slate-800">
                        <x-ui.button variant="ghost" wire:click="closeNoteDrawer">Batal</x-ui.button>
                        <x-ui.button
                            :variant="$pendingStatus === 'rejected' ? 'danger' : ($pendingStatus === 'approved' ? 'success' : 'primary')"
                            wire:click="submitVerification"
                            wire:loading.attr="disabled"
                        >
                            Simpan Keputusan
                        </x-ui.button>
                    </div>
                </div>
            </div>
        </template>
    </div>
</div>
