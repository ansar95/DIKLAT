<div>
    <x-ui.card class="overflow-hidden">
        <div class="border-b border-border bg-slate-50 px-6 py-5 dark:bg-slate-900">
            <p class="text-xs font-semibold uppercase tracking-wide text-text-secondary">Hasil Verifikasi</p>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight">Keaslian {{ $letter?->typeLabel() ?? 'Surat' }}</h1>
        </div>

        <div class="space-y-6 px-6 py-6">
            @if (! $letter)
                <x-ui.alert type="danger" title="SURAT TIDAK DITEMUKAN">
                    Surat yang Anda verifikasi tidak ditemukan dalam sistem.
                </x-ui.alert>
                <x-ui.empty-state
                    title="Tidak Valid"
                    description="Periksa kembali QR Code atau tautan verifikasi yang Anda pindai."
                    icon="heroicon-o-x-circle"
                />
            @else
                <div class="flex flex-wrap items-center gap-3">
                    <x-ui.badge :variant="$isValid ? 'success' : 'danger'" size="lg">
                        {{ $isValid ? 'Valid' : 'Tidak Valid' }}
                    </x-ui.badge>
                    <x-ui.badge :variant="$letter->status?->color() ?? 'gray'">
                        Status arsip: {{ $letter->status?->label() }}
                    </x-ui.badge>
                </div>

                <div class="ds-grid-2 text-sm">
                    <div>
                        <p class="text-xs text-text-secondary">Jenis Surat</p>
                        <p class="font-semibold">{{ $letter->isCompletion() ? 'Surat Keterangan Telah Selesai Melaksanakan '.$letter->application?->activityTypeLabel() : $letter->typeLabel() }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-text-secondary">Nomor Surat</p>
                        <p class="font-semibold">{{ $letter->letter_number }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-text-secondary">Jenis Kegiatan</p>
                        <p class="font-medium">{{ $letter->application?->activityTypeLabel() }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-text-secondary">Tanggal Terbit</p>
                        <p class="font-medium">{{ $letter->issued_at?->format('d/m/Y H:i') }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-text-secondary">Nama Pemohon</p>
                        <p class="font-medium">{{ $letter->application?->applicant?->full_name }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-text-secondary">Jenis Layanan</p>
                        <p class="font-medium">{{ $letter->application?->service?->name }}</p>
                    </div>
                    <div class="md:col-span-2">
                        <p class="text-xs text-text-secondary">Nama Penandatangan</p>
                        <p class="font-medium">{{ $letter->signatory?->name }}</p>
                        <p class="text-xs text-text-secondary">{{ $letter->signatory?->position }}</p>
                    </div>
                </div>

                @if ($isValid)
                    <x-ui.alert type="success" title="Surat sah">
                        Dokumen ini tercatat sebagai surat resmi yang diterbitkan oleh {{ config('diklat.institution.name') }}.
                    </x-ui.alert>
                @else
                    <x-ui.alert type="danger" title="Surat tidak berlaku">
                        Surat ini sudah dicabut atau tidak lagi berlaku.
                    </x-ui.alert>
                @endif
            @endif
        </div>
    </x-ui.card>
</div>
