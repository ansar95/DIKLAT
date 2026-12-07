<div>
    @php
        $preview = fn (string $url, ?string $name, ?string $mime) => json_encode([
            'url' => $url,
            'name' => (string) $name,
            'kind' => $mime === 'application/pdf' ? 'pdf' : (str_starts_with((string) $mime, 'image/') ? 'image' : 'other'),
        ]);
        $canVerify = $verifiable && auth()->user()->can('verify', $record);
        $canApprove = $verifiable && auth()->user()->can('approveRegistration', $record);
        $canRevision = $verifiable && auth()->user()->can('requestRevision', $record);
        $canReject = $verifiable && auth()->user()->can('rejectRegistration', $record);
        $dataStatus = $record->dataStatusOrPending();
        $surat = $record->suratMasuk;
        $sections = [
            'Data Pribadi' => [
                'Nomor Registrasi' => $record->registration_number,
                'Nama Lengkap' => $record->full_name,
                'NIM' => $record->nim,
                'Tempat, Tanggal Lahir' => collect([$record->birth_place, $record->birth_date?->translatedFormat('d F Y')])->filter()->implode(', '),
                'Jenis Kelamin' => $record->gender?->label(),
            ],
            'Pendidikan' => [
                'Institusi / Kampus' => $surat?->campus?->name,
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
    @endphp

    <x-layout.page-header
        :title="'Verifikasi: '.$record->full_name"
        :description="$record->registration_number.' · '.($surat?->campus?->name ?? '-')"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Verifikasi Pendaftaran', 'url' => route('magang.verifikasi.index')],
            ['label' => $record->registration_number],
        ]"
    >
        <x-slot:actions>
            <x-ui.button variant="outline" icon="heroicon-o-arrow-left" :href="route('magang.verifikasi.index')" wire:navigate>Kembali</x-ui.button>
            @can('viewAny', \App\Models\Magang\MagangPeserta::class)
                <x-ui.button variant="outline" icon="heroicon-o-user" :href="route('magang.peserta.show', $record)" wire:navigate>Detail Peserta</x-ui.button>
            @endcan
        </x-slot:actions>
    </x-layout.page-header>

    {{-- Status banner --}}
    @if ($record->status === \App\Support\Enums\MagangPesertaStatus::RevisionRequired)
        <x-ui.alert type="warning" title="Menunggu perbaikan dari pendaftar" class="mb-6">
            <p>Data/dokumen berikut diminta untuk diperbaiki:</p>
            <ul class="mt-1 list-disc pl-5">
                @foreach ($revisionItems as $item)
                    <li><strong>{{ $item['label'] }}</strong>@if (filled($item['notes'])): {{ $item['notes'] }}@endif</li>
                @endforeach
            </ul>
            @if (filled($record->verification_notes))
                <p class="mt-2 whitespace-pre-line">Catatan umum: {{ $record->verification_notes }}</p>
            @endif
            @can('submitRevision', $record)
                <div class="mt-3">
                    <x-ui.button size="sm" icon="heroicon-o-arrow-up-tray" :href="route('magang.peserta.revision', $record)" wire:navigate>Input Perbaikan</x-ui.button>
                </div>
            @endcan
        </x-ui.alert>
    @elseif ($record->status === \App\Support\Enums\MagangPesertaStatus::Verified)
        <x-ui.alert type="success" title="Pendaftaran lolos verifikasi" class="mb-6">
            Disetujui oleh {{ $record->verifier?->name ?? '-' }} pada {{ $record->verified_at?->translatedFormat('d F Y H:i') }}.
            @if (filled($record->verification_notes))
                <p class="mt-1 whitespace-pre-line">Catatan: {{ $record->verification_notes }}</p>
            @endif
        </x-ui.alert>
    @elseif ($record->status === \App\Support\Enums\MagangPesertaStatus::Rejected)
        <x-ui.alert type="danger" title="Pendaftaran ditolak" class="mb-6">
            Ditolak oleh {{ $record->verifier?->name ?? '-' }} pada {{ $record->verified_at?->translatedFormat('d F Y H:i') }}.
            <p class="mt-1 whitespace-pre-line">Alasan: {{ $record->verification_notes ?: '-' }}</p>
        </x-ui.alert>
    @endif

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="min-w-0 space-y-6 xl:col-span-2">
            {{-- Informasi pendaftaran + verifikasi data --}}
            <x-ui.card title="Informasi Pendaftaran" subtitle="Data peserta bersifat read-only pada halaman verifikasi.">
                <x-slot:actions>
                    <x-ui.badge :variant="$record->status?->color() ?? 'gray'">{{ $record->status?->label() }}</x-ui.badge>
                </x-slot:actions>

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
                    <p class="text-xs text-text-secondary">
                        Diajukan {{ ($record->submitted_at ?? $record->created_at)?->translatedFormat('d F Y H:i') }}
                        · Didaftarkan oleh {{ $record->creator?->name ?? 'Sistem' }}
                    </p>
                </div>

                <div @class([
                    'mt-6 rounded-xl border p-4',
                    'border-border bg-slate-50 dark:border-slate-700 dark:bg-slate-800/40' => $dataStatus === $dataStatuses::Pending,
                    'border-green-200 bg-green-50 dark:border-green-900 dark:bg-green-950/30' => $dataStatus === $dataStatuses::Approved,
                    'border-amber-200 bg-amber-50 dark:border-amber-900 dark:bg-amber-950/30' => $dataStatus === $dataStatuses::RevisionRequired,
                ])>
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <p class="text-sm font-semibold">Verifikasi Data Peserta</p>
                            <p class="text-xs text-text-secondary">Periksa kelengkapan dan kebenaran data di atas.</p>
                        </div>
                        <x-ui.badge :variant="$dataStatus->color()">{{ $dataStatus === $dataStatuses::RevisionRequired ? 'DATA PERLU DIPERBAIKI' : $dataStatus->label() }}</x-ui.badge>
                    </div>
                    @if (filled($record->data_notes))
                        <p class="mt-3 whitespace-pre-line text-sm"><span class="font-medium">Catatan:</span> {{ $record->data_notes }}</p>
                    @endif
                    <div class="mt-3 flex flex-wrap gap-2">
                        @if ($canVerify)
                            <x-ui.button size="sm" variant="success" icon="heroicon-o-check" wire:click="openDataDecision('{{ $dataStatuses::Approved->value }}')">Data Sesuai</x-ui.button>
                            <x-ui.button size="sm" variant="outline" icon="heroicon-o-flag" wire:click="openDataDecision('{{ $dataStatuses::RevisionRequired->value }}')">Data Perlu Diperbaiki</x-ui.button>
                        @endif
                        @if ($surat && $record->status === \App\Support\Enums\MagangPesertaStatus::AwaitingVerification && $record->canEditData())
                            @can('update', $record)
                                <x-ui.button size="sm" variant="ghost" icon="heroicon-o-pencil-square" :href="route('magang.surat-masuk.edit', $surat).'?peserta='.$record->id" wire:navigate>Edit Data</x-ui.button>
                            @endcan
                        @endif
                    </div>
                </div>
            </x-ui.card>

            {{-- Dokumen persyaratan --}}
            <x-ui.card title="Dokumen Persyaratan" subtitle="Persyaratan aktif kategori Magang dari Master Persyaratan.">
                <x-slot:actions>
                    <span class="text-xs text-text-secondary">{{ $approvedCount }}/{{ $checklist->count() }} disetujui</span>
                </x-slot:actions>

                <ul class="space-y-4">
                    @forelse ($checklist as $item)
                        @php
                            $requirement = $item['requirement'];
                            $doc = $item['document'];
                            $docStatus = $item['status'];
                            $oldVersions = $item['versions']->where('is_current', false);
                        @endphp
                        <li class="rounded-xl border border-border p-4 dark:border-slate-700" wire:key="req-{{ $requirement->id }}">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div class="flex min-w-0 items-start gap-3">
                                    <x-heroicon-o-document-text class="mt-0.5 h-5 w-5 shrink-0 text-text-secondary" />
                                    <div class="min-w-0">
                                        <p class="text-sm font-semibold">
                                            {{ $requirement->name }}
                                            @if ($requirement->is_required)<span class="text-danger">*</span>@endif
                                        </p>
                                        <p class="text-xs text-text-secondary">{{ $requirement->is_required ? 'Wajib' : 'Opsional' }} · Format: {{ $requirement->allowed_mimes ?: '-' }}</p>
                                    </div>
                                </div>
                                @if ($doc)
                                    <x-ui.badge :variant="$docStatus->color()">{{ $docStatus === $documentStatuses::Approved ? '✓ Disetujui' : $docStatus->label() }}</x-ui.badge>
                                @else
                                    <x-ui.badge :variant="$requirement->is_required ? 'danger' : 'gray'">Belum Diupload</x-ui.badge>
                                @endif
                            </div>

                            @if ($doc)
                                <div class="mt-3 flex flex-wrap items-center gap-2 rounded-lg bg-slate-50 px-3 py-2 text-xs text-text-secondary dark:bg-slate-800/50">
                                    <span class="min-w-0 flex-1 truncate">
                                        <span class="font-medium text-text-primary dark:text-slate-100">{{ $doc->original_name }}</span>
                                        · {{ $doc->formattedFileSize() }} · Versi {{ $doc->version }}
                                        · {{ $doc->uploaded_at?->translatedFormat('d M Y H:i') }} oleh {{ $doc->uploader?->name ?? 'Sistem' }}
                                    </span>
                                    <x-ui.button size="sm" variant="ghost" icon="heroicon-o-eye"
                                        x-on:click="$dispatch('magang-preview', {{ $preview(route('magang.peserta.dokumen', $doc), $doc->original_name, $doc->mime_type) }})">Lihat</x-ui.button>
                                    <x-ui.button size="sm" variant="ghost" icon="heroicon-o-arrow-top-right-on-square" :href="route('magang.peserta.dokumen', $doc)" target="_blank">Buka Dokumen</x-ui.button>
                                </div>

                                @if (filled($doc->verification_notes) || $doc->verified_at)
                                    <div @class([
                                        'mt-3 rounded-lg border px-3 py-2 text-sm',
                                        'border-amber-200 bg-amber-50 dark:border-amber-900 dark:bg-amber-950/30' => $docStatus === $documentStatuses::RevisionRequired,
                                        'border-red-200 bg-red-50 dark:border-red-900 dark:bg-red-950/30' => $docStatus === $documentStatuses::Rejected,
                                        'border-green-200 bg-green-50 dark:border-green-900 dark:bg-green-950/30' => $docStatus === $documentStatuses::Approved,
                                        'border-border dark:border-slate-700' => $docStatus === $documentStatuses::Pending,
                                    ])>
                                        @if (filled($doc->verification_notes))
                                            <p class="whitespace-pre-line"><span class="font-medium">Catatan Verifikasi:</span> {{ $doc->verification_notes }}</p>
                                        @endif
                                        @if ($doc->verified_at)
                                            <p class="mt-0.5 text-xs text-text-secondary">{{ $doc->verifier?->name ?? '-' }} · {{ $doc->verified_at->translatedFormat('d M Y H:i') }}</p>
                                        @endif
                                    </div>
                                @endif

                                @if ($canVerify)
                                    <div class="mt-3 flex flex-wrap gap-2">
                                        <x-ui.button size="sm" variant="success" icon="heroicon-o-check" wire:click="openDocumentDecision('{{ $doc->id }}', '{{ $documentStatuses::Approved->value }}')">Setujui</x-ui.button>
                                        <x-ui.button size="sm" variant="outline" icon="heroicon-o-arrow-path" wire:click="openDocumentDecision('{{ $doc->id }}', '{{ $documentStatuses::RevisionRequired->value }}')">Perlu Revisi</x-ui.button>
                                        <x-ui.button size="sm" variant="danger" icon="heroicon-o-x-mark" wire:click="openDocumentDecision('{{ $doc->id }}', '{{ $documentStatuses::Rejected->value }}')">Tolak</x-ui.button>
                                    </div>
                                @endif
                            @elseif ($requirement->is_required)
                                <p class="mt-3 text-sm text-danger">Dokumen wajib belum diunggah. Minta revisi agar pendaftar mengunggah dokumen ini.</p>
                            @endif

                            @if ($oldVersions->isNotEmpty())
                                <div x-data="{ open: false }" class="mt-3 border-t border-border pt-3 dark:border-slate-700">
                                    <button type="button" class="inline-flex items-center gap-1 text-xs font-medium text-primary" x-on:click="open = ! open">
                                        <x-heroicon-o-clock class="h-3.5 w-3.5" />
                                        Riwayat Versi ({{ $oldVersions->count() }})
                                    </button>
                                    <ul x-show="open" x-collapse class="mt-2 space-y-1.5">
                                        @foreach ($oldVersions as $old)
                                            <li class="flex flex-wrap items-center gap-2 text-xs text-text-secondary">
                                                <span class="font-medium">v{{ $old->version }}</span>
                                                <span class="min-w-0 flex-1 truncate">{{ $old->original_name }} · {{ $old->uploaded_at?->translatedFormat('d M Y H:i') }}</span>
                                                <x-ui.badge size="sm" :variant="$old->statusOrPending()->color()">{{ $old->statusOrPending()->label() }}</x-ui.badge>
                                                <button type="button" class="text-primary hover:underline"
                                                    x-on:click="$dispatch('magang-preview', {{ $preview(route('magang.peserta.dokumen', $old), 'v'.$old->version.' · '.$old->original_name, $old->mime_type) }})">Lihat</button>
                                            </li>
                                            @if (filled($old->verification_notes))
                                                <li class="pl-6 text-xs italic text-text-secondary">Catatan: {{ $old->verification_notes }}</li>
                                            @endif
                                        @endforeach
                                    </ul>
                                </div>
                            @endif
                        </li>
                    @empty
                        <li>
                            <x-ui.empty-state title="Belum ada persyaratan" description="Belum ada persyaratan dokumen Magang yang aktif di Master Persyaratan." icon="heroicon-o-document-text" />
                        </li>
                    @endforelse
                </ul>
            </x-ui.card>

            {{-- Histori verifikasi --}}
            <x-ui.card title="Histori Verifikasi" subtitle="Seluruh keputusan verifikasi tersimpan dan tidak dihapus saat verifikasi ulang.">
                @if ($verificationHistories->isNotEmpty())
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead>
                                <tr class="text-left text-xs uppercase tracking-wide text-text-secondary">
                                    <th class="py-2 pr-4 font-semibold">Tanggal</th>
                                    <th class="py-2 pr-4 font-semibold">Petugas</th>
                                    <th class="py-2 pr-4 font-semibold">Item</th>
                                    <th class="py-2 pr-4 font-semibold">Status</th>
                                    <th class="py-2 font-semibold">Catatan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($verificationHistories as $history)
                                    <tr class="border-t border-border align-top dark:border-slate-800" wire:key="history-{{ $history->id }}">
                                        <td class="whitespace-nowrap py-2 pr-4 text-xs text-text-secondary">{{ $history->occurred_at?->translatedFormat('d M Y H:i') }}</td>
                                        <td class="py-2 pr-4">{{ $history->actor?->name ?? 'Sistem' }}</td>
                                        <td class="py-2 pr-4">
                                            <p class="font-medium">{{ $history->subject ?? '-' }}</p>
                                            <p class="text-xs text-text-secondary">{{ $history->event->label() }}</p>
                                        </td>
                                        <td class="whitespace-nowrap py-2 pr-4 text-xs">
                                            @if ($history->previousStatusLabel())
                                                <span class="text-text-secondary">{{ $history->previousStatusLabel() }} →</span>
                                            @endif
                                            <span class="font-semibold">{{ $history->newStatusLabel() ?? '-' }}</span>
                                        </td>
                                        <td class="whitespace-pre-line py-2 text-xs">{{ $history->notes ?: '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <x-ui.empty-state title="Belum ada histori verifikasi" description="Keputusan verifikasi data dan dokumen akan tercatat di sini." icon="heroicon-o-clipboard-document-list" />
                @endif
            </x-ui.card>
        </div>

        <div class="min-w-0 space-y-6">
            {{-- Ringkasan & keputusan --}}
            <x-ui.card title="Ringkasan Verifikasi">
                <dl class="space-y-2 text-sm">
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-text-secondary">Status Pendaftaran</dt>
                        <dd><x-ui.badge :variant="$record->status?->color() ?? 'gray'">{{ $record->status?->label() }}</x-ui.badge></dd>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-text-secondary">Data Peserta</dt>
                        <dd><x-ui.badge size="sm" :variant="$dataStatus->color()">{{ $dataStatus->label() }}</x-ui.badge></dd>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-text-secondary">Dokumen Disetujui</dt>
                        <dd class="font-semibold">{{ $approvedCount }} / {{ $checklist->count() }}</dd>
                    </div>
                </dl>

                @if ($verifiable)
                    <div class="mt-4">
                        @if ($readiness === [])
                            <x-ui.alert type="success" title="Siap disetujui">Seluruh data dan dokumen wajib telah valid.</x-ui.alert>
                        @else
                            <x-ui.alert type="warning" title="Belum dapat disetujui:">
                                <ul class="list-disc pl-5">
                                    @foreach ($readiness as $reason)
                                        <li>{{ $reason }}</li>
                                    @endforeach
                                </ul>
                            </x-ui.alert>
                        @endif
                    </div>

                    @error('decision')
                        <p class="mt-3 whitespace-pre-line text-sm text-danger">{{ $message }}</p>
                    @enderror

                    <div class="mt-4 grid gap-2">
                        @if ($canApprove)
                            <x-ui.button variant="success" icon="heroicon-o-check-badge" wire:click="openDecision('approve')" :disabled="$readiness !== []">Setujui Pendaftaran</x-ui.button>
                        @endif
                        @if ($canRevision)
                            <x-ui.button variant="outline" icon="heroicon-o-arrow-path" wire:click="openDecision('revision')" :disabled="$revisionItems === [] || $hasRejectedDocument">Minta Revisi</x-ui.button>
                            @if ($revisionItems === [])
                                <p class="text-xs text-text-secondary">Tandai data/dokumen sebagai "Perlu Revisi" untuk meminta revisi.</p>
                            @elseif ($hasRejectedDocument)
                                <p class="text-xs text-text-secondary">Terdapat dokumen yang ditolak; ubah keputusan dokumen atau tolak pendaftaran.</p>
                            @endif
                        @endif
                        @if ($canReject)
                            <x-ui.button variant="danger" icon="heroicon-o-x-circle" wire:click="openDecision('reject')">Tolak Pendaftaran</x-ui.button>
                        @endif
                    </div>
                @endif
            </x-ui.card>

            {{-- Surat masuk --}}
            <x-ui.card title="Informasi Surat Masuk">
                @if ($surat)
                    <dl class="space-y-3 text-sm">
                        <div>
                            <dt class="text-xs text-text-secondary">Nomor Surat</dt>
                            <dd class="mt-0.5">
                                <a href="{{ route('magang.surat-masuk.show', $surat) }}" class="font-medium text-primary hover:underline" wire:navigate>{{ $surat->letter_number }}</a>
                            </dd>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <dt class="text-xs text-text-secondary">Tanggal Surat</dt>
                                <dd class="mt-0.5">{{ $surat->letter_date?->translatedFormat('d M Y') }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-text-secondary">Tanggal Diterima</dt>
                                <dd class="mt-0.5">{{ $surat->received_date?->translatedFormat('d M Y') }}</dd>
                            </div>
                        </div>
                        <div>
                            <dt class="text-xs text-text-secondary">Institusi</dt>
                            <dd class="mt-0.5">{{ $surat->campus?->name ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-text-secondary">Perihal</dt>
                            <dd class="mt-0.5">{{ $surat->subject }}</dd>
                        </div>
                        @if (filled($surat->file_path))
                            <div class="flex flex-wrap gap-2 border-t border-border pt-3 dark:border-slate-800">
                                <x-ui.button size="sm" variant="outline" icon="heroicon-o-eye"
                                    x-on:click="$dispatch('magang-preview', {{ $preview(route('magang.surat-masuk.file', $surat), $surat->file_original_name, $surat->file_mime_type) }})">Lihat Surat</x-ui.button>
                                <x-ui.button size="sm" variant="ghost" icon="heroicon-o-arrow-top-right-on-square" :href="route('magang.surat-masuk.file', $surat)" target="_blank">Buka Dokumen</x-ui.button>
                            </div>
                        @endif
                    </dl>
                @else
                    <p class="text-sm text-text-secondary">Surat masuk tidak tersedia.</p>
                @endif
            </x-ui.card>

            {{-- Timeline --}}
            <x-ui.card title="Timeline">
                @if ($timeline !== [])
                    <x-ui.timeline :items="$timeline" />
                @else
                    <p class="text-sm text-text-secondary">Belum ada aktivitas.</p>
                @endif
            </x-ui.card>
        </div>
    </div>

    @include('livewire.magang.partials.preview-modal')

    {{-- Drawer verifikasi item (data / dokumen) --}}
    <div x-data="{ open: @entangle('showItemDrawer') }" x-cloak>
        <template x-teleport="body">
            <div x-show="open" class="fixed inset-0 z-[var(--ds-z-modal)] flex justify-end" role="dialog" aria-modal="true">
                <div class="ds-overlay" @click="$wire.closeItemDrawer()"></div>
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
                            @switch($itemStatus)
                                @case('approved') {{ $itemTarget === 'data' ? 'Data Sesuai' : 'Setujui Dokumen' }} @break
                                @case('revision_required') {{ $itemTarget === 'data' ? 'Data Perlu Diperbaiki' : 'Dokumen Perlu Revisi' }} @break
                                @case('rejected') Tolak Dokumen @break
                                @default Verifikasi
                            @endswitch
                        </h2>
                        <p class="text-sm text-text-secondary">{{ $itemLabel }}</p>
                    </div>
                    <div class="flex-1 space-y-4 overflow-y-auto px-5 py-4">
                        @if ($itemStatus === 'approved')
                            <x-ui.alert type="info" title="Konfirmasi persetujuan">Pastikan isi sudah diperiksa dan sesuai.</x-ui.alert>
                            <x-ui.textarea label="Catatan Verifikasi (opsional)" wire:model="itemNotes" :rows="4" :error="$errors->first('notes')" />
                        @else
                            <x-ui.alert :type="$itemStatus === 'rejected' ? 'danger' : 'warning'" title="Catatan wajib diisi">Catatan akan ditampilkan kepada pendaftar sebagai panduan perbaikan.</x-ui.alert>
                            <x-ui.textarea label="Catatan Verifikasi" wire:model="itemNotes" required :rows="6" :error="$errors->first('notes')" hint="Contoh: Surat pengantar belum ditandatangani pihak kampus." />
                        @endif
                        @error('status')<p class="text-sm text-danger">{{ $message }}</p>@enderror
                        @error('decision')<p class="text-sm text-danger">{{ $message }}</p>@enderror
                    </div>
                    <div class="flex justify-end gap-2 border-t border-border px-5 py-4 dark:border-slate-800">
                        <x-ui.button variant="ghost" wire:click="closeItemDrawer">Batal</x-ui.button>
                        <x-ui.button :variant="$itemStatus === 'rejected' ? 'danger' : ($itemStatus === 'approved' ? 'success' : 'primary')" wire:click="submitItemDecision" wireTarget="submitItemDecision">
                            Simpan
                        </x-ui.button>
                    </div>
                </div>
            </div>
        </template>
    </div>

    {{-- Drawer keputusan akhir --}}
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
                                @case('approve') Setujui Pendaftaran @break
                                @case('revision') Minta Revisi @break
                                @case('reject') Tolak Pendaftaran @break
                                @default Keputusan
                            @endswitch
                        </h2>
                        <p class="text-sm text-text-secondary">{{ $record->full_name }} · {{ $record->registration_number }}</p>
                    </div>
                    <div class="flex-1 space-y-4 overflow-y-auto px-5 py-4">
                        @if ($decision === 'approve')
                            <x-ui.alert type="success" title="Pendaftaran akan dinyatakan Lolos Verifikasi">
                                Email pemberitahuan dikirim ke peserta bila alamat email tersedia.
                            </x-ui.alert>
                            <x-ui.textarea label="Catatan (opsional)" wire:model="decisionNotes" :rows="4" :error="$errors->first('notes')" />
                        @elseif ($decision === 'revision')
                            <x-ui.alert type="warning" title="Item yang diminta diperbaiki">
                                <ul class="list-disc pl-5">
                                    @foreach ($revisionItems as $item)
                                        <li><strong>{{ $item['label'] }}</strong>@if (filled($item['notes'])): {{ $item['notes'] }}@endif</li>
                                    @endforeach
                                </ul>
                                <p class="mt-2">Dokumen yang sudah disetujui tidak akan diminta ulang.</p>
                            </x-ui.alert>
                            <x-ui.textarea label="Catatan Umum (opsional)" wire:model="decisionNotes" :rows="4" :error="$errors->first('notes')" />
                        @elseif ($decision === 'reject')
                            <x-ui.alert type="danger" title="Pendaftaran akan ditolak">Keputusan ini final dan alasan akan dikirim kepada peserta.</x-ui.alert>
                            <x-ui.textarea label="Alasan Penolakan" wire:model="decisionNotes" required :rows="6" :error="$errors->first('notes')" />
                        @endif
                        @error('decision')<p class="whitespace-pre-line text-sm text-danger">{{ $message }}</p>@enderror
                    </div>
                    <div class="flex justify-end gap-2 border-t border-border px-5 py-4 dark:border-slate-800">
                        <x-ui.button variant="ghost" wire:click="closeDecision">Batal</x-ui.button>
                        <x-ui.button :variant="$decision === 'reject' ? 'danger' : ($decision === 'approve' ? 'success' : 'primary')" wire:click="submitDecision" wireTarget="submitDecision">
                            {{ match ($decision) { 'approve' => 'Setujui', 'revision' => 'Kirim Permintaan Revisi', 'reject' => 'Tolak', default => 'Simpan' } }}
                        </x-ui.button>
                    </div>
                </div>
            </div>
        </template>
    </div>
</div>
