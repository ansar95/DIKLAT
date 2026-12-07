<div>
    <x-layout.page-header
        :title="$title"
        :description="$description"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Penyelesaian Kegiatan', 'url' => route('completion.index')],
            ['label' => $application->displayNumber()],
        ]"
    >
        <x-slot:actions>
            <x-ui.button variant="outline" :href="route('completion.index')" wire:navigate>Kembali</x-ui.button>
            <x-ui.button variant="ghost" :href="route('applications.show', $application)" wire:navigate>Detail Pengajuan</x-ui.button>
            @if ($application->completionLetter)
                <x-ui.button icon="heroicon-o-document-check" :href="$application->completionLetter->pdfUrl()" target="_blank">Surat Keterangan Selesai</x-ui.button>
            @endif
        </x-slot:actions>
    </x-layout.page-header>

    <div class="mb-6 flex flex-wrap items-center gap-3">
        <x-ui.badge :variant="$application->status?->color() ?? 'gray'" size="lg">{{ $application->status?->label() }}</x-ui.badge>
        <x-ui.badge variant="secondary">{{ $application->activityTypeLabel() }}</x-ui.badge>
        @if ($completion && $completion->version > 0)
            <span class="text-sm text-text-secondary">Versi konfirmasi ke-{{ $completion->version }}</span>
        @endif
    </div>

    <div class="grid gap-6 xl:grid-cols-12">
        {{-- Kolom kiri: data pemohon & pengajuan --}}
        <div class="space-y-6 xl:col-span-4">
            <x-ui.card title="Data Pemohon">
                <dl class="space-y-3 text-sm">
                    <div><dt class="text-xs text-text-secondary">Nama</dt><dd class="font-medium">{{ $application->applicant?->full_name }}</dd></div>
                    <div><dt class="text-xs text-text-secondary">NIM</dt><dd class="font-medium">{{ $application->applicant?->nim ?: '—' }}</dd></div>
                    <div><dt class="text-xs text-text-secondary">Institusi</dt><dd class="font-medium">{{ $application->applicant?->campus?->name ?: '—' }}</dd></div>
                    <div><dt class="text-xs text-text-secondary">Program Studi / Jurusan</dt><dd class="font-medium">{{ $application->applicant?->studyProgram?->name ?: '—' }} / {{ $application->applicant?->major?->name ?: '—' }}</dd></div>
                    <div><dt class="text-xs text-text-secondary">Email / HP</dt><dd class="font-medium">{{ $application->applicant?->email }} · {{ $application->applicant?->phone }}</dd></div>
                </dl>
            </x-ui.card>

            <x-ui.card title="Data Pengajuan">
                <dl class="space-y-3 text-sm">
                    <div><dt class="text-xs text-text-secondary">Nomor Registrasi</dt><dd class="font-medium">{{ $application->displayNumber() }}</dd></div>
                    <div><dt class="text-xs text-text-secondary">Layanan</dt><dd class="font-medium">{{ $application->service?->name }}</dd></div>
                    <div><dt class="text-xs text-text-secondary">Judul / Tujuan</dt><dd class="font-medium">{{ $application->title }}</dd></div>
                    <div><dt class="text-xs text-text-secondary">Periode Izin</dt><dd class="font-medium">{{ $application->start_date?->format('d/m/Y') ?? '—' }} — {{ $application->end_date?->format('d/m/Y') ?? '—' }}</dd></div>
                    <div><dt class="text-xs text-text-secondary">Unit Tujuan</dt><dd class="font-medium">{{ $application->hospitalUnits->pluck('name')->implode(', ') ?: '—' }}</dd></div>
                </dl>
            </x-ui.card>

            <x-ui.card title="Surat Izin">
                @if ($application->issuedLetter)
                    <dl class="space-y-3 text-sm">
                        <div><dt class="text-xs text-text-secondary">Nomor Surat</dt><dd class="font-semibold">{{ $application->issuedLetter->letter_number }}</dd></div>
                        <div><dt class="text-xs text-text-secondary">Tanggal Terbit</dt><dd>{{ $application->issuedLetter->issued_at?->format('d/m/Y H:i') }}</dd></div>
                        <div><dt class="text-xs text-text-secondary">Penandatangan</dt><dd>{{ $application->issuedLetter->signatory?->name ?? '—' }}</dd></div>
                    </dl>
                    <div class="mt-4">
                        <x-ui.button size="sm" variant="outline" :href="$application->issuedLetter->pdfUrl()" target="_blank">Lihat Surat Izin</x-ui.button>
                    </div>
                @else
                    <x-ui.empty-state title="Surat izin tidak ditemukan" icon="heroicon-o-document" />
                @endif
            </x-ui.card>

            <x-ui.card title="Timeline Penyelesaian">
                @php
                    $timeline = $activities->take(10)->map(fn ($activity) => [
                        'title' => $activity->title,
                        'description' => $activity->description,
                        'time' => $activity->occurred_at?->format('d/m/Y H:i'),
                        'status' => 'completed',
                    ])->values()->all();
                    if (count($timeline)) {
                        $timeline[0]['status'] = 'current';
                    }
                @endphp
                @if (count($timeline))
                    <x-ui.timeline :items="$timeline" />
                @else
                    <x-ui.empty-state title="Belum ada aktivitas" description="Aktivitas penyelesaian akan muncul di sini." icon="heroicon-o-clock" />
                @endif
            </x-ui.card>

            <x-ui.card title="Audit Trail">
                <ul class="max-h-80 space-y-3 overflow-y-auto">
                    @forelse ($activities as $activity)
                        <li class="border-b border-border pb-3 last:border-0 last:pb-0 dark:border-slate-800">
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

        {{-- Kolom kanan: status, data pelaksanaan, dokumen --}}
        <div class="space-y-6 xl:col-span-8">
            <x-ui.card title="Status Verifikasi Penyelesaian">
                @if (! $completion || $completion->status?->value === 'draft')
                    <x-ui.alert type="info" title="Menunggu konfirmasi pemohon">
                        Pemohon belum mengirim konfirmasi selesai kegiatan. Data akan tampil setelah konfirmasi dikirim.
                    </x-ui.alert>
                @else
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <x-ui.badge :variant="$completion->status?->color() ?? 'gray'" size="lg">{{ $completion->status?->label() }}</x-ui.badge>
                            <p class="mt-2 text-xs text-text-secondary">
                                Dikirim {{ $completion->submitted_at?->format('d/m/Y H:i') ?? '—' }}
                                @if ($completion->submitter) oleh {{ $completion->submitter->name }} @endif
                            </p>
                            @if ($completion->verified_at)
                                <p class="text-xs text-text-secondary">
                                    Diverifikasi {{ $completion->verified_at->format('d/m/Y H:i') }}
                                    @if ($completion->verifier) oleh {{ $completion->verifier->name }} @endif
                                </p>
                            @endif
                        </div>
                        <div class="w-full sm:w-64">
                            <x-ui.progress-bar
                                :value="$progress"
                                :tone="$readiness['ready'] ? 'success' : 'primary'"
                                label="Dokumen wajib disetujui ({{ $requiredApproved }}/{{ $requiredTotal }})"
                                show-value
                            />
                        </div>
                    </div>

                    @if ($completion->isRevision() && $completion->revision_notes)
                        <x-ui.alert type="warning" title="Catatan revisi" class="mt-4">{{ $completion->revision_notes }}</x-ui.alert>
                    @endif

                    @if ($completion->decision_notes && in_array($completion->status?->value, ['approved', 'rejected'], true))
                        <x-ui.alert :type="$completion->status?->value === 'approved' ? 'success' : 'danger'" title="Catatan keputusan" class="mt-4">{{ $completion->decision_notes }}</x-ui.alert>
                    @endif

                    @if ($completion->isAwaitingVerification())
                        @if (! $readiness['ready'])
                            <div class="mt-4 rounded-[var(--radius-lg)] border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-200">
                                <p class="font-semibold">Belum dapat disetujui:</p>
                                <ul class="mt-2 list-disc space-y-1 pl-5">
                                    @foreach ($readiness['issues'] as $issue)
                                        <li>{{ $issue }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <div class="mt-4 flex flex-wrap gap-2">
                            @if ($canApprove)
                                <x-ui.button variant="success" icon="heroicon-o-check-badge" wire:click="openDecision('approve')" :disabled="! $readiness['ready']">
                                    Setujui Penyelesaian
                                </x-ui.button>
                            @endif
                            @if ($canReject)
                                <x-ui.button variant="outline" icon="heroicon-o-arrow-uturn-left" wire:click="openDecision('revision')">Minta Revisi</x-ui.button>
                                <x-ui.button variant="danger" icon="heroicon-o-x-circle" wire:click="openDecision('reject')">Tolak</x-ui.button>
                            @endif
                        </div>
                    @endif
                @endif
            </x-ui.card>

            @if ($completion && $completion->status?->value !== 'draft')
                <x-ui.card title="Data Pelaksanaan Kegiatan" :subtitle="$completion->data_revision_required ? 'Ditandai perlu revisi' : null">
                    <dl class="grid gap-4 text-sm md:grid-cols-2">
                        <div>
                            <dt class="text-xs text-text-secondary">Tanggal Mulai {{ $application->isDataCollection() ? 'Pengambilan Data' : 'Pelaksanaan' }}</dt>
                            <dd class="font-medium">{{ $completion->start_date ? \App\Support\IndonesianDate::long($completion->start_date) : '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-text-secondary">Tanggal Selesai {{ $application->isDataCollection() ? 'Pengambilan Data' : 'Pelaksanaan' }}</dt>
                            <dd class="font-medium">{{ $completion->end_date ? \App\Support\IndonesianDate::long($completion->end_date) : '—' }}</dd>
                        </div>
                        @if ($application->isResearch())
                            <div class="md:col-span-2">
                                <dt class="text-xs text-text-secondary">Judul Penelitian</dt>
                                <dd class="font-medium">{{ $completion->title ?: '—' }}</dd>
                            </div>
                        @else
                            <div class="md:col-span-2">
                                <dt class="text-xs text-text-secondary">Jenis Data yang Diambil</dt>
                                <dd class="whitespace-pre-line font-medium">{{ $completion->data_types ?: '—' }}</dd>
                            </div>
                        @endif
                        <div class="md:col-span-2">
                            <dt class="text-xs text-text-secondary">Unit/Instalasi</dt>
                            <dd class="font-medium">{{ $completion->hospitalUnits->pluck('name')->implode(', ') ?: '—' }}</dd>
                        </div>
                        <div class="md:col-span-2">
                            <dt class="text-xs text-text-secondary">Keterangan Pelaksanaan</dt>
                            <dd class="whitespace-pre-line">{{ $completion->implementation_notes ?: '—' }}</dd>
                        </div>
                        <div class="md:col-span-2">
                            <dt class="text-xs text-text-secondary">Pernyataan Penyelesaian</dt>
                            <dd class="flex items-center gap-2">
                                @if ($completion->statement_agreed)
                                    <x-heroicon-o-check-circle class="h-5 w-5 text-success" />
                                    <span>Disetujui pemohon {{ $completion->statement_agreed_at?->format('d/m/Y H:i') }}</span>
                                @else
                                    <x-heroicon-o-x-circle class="h-5 w-5 text-danger" />
                                    <span>Belum disetujui</span>
                                @endif
                            </dd>
                        </div>
                    </dl>
                </x-ui.card>

                <x-ui.card title="Dokumen Pasca Kegiatan" subtitle="Persyaratan diambil dari Master Persyaratan (kategori Pasca Kegiatan)">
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
                                    'border-border dark:border-slate-800' => ! $isActive,
                                ])
                                wire:key="completion-doc-{{ $requirement->id }}"
                            >
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <p class="text-sm font-semibold">{{ $requirement->name }}</p>
                                            <x-ui.badge :variant="$requirement->is_required ? 'danger' : 'gray'">{{ $requirement->is_required ? 'Wajib' : 'Opsional' }}</x-ui.badge>
                                            @if ($docStatus)
                                                <x-ui.badge :variant="$docStatus->color()">{{ $docStatus->label() }}</x-ui.badge>
                                            @elseif (! $document)
                                                <x-ui.badge variant="warning">Belum diunggah</x-ui.badge>
                                            @endif
                                            @if ($document && $document->version > 1)
                                                <x-ui.badge variant="info">v{{ $document->version }}</x-ui.badge>
                                            @endif
                                        </div>
                                        @if ($document)
                                            <p class="mt-1 text-xs text-text-secondary">
                                                {{ $document->original_name }} · {{ $document->formattedSize() }} · {{ $document->created_at?->format('d/m/Y H:i') }}
                                            </p>
                                            @if ($document->verification_notes)
                                                <p class="mt-2 text-xs text-warning">Catatan: {{ $document->verification_notes }}</p>
                                            @endif
                                        @else
                                            <p class="mt-1 text-xs text-text-secondary">Dokumen tidak diunggah oleh pemohon.</p>
                                        @endif
                                    </div>

                                    @if ($document)
                                        <div class="flex flex-wrap gap-2">
                                            <x-ui.button size="sm" variant="outline" wire:click="selectDocument('{{ $document->id }}')">Preview</x-ui.button>
                                            <x-ui.button size="sm" variant="ghost" wire:click="download('{{ $document->id }}')">Download</x-ui.button>
                                            @if ($canVerify)
                                                <x-ui.button size="sm" variant="success" wire:click="openNoteDrawer('{{ $document->id }}', 'approved')">Setujui</x-ui.button>
                                                <x-ui.button size="sm" variant="outline" wire:click="openNoteDrawer('{{ $document->id }}', 'revision_required')">Perlu Revisi</x-ui.button>
                                                <x-ui.button size="sm" variant="danger" wire:click="openNoteDrawer('{{ $document->id }}', 'rejected')">Tolak</x-ui.button>
                                            @endif
                                        </div>
                                    @endif
                                </div>

                                @if ($item['history']->isNotEmpty())
                                    <details class="mt-3 text-xs">
                                        <summary class="cursor-pointer text-text-secondary">Versi sebelumnya ({{ $item['history']->count() }})</summary>
                                        <ul class="mt-2 space-y-1">
                                            @foreach ($item['history'] as $old)
                                                <li class="flex flex-wrap items-center gap-2">
                                                    <span class="font-medium">v{{ $old->version }}</span>
                                                    <span class="text-text-secondary">{{ $old->original_name }} · {{ $old->created_at?->format('d/m/Y H:i') }}</span>
                                                    @if ($old->verification_status)
                                                        <x-ui.badge size="sm" :variant="$old->verification_status->color()">{{ $old->verification_status->label() }}</x-ui.badge>
                                                    @endif
                                                    <button type="button" class="text-primary hover:underline" wire:click="selectDocument('{{ $old->id }}')">Lihat</button>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </details>
                                @endif
                            </div>
                        @empty
                            <x-ui.empty-state title="Tidak ada persyaratan pasca kegiatan" description="Konfigurasi Master Persyaratan kategori Pasca Kegiatan untuk layanan ini." icon="heroicon-o-document-check" />
                        @endforelse
                    </div>
                </x-ui.card>

                <x-ui.card title="Preview Dokumen">
                    @if ($activeDocument)
                        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <p class="text-sm font-semibold">{{ $activeDocument->requirement?->name }} (v{{ $activeDocument->version }})</p>
                                <p class="text-xs text-text-secondary">{{ $activeDocument->original_name }}</p>
                            </div>
                            <x-ui.button size="sm" variant="outline" wire:click="download('{{ $activeDocument->id }}')">Download</x-ui.button>
                        </div>
                        @if ($activeDocument->isPdf())
                            <iframe src="{{ $activeDocument->url() }}" class="h-[36rem] w-full rounded-[var(--radius-lg)] border border-border bg-white" title="Preview PDF"></iframe>
                        @elseif ($activeDocument->isImage())
                            <img src="{{ $activeDocument->url() }}" alt="{{ $activeDocument->original_name }}" class="max-h-[36rem] w-full rounded-[var(--radius-lg)] border border-border bg-slate-50 object-contain">
                        @else
                            <x-ui.empty-state title="Preview tidak tersedia" description="Format file ini tidak dapat ditampilkan. Silakan unduh dokumen." icon="heroicon-o-document" />
                        @endif
                    @else
                        <x-ui.empty-state title="Belum ada dokumen" description="Pilih dokumen untuk melihat preview." icon="heroicon-o-eye" />
                    @endif
                </x-ui.card>

                @if ($completion->versions->isNotEmpty())
                    <x-ui.card title="Riwayat Pengiriman Konfirmasi">
                        <ul class="space-y-3 text-sm">
                            @foreach ($completion->versions as $version)
                                <li class="flex flex-wrap items-center justify-between gap-2 border-b border-border pb-2 last:border-0 dark:border-slate-800">
                                    <span class="font-medium">Versi {{ $version->version }}</span>
                                    <span class="text-text-secondary">
                                        {{ $version->submitted_at?->format('d/m/Y H:i') }}
                                        @if ($version->submitter) · {{ $version->submitter->name }} @endif
                                        · {{ count($version->snapshot['documents'] ?? []) }} dokumen
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    </x-ui.card>
                @endif
            @endif
        </div>
    </div>

    {{-- Drawer verifikasi dokumen --}}
    <div x-data="{ open: @entangle('showNoteDrawer') }" x-cloak>
        <template x-teleport="body">
            <div x-show="open" class="fixed inset-0 z-[var(--ds-z-modal)] flex justify-end" role="dialog" aria-modal="true">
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
                            @switch($pendingStatus)
                                @case('approved') Setujui Dokumen @break
                                @case('revision_required') Dokumen Perlu Revisi @break
                                @case('rejected') Tolak Dokumen @break
                                @default Verifikasi Dokumen
                            @endswitch
                        </h2>
                    </div>
                    <div class="flex-1 space-y-4 overflow-y-auto px-5 py-4">
                        @if ($pendingStatus === 'approved')
                            <x-ui.alert type="info" title="Setujui dokumen ini?">Pastikan isi dokumen sudah diperiksa dan sesuai.</x-ui.alert>
                            <x-ui.textarea label="Catatan (opsional)" wire:model="noteText" :rows="4" :error="$errors->first('notes')" />
                        @else
                            <x-ui.alert type="warning" title="Catatan wajib diisi">Catatan akan dikirim ke pemohon sebagai panduan perbaikan.</x-ui.alert>
                            <x-ui.textarea label="Catatan Verifikasi" wire:model="noteText" required :rows="6" :error="$errors->first('notes')" hint="Contoh: Laporan belum memuat lembar pengesahan pembimbing." />
                        @endif
                    </div>
                    <div class="flex justify-end gap-2 border-t border-border px-5 py-4 dark:border-slate-800">
                        <x-ui.button variant="ghost" wire:click="closeNoteDrawer">Batal</x-ui.button>
                        <x-ui.button :variant="$pendingStatus === 'rejected' ? 'danger' : ($pendingStatus === 'approved' ? 'success' : 'primary')" wire:click="submitVerification" wire:loading.attr="disabled">
                            Simpan
                        </x-ui.button>
                    </div>
                </div>
            </div>
        </template>
    </div>

    {{-- Drawer keputusan --}}
    <div x-data="{ open: @entangle('showDecisionDrawer') }" x-cloak>
        <template x-teleport="body">
            <div x-show="open" class="fixed inset-0 z-[var(--ds-z-modal)] flex justify-end" role="dialog" aria-modal="true">
                <div class="ds-overlay" @click="$wire.closeDecision()"></div>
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
                            @switch($decision)
                                @case('approve') Setujui Penyelesaian @break
                                @case('revision') Minta Revisi Penyelesaian @break
                                @case('reject') Tolak Penyelesaian @break
                                @default Keputusan
                            @endswitch
                        </h2>
                    </div>
                    <div class="flex-1 space-y-4 overflow-y-auto px-5 py-4">
                        @if ($decision === 'approve')
                            <x-ui.alert type="success" title="Terbitkan Surat Keterangan Selesai">
                                Sistem akan menerbitkan Surat Keterangan Telah Selesai Melaksanakan {{ $application->activityTypeLabel() }} dan mengirimkannya ke email pemohon.
                            </x-ui.alert>
                            <x-ui.textarea label="Catatan (opsional)" wire:model="decisionNotes" :rows="4" :error="$errors->first('notes')" />
                        @elseif ($decision === 'revision')
                            <x-ui.alert type="warning" title="Pemohon hanya dapat memperbaiki bagian yang diminta">
                                Dokumen bertanda "Perlu Revisi" atau "Ditolak" dapat diunggah ulang. Centang opsi di bawah bila data pelaksanaan juga perlu diperbaiki.
                            </x-ui.alert>
                            <x-ui.checkbox label="Data pelaksanaan perlu diperbaiki" hint="Tanggal, unit, judul/jenis data, atau keterangan pelaksanaan." wire:model="dataRevisionRequired" />
                            <x-ui.textarea label="Catatan Revisi" wire:model="decisionNotes" required :rows="6" :error="$errors->first('notes')" />
                        @else
                            <x-ui.alert type="danger" title="Penolakan bersifat final">
                                Pemohon tidak dapat mengirim ulang konfirmasi setelah ditolak.
                            </x-ui.alert>
                            <x-ui.textarea label="Alasan Penolakan" wire:model="decisionNotes" required :rows="6" :error="$errors->first('notes')" />
                        @endif
                    </div>
                    <div class="flex justify-end gap-2 border-t border-border px-5 py-4 dark:border-slate-800">
                        <x-ui.button variant="ghost" wire:click="closeDecision">Batal</x-ui.button>
                        <x-ui.button :variant="$decision === 'reject' ? 'danger' : ($decision === 'approve' ? 'success' : 'primary')" wire:click="submitDecision" wire:loading.attr="disabled">
                            <span wire:loading.remove wire:target="submitDecision">Simpan Keputusan</span>
                            <span wire:loading wire:target="submitDecision">Memproses...</span>
                        </x-ui.button>
                    </div>
                </div>
            </div>
        </template>
    </div>
</div>
