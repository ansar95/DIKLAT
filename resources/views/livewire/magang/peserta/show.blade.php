<div>
    <x-layout.page-header
        :title="$record->full_name"
        :description="$record->registration_number.' · '.($record->suratMasuk?->campus?->name ?? '-')"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Peserta Magang', 'url' => route('magang.peserta.index')],
            ['label' => $record->registration_number],
        ]"
    >
        <x-slot:actions>
            <x-ui.button variant="outline" icon="heroicon-o-arrow-left" :href="route('magang.peserta.index')" wire:navigate>Kembali</x-ui.button>
            @if ($record->suratMasuk)
                <x-ui.button variant="outline" icon="heroicon-o-envelope" :href="route('magang.surat-masuk.show', $record->suratMasuk)" wire:navigate>Lihat Surat Masuk</x-ui.button>
            @endif
            @can('viewVerification', \App\Models\Magang\MagangPeserta::class)
                <x-ui.button variant="outline" icon="heroicon-o-clipboard-document-check" :href="route('magang.verifikasi.show', $record)" wire:navigate>Verifikasi</x-ui.button>
            @endcan
            @if ($record->status === \App\Support\Enums\MagangPesertaStatus::RevisionRequired)
                @can('submitRevision', $record)
                    <x-ui.button icon="heroicon-o-arrow-up-tray" :href="route('magang.peserta.revision', $record)" wire:navigate>Input Perbaikan</x-ui.button>
                @endcan
            @elseif ($record->suratMasuk && ! $record->isLockedForRegistrationEdit())
                @can('update', $record)
                    <x-ui.button icon="heroicon-o-pencil-square" :href="route('magang.surat-masuk.edit', $record->suratMasuk).'?peserta='.$record->id" wire:navigate>Edit Peserta</x-ui.button>
                @endcan
            @endif
        </x-slot:actions>
    </x-layout.page-header>

    @if ($record->status === \App\Support\Enums\MagangPesertaStatus::RevisionRequired)
        <x-ui.alert type="warning" title="Data/Dokumen peserta memerlukan perbaikan." class="mb-6">
            <ul class="list-disc pl-5">
                @foreach ($revisionItems as $item)
                    <li><strong>{{ $item['label'] }}</strong>@if (filled($item['notes'])): {{ $item['notes'] }}@endif</li>
                @endforeach
            </ul>
            @if (filled($record->verification_notes))
                <p class="mt-2 whitespace-pre-line">Catatan petugas: {{ $record->verification_notes }}</p>
            @endif
        </x-ui.alert>
    @elseif (in_array($record->status, [\App\Support\Enums\MagangPesertaStatus::Rejected, \App\Support\Enums\MagangPesertaStatus::Verified], true) && filled($record->verification_notes))
        <x-ui.alert :type="$record->status === \App\Support\Enums\MagangPesertaStatus::Rejected ? 'danger' : 'success'" :title="$record->status->label()" class="mb-6">
            <p class="whitespace-pre-line">{{ $record->verification_notes }}</p>
        </x-ui.alert>
    @endif

    @php
        $sections = [
            'Data Pribadi' => [
                'Nomor Registrasi' => $record->registration_number,
                'Nama Lengkap' => $record->full_name,
                'NIM' => $record->nim,
                'Tempat, Tanggal Lahir' => collect([$record->birth_place, $record->birth_date?->translatedFormat('d F Y')])->filter()->implode(', '),
                'Jenis Kelamin' => $record->gender?->label(),
            ],
            'Pendidikan' => [
                'Institusi / Kampus' => $record->suratMasuk?->campus?->name,
                'Jenjang Pendidikan' => $record->educationLevel?->name,
                'Program Studi' => $record->studyProgram?->name,
                'Jurusan' => $record->major?->name,
            ],
            'Kontak' => [
                'Nomor HP' => $record->phone,
                'Email' => $record->email,
                'Alamat' => $record->address,
            ],
        ];
        $current = $record->dokumen->where('is_current', true)->keyBy('service_requirement_id');
    @endphp

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="min-w-0 space-y-6 xl:col-span-2">
            <x-ui.card title="Informasi Peserta">
                <x-slot:actions>
                    <x-ui.badge :variant="$record->status?->color() ?? 'gray'">{{ $record->status?->label() }}</x-ui.badge>
                </x-slot:actions>
                <div class="mb-4 flex flex-wrap items-center gap-2 text-sm">
                    <span class="text-text-secondary">Verifikasi data:</span>
                    <x-ui.badge size="sm" :variant="$record->dataStatusOrPending()->color()">{{ $record->dataStatusOrPending()->label() }}</x-ui.badge>
                    @if (filled($record->data_notes))
                        <span class="text-text-secondary">· {{ $record->data_notes }}</span>
                    @endif
                </div>
                <div class="space-y-6">
                    @foreach ($sections as $heading => $fields)
                        <div>
                            <p class="mb-3 text-xs font-semibold uppercase tracking-wide text-text-secondary">{{ $heading }}</p>
                            <dl class="grid gap-4 sm:grid-cols-2">
                                @foreach ($fields as $label => $value)
                                    <div>
                                        <dt class="text-xs text-text-secondary">{{ $label }}</dt>
                                        <dd class="mt-0.5 whitespace-pre-line text-sm text-text-primary dark:text-slate-100">{{ filled($value) ? $value : '—' }}</dd>
                                    </div>
                                @endforeach
                            </dl>
                        </div>
                    @endforeach
                </div>
            </x-ui.card>

            <x-ui.card title="Dokumen Persyaratan" subtitle="Dokumen aktif dan riwayat versi unggahan.">
                <ul class="divide-y divide-border dark:divide-slate-800">
                    @forelse ($requirements as $requirement)
                        @php $doc = $current->get($requirement->id); @endphp
                        <li class="flex flex-wrap items-center gap-3 py-3">
                            <x-heroicon-o-document-text class="h-5 w-5 text-text-secondary" />
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-medium">{{ $requirement->name }} @if ($requirement->is_required)<span class="text-danger">*</span>@endif</p>
                                @if ($doc)
                                    <p class="truncate text-xs text-text-secondary">{{ $doc->original_name }} · {{ $doc->formattedFileSize() }} · v{{ $doc->version }}</p>
                                @endif
                            </div>
                            @if ($doc)
                                <x-ui.badge :variant="$doc->statusOrPending()->color()" size="sm">{{ $doc->statusOrPending()->label() }}</x-ui.badge>
                                <x-ui.button variant="ghost" size="sm" icon="heroicon-o-eye" :href="route('magang.peserta.dokumen', $doc)" target="_blank">Lihat</x-ui.button>
                            @else
                                <x-ui.badge variant="gray" size="sm">Belum Diupload</x-ui.badge>
                            @endif
                            @if ($doc && filled($doc->verification_notes))
                                <p class="w-full pl-8 text-xs text-text-secondary">Catatan Verifikasi: {{ $doc->verification_notes }}</p>
                            @endif
                        </li>
                    @empty
                        <li class="py-3 text-sm text-text-secondary">Belum ada persyaratan dokumen Magang yang aktif.</li>
                    @endforelse
                </ul>

                @if ($record->dokumen->where('is_current', false)->isNotEmpty())
                    <div class="mt-4 border-t border-border pt-4 dark:border-slate-800">
                        <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-text-secondary">Riwayat Versi</p>
                        <ul class="space-y-1.5">
                            @foreach ($record->dokumen->where('is_current', false) as $old)
                                <li class="flex items-center gap-2 text-xs text-text-secondary">
                                    <x-heroicon-o-clock class="h-3.5 w-3.5" />
                                    <span class="min-w-0 flex-1 truncate">{{ $old->persyaratan?->name }} · v{{ $old->version }} · {{ $old->original_name }}</span>
                                    <span>{{ $old->uploaded_at?->translatedFormat('d M Y H:i') }}</span>
                                    <a href="{{ route('magang.peserta.dokumen', $old) }}" target="_blank" class="text-primary hover:underline">Lihat</a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </x-ui.card>
        </div>

        <div class="min-w-0 space-y-6">
        <x-ui.card title="Ringkasan Status" subtitle="Status pendaftaran dan pembayaran dikelola terpisah.">
            @include('livewire.magang.partials.progress-summary', [
                'summary' => $record->progressSummary(),
                'invoiceUrl' => $record->tagihanAktif && auth()->user()->can('viewAny', \App\Models\Magang\MagangTagihan::class) ? route('magang.tagihan.show', $record->tagihanAktif) : null,
            ])
            @if ($record->status === \App\Support\Enums\MagangPesertaStatus::Verified && ! $record->tagihanAktif)
                @can('determine', \App\Models\Magang\MagangTagihan::class)
                    <div class="mt-4">
                        <x-ui.button class="w-full" size="sm" icon="heroicon-o-banknotes" :href="route('magang.tarif.create', $record)" wire:navigate>Tetapkan Tarif</x-ui.button>
                    </div>
                @endcan
            @endif
        </x-ui.card>

        <x-ui.card title="Progres Proses Magang">
            @include('livewire.magang.partials.stage-progress', ['stages' => $stages, 'compact' => true])
            @if ($record->penilaianAkhir?->isFinal())
                <p class="mt-3 flex items-center gap-1.5 text-sm font-medium text-green-700 dark:text-green-300">
                    <x-heroicon-s-check-badge class="h-5 w-5" /> Peserta telah menyelesaikan penilaian akhir. Hasil: {{ $record->penilaianAkhir->resultLabel() }}
                </p>
            @endif
            @if (($record->penilaianAkhir || $record->penempatan->contains(fn ($p) => $p->lembarPemantauan !== null)) && auth()->user()->can('viewAny', \App\Models\Magang\MagangPenilaianAkhir::class))
                <div class="mt-3 border-t border-border pt-3 text-sm dark:border-slate-800">
                    <a href="{{ route('magang.penilaian.show', $record) }}" class="font-medium text-primary hover:underline" wire:navigate>Buka penilaian akhir →</a>
                </div>
            @endif
        </x-ui.card>

        @include('livewire.magang.partials.orientation-card', ['peserta' => $record])

        @include('livewire.magang.partials.placement-card', ['peserta' => $record])

        @include('livewire.magang.partials.seminar-card', ['peserta' => $record])

        <x-ui.card title="Surat Masuk">
            @if ($record->suratMasuk)
                <dl class="space-y-3 text-sm">
                    <div>
                        <dt class="text-xs text-text-secondary">Nomor Surat</dt>
                        <dd class="mt-0.5">
                            <a href="{{ route('magang.surat-masuk.show', $record->suratMasuk) }}" class="font-medium text-primary hover:underline" wire:navigate>{{ $record->suratMasuk->letter_number }}</a>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-text-secondary">Tanggal Diterima</dt>
                        <dd class="mt-0.5">{{ $record->suratMasuk->received_date?->translatedFormat('d F Y') }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-text-secondary">Perihal</dt>
                        <dd class="mt-0.5">{{ $record->suratMasuk->subject }}</dd>
                    </div>
                    <div class="border-t border-border pt-3 text-xs text-text-secondary dark:border-slate-800">
                        Didaftarkan oleh {{ $record->creator?->name ?? 'Sistem' }} · {{ $record->created_at?->translatedFormat('d M Y H:i') }}
                    </div>
                </dl>
            @else
                <p class="text-sm text-text-secondary">Surat masuk tidak tersedia.</p>
            @endif
        </x-ui.card>
        </div>
    </div>
</div>
