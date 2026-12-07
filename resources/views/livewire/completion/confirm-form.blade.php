<div>
    <x-layout.page-header
        :title="$title"
        :description="$description"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Kegiatan Saya', 'url' => route('completion.mine')],
            ['label' => 'Konfirmasi Selesai'],
        ]"
    >
        <x-slot:actions>
            <x-ui.button variant="outline" icon="heroicon-o-arrow-left" :href="route('completion.mine')" wire:navigate>Kembali</x-ui.button>
        </x-slot:actions>
    </x-layout.page-header>

    @php
        $dateLabel = $isData ? 'Pengambilan Data' : 'Pelaksanaan';
        $status = $completion?->status;
    @endphp

    <div class="mb-4 flex flex-wrap items-center gap-2">
        <x-ui.badge variant="secondary">{{ $application->activityTypeLabel() }}</x-ui.badge>
        <x-ui.badge :variant="$application->status?->color() ?? 'gray'">{{ $application->status?->label() }}</x-ui.badge>
        @if ($status)
            <x-ui.badge :variant="$status->color()" soft>Konfirmasi: {{ $status->label() }}</x-ui.badge>
        @endif
        @if (($completion?->version ?? 0) > 0)
            <x-ui.badge variant="gray" soft>Versi {{ $completion->version }}</x-ui.badge>
        @endif
    </div>

    @if (! $editable && $status === \App\Support\Enums\CompletionStatus::AwaitingVerification)
        <x-ui.alert type="info" title="Menunggu verifikasi" class="mb-4">
            Konfirmasi Anda dikirim pada {{ $completion->submitted_at?->format('d/m/Y H:i') }} dan sedang diverifikasi oleh petugas. Data tidak dapat diubah selama proses verifikasi.
        </x-ui.alert>
    @elseif ($status === \App\Support\Enums\CompletionStatus::Approved)
        <x-ui.alert type="success" title="Penyelesaian kegiatan disetujui" class="mb-4">
            Surat Keterangan Selesai telah diterbitkan.
            @if ($application->completionLetter?->downloadUrl())
                <a href="{{ $application->completionLetter->downloadUrl() }}" class="font-semibold underline">Unduh surat</a>.
            @endif
        </x-ui.alert>
    @elseif ($status === \App\Support\Enums\CompletionStatus::Rejected)
        <x-ui.alert type="danger" title="Konfirmasi ditolak" class="mb-4">
            {{ $completion->decision_notes }}
        </x-ui.alert>
    @elseif ($isRevision)
        <x-ui.alert type="warning" title="Perbaikan diperlukan" class="mb-4">
            <p class="whitespace-pre-line">{{ $completion->revision_notes }}</p>
            <p class="mt-2 text-xs">
                @if ($completion->data_revision_required)
                    Data pelaksanaan dan dokumen bertanda <strong>Perlu Revisi/Ditolak</strong> dapat diperbaiki.
                @else
                    Hanya dokumen bertanda <strong>Perlu Revisi/Ditolak</strong> yang perlu diunggah ulang. Data pelaksanaan tidak diubah.
                @endif
            </p>
        </x-ui.alert>
    @endif

    @error('general')
        <x-ui.alert type="danger" title="Konfirmasi belum lengkap" class="mb-4">
            <ul class="list-disc space-y-1 pl-5">
                @foreach ($errors->get('general') as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </x-ui.alert>
    @enderror

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            <x-ui.card title="Data {{ $dateLabel }}" subtitle="{{ $canEditData ? 'Tanggal terisi otomatis dari periode surat izin. Ubah jika pelaksanaan berbeda (tidak boleh melebihi hari ini).' : 'Data terkunci.' }}">
                <div class="grid gap-4 md:grid-cols-2">
                    <x-ui.input
                        type="date"
                        label="Tanggal Mulai {{ $dateLabel }}"
                        wire:model="start_date"
                        :max="now()->toDateString()"
                        :disabled="! $canEditData"
                        required
                        :error="$errors->first('start_date')"
                    />
                    <x-ui.input
                        type="date"
                        label="Tanggal Selesai {{ $dateLabel }}"
                        wire:model="end_date"
                        :max="now()->toDateString()"
                        :disabled="! $canEditData"
                        required
                        :error="$errors->first('end_date')"
                    />

                    @if ($isData)
                        <div class="md:col-span-2">
                            <x-ui.textarea
                                label="Jenis Data yang Diambil"
                                wire:model="data_types"
                                rows="3"
                                placeholder="Contoh: Rekam medis pasien rawat inap periode Januari–Maret 2026"
                                :hint="$collectionTypeLabel !== '-' ? 'Jenis pengambilan data pada pengajuan: '.$collectionTypeLabel : null"
                                :disabled="! $canEditData"
                                required
                                :error="$errors->first('data_types')"
                            />
                        </div>
                    @else
                        <div class="md:col-span-2">
                            <x-ui.textarea
                                label="Judul Penelitian"
                                wire:model="activity_title"
                                rows="2"
                                :disabled="! $canEditData"
                                required
                                :error="$errors->first('title')"
                            />
                        </div>
                    @endif

                    <div class="md:col-span-2">
                        <label class="ds-label">Unit / Instalasi <span class="text-danger">*</span></label>
                        <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                            @foreach ($hospitalUnits as $unit)
                                <label @class([
                                    'flex items-start gap-3 rounded-[var(--radius-lg)] border border-border p-3',
                                    'cursor-pointer hover:border-primary/40' => $canEditData,
                                    'opacity-70' => ! $canEditData,
                                ]) wire:key="unit-{{ $unit->id }}">
                                    <input
                                        type="checkbox"
                                        class="ds-focus mt-0.5 h-4 w-4 rounded border-border text-primary"
                                        value="{{ $unit->id }}"
                                        wire:model="hospital_unit_ids"
                                        @disabled(! $canEditData)
                                    >
                                    <span>
                                        <span class="block text-sm font-medium">{{ $unit->name }}</span>
                                        <span class="block text-xs text-text-secondary">{{ $unit->code }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        @error('hospital_unit_ids') <p class="ds-error">{{ $message }}</p> @enderror
                        @error('hospital_unit_ids.*') <p class="ds-error">{{ $message }}</p> @enderror
                    </div>

                    <div class="md:col-span-2">
                        <x-ui.textarea
                            label="Keterangan Pelaksanaan"
                            wire:model="implementation_notes"
                            rows="5"
                            placeholder="Uraikan secara singkat pelaksanaan kegiatan, hasil, dan kendala (jika ada)."
                            :disabled="! $canEditData"
                            required
                            :error="$errors->first('implementation_notes')"
                        />
                    </div>
                </div>
            </x-ui.card>

            <x-ui.card title="Dokumen Pasca Kegiatan" subtitle="Daftar dokumen mengikuti Master Persyaratan layanan.">
                <div class="space-y-4">
                    @forelse ($checklist as $item)
                        @php
                            $requirement = $item['requirement'];
                            $document = $item['document'];
                            $mimes = collect(explode(',', (string) $requirement->allowed_mimes))->map(fn ($m) => trim($m))->filter();
                            $accept = $mimes->map(fn ($m) => '.'.$m)->implode(',');
                        @endphp
                        <div @class([
                            'rounded-[var(--radius-lg)] border p-4',
                            'border-amber-300 bg-amber-50/50 dark:border-amber-900/60 dark:bg-amber-950/20' => $item['flagged'],
                            'border-border' => ! $item['flagged'],
                        ]) wire:key="completion-req-{{ $requirement->id }}">
                            <div class="mb-3 flex flex-wrap items-start justify-between gap-2">
                                <div>
                                    <p class="text-sm font-semibold">{{ $requirement->name }}</p>
                                    <p class="text-xs text-text-secondary">
                                        Format: {{ $mimes->implode(', ') ?: 'semua' }} · Maks. {{ number_format(((int) $requirement->max_size_kb) / 1024, 1) }} MB
                                    </p>
                                    @if ($requirement->notes)
                                        <p class="mt-1 text-xs text-text-secondary">{{ $requirement->notes }}</p>
                                    @endif
                                </div>
                                <div class="flex flex-wrap gap-1">
                                    <x-ui.badge :variant="$requirement->is_required ? 'danger' : 'gray'" soft>{{ $requirement->is_required ? 'Wajib' : 'Opsional' }}</x-ui.badge>
                                    @if ($document && ($completion?->version ?? 0) > 0)
                                        <x-ui.badge :variant="$document->verification_status?->color() ?? 'gray'">{{ $document->verification_status?->label() ?? 'Menunggu' }}</x-ui.badge>
                                    @endif
                                </div>
                            </div>

                            @if ($document)
                                <div class="mb-3 flex flex-wrap items-center justify-between gap-3 rounded-[var(--radius-md)] bg-slate-50 p-3 dark:bg-slate-900">
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-medium">{{ $document->original_name }}</p>
                                        <p class="text-xs text-text-secondary">v{{ $document->version }} · {{ $document->formattedSize() }} · {{ $document->created_at?->format('d/m/Y H:i') }}</p>
                                    </div>
                                    <div class="flex gap-1">
                                        <x-ui.button size="sm" variant="ghost" icon="heroicon-o-arrow-down-tray" wire:click="download('{{ $document->id }}')">Unduh</x-ui.button>
                                        @if ($item['removable'])
                                            <x-ui.button size="sm" variant="ghost" icon="heroicon-o-trash" wire:click="removeDocument('{{ $document->id }}')" wire:confirm="Hapus dokumen ini dari draft?">Hapus</x-ui.button>
                                        @endif
                                    </div>
                                </div>
                                @if ($document->verification_notes)
                                    <p class="mb-3 text-xs text-amber-800 dark:text-amber-200"><strong>Catatan verifikator:</strong> {{ $document->verification_notes }}</p>
                                @endif
                            @endif

                            @if ($item['uploadable'])
                                <x-ui.file-upload
                                    :label="$document ? ($item['flagged'] ? 'Unggah perbaikan' : 'Ganti file') : 'Unggah file'"
                                    wire:model="uploads.{{ $requirement->id }}"
                                    :accept="$accept ?: null"
                                    :max-size-mb="max(1, (int) ceil(((int) $requirement->max_size_kb ?: 5120) / 1024))"
                                    :required="$requirement->is_required && ! $document"
                                    :error="$errors->first('uploads.'.$requirement->id)"
                                />
                                <div wire:loading wire:target="uploads.{{ $requirement->id }}" class="mt-2 text-xs text-text-secondary">Mengunggah file...</div>
                                @if (! empty($uploads[$requirement->id]))
                                    <div class="mt-2 flex items-center justify-between text-sm">
                                        <span class="text-text-secondary">File baru siap dikirim.</span>
                                        <x-ui.button size="sm" variant="ghost" wire:click="clearUpload('{{ $requirement->id }}')">Hapus pilihan</x-ui.button>
                                    </div>
                                @endif
                            @elseif (! $document)
                                <p class="text-xs text-text-secondary">Belum ada dokumen.</p>
                                @error('uploads.'.$requirement->id) <p class="ds-error">{{ $message }}</p> @enderror
                            @endif

                            @if ($item['history']->isNotEmpty())
                                <details class="mt-3 text-xs">
                                    <summary class="cursor-pointer text-text-secondary">Riwayat versi ({{ $item['history']->count() }})</summary>
                                    <ul class="mt-2 space-y-1">
                                        @foreach ($item['history'] as $old)
                                            <li class="flex flex-wrap items-center justify-between gap-2">
                                                <span>v{{ $old->version }} · {{ $old->original_name }} · {{ $old->verification_status?->label() }}</span>
                                                <button type="button" class="text-primary hover:underline" wire:click="download('{{ $old->id }}')">Unduh</button>
                                            </li>
                                        @endforeach
                                    </ul>
                                </details>
                            @endif
                        </div>
                    @empty
                        <x-ui.empty-state
                            title="Tidak ada dokumen pasca kegiatan"
                            description="Layanan ini belum memiliki persyaratan pasca kegiatan pada Master Persyaratan."
                            icon="heroicon-o-folder"
                        />
                    @endforelse
                </div>
            </x-ui.card>
        </div>

        <div class="space-y-6">
            <x-ui.card title="Data Pengajuan">
                <dl class="space-y-3 text-sm">
                    <div>
                        <dt class="text-xs text-text-secondary">Nomor Registrasi</dt>
                        <dd class="font-medium">{{ $application->displayNumber() }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-text-secondary">{{ $isData ? 'Tujuan Pengambilan Data' : 'Judul Pengajuan' }}</dt>
                        <dd>{{ $application->title }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-text-secondary">Periode Izin</dt>
                        <dd>{{ $application->start_date?->format('d/m/Y') ?? '—' }} — {{ $application->end_date?->format('d/m/Y') ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-text-secondary">Surat Izin</dt>
                        <dd>
                            {{ $application->issuedLetter?->letter_number ?? '—' }}
                            @if ($application->issuedLetter?->downloadUrl())
                                <a href="{{ $application->issuedLetter->downloadUrl() }}" class="block text-xs text-primary hover:underline">Unduh surat izin</a>
                            @endif
                        </dd>
                    </div>
                </dl>
            </x-ui.card>

            <x-ui.card title="Pernyataan">
                <x-ui.checkbox
                    :label="$statement"
                    wire:model="statement_agreed"
                    :disabled="! $editable"
                    :error="$errors->first('statement_agreed')"
                />

                @if ($editable)
                    <div class="mt-6 flex flex-col gap-2">
                        <x-ui.button icon="heroicon-o-paper-airplane" wire:click="submit" wireTarget="submit" wire:confirm="Kirim konfirmasi selesai kegiatan? Data tidak dapat diubah selama proses verifikasi.">
                            {{ $isRevision ? 'Kirim Perbaikan' : 'Kirim Konfirmasi' }}
                        </x-ui.button>
                        @if (! $isRevision)
                            <x-ui.button variant="outline" icon="heroicon-o-document-arrow-down" wire:click="saveDraft" wireTarget="saveDraft">Simpan Draft</x-ui.button>
                        @endif
                    </div>
                    <p class="mt-3 text-xs text-text-secondary">Pastikan seluruh dokumen wajib telah diunggah sebelum mengirim konfirmasi.</p>
                @endif
            </x-ui.card>

            @if ($completion && $completion->versions->isNotEmpty())
                <x-ui.card title="Riwayat Pengiriman">
                    <ul class="space-y-2 text-sm">
                        @foreach ($completion->versions as $version)
                            <li class="flex items-center justify-between">
                                <span>Versi {{ $version->version }}</span>
                                <span class="text-xs text-text-secondary">{{ $version->submitted_at?->format('d/m/Y H:i') }}</span>
                            </li>
                        @endforeach
                    </ul>
                </x-ui.card>
            @endif
        </div>
    </div>
</div>
