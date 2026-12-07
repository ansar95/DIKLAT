<div>
    <x-layout.page-header
        title="Surat Keterangan Selesai Magang"
        :description="$peserta->full_name.' · '.$peserta->registration_number"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Magang'],
            ['label' => 'Surat Selesai Magang', 'url' => route('magang.surat-selesai.index')],
            ['label' => $peserta->registration_number ?? $peserta->full_name],
        ]"
    >
        <x-slot:actions>
            <x-ui.button variant="ghost" icon="heroicon-o-arrow-left" :href="route('magang.surat-selesai.index')" wire:navigate>Kembali</x-ui.button>
            @can('view', $peserta)
                <x-ui.button variant="outline" icon="heroicon-o-user" :href="route('magang.peserta.show', $peserta)" wire:navigate>Detail Peserta</x-ui.button>
            @endcan
        </x-slot:actions>
    </x-layout.page-header>

    @php
        $user = auth()->user();
        $canCreate = $user->can('create', \App\Models\Magang\MagangSuratSelesai::class);
        $canIssue = $user->can('issue', \App\Models\Magang\MagangSuratSelesai::class);
        $issued = $active?->isIssued() === true;
        $canIssueNow = $check['eligible'] && $template !== null && ! $issued;
        $penilaian = $peserta->penilaianAkhir;
        $validPlacements = $peserta->penempatan->reject(fn ($p) => $p->isCancelled());
        $dl = 'grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2 xl:grid-cols-4';
    @endphp

    @if (session('surat_selesai_error'))
        <x-ui.alert type="danger" class="mb-6">{{ session('surat_selesai_error') }}</x-ui.alert>
    @endif

    @error('surat')
        <x-ui.alert type="danger" class="mb-6">
            <ul class="list-disc space-y-0.5 pl-4">
                @foreach ($errors->get('surat') as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </x-ui.alert>
    @enderror

    {{-- HEADER --}}
    <x-ui.card class="mb-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-text-secondary">Peserta</p>
                <h2 class="text-xl font-semibold">{{ $peserta->full_name }}</h2>
                <p class="text-sm text-text-secondary">{{ $peserta->registration_number }} · {{ $peserta->suratMasuk?->campus?->name ?? '—' }}</p>
            </div>
            <div class="text-right">
                <p class="text-xs text-text-secondary">Status Surat</p>
                <x-ui.badge :variant="$display['color']" size="lg">{{ $display['label'] }}</x-ui.badge>
                @if ($active?->isPending())
                    <p class="mt-1 text-xs text-text-secondary">{{ $active->status->label() }}</p>
                @endif
            </div>
        </div>
    </x-ui.card>

    {{-- 1. CHECKLIST --}}
    <x-ui.card title="Checklist Kelayakan" subtitle="Seluruh syarat wajib terpenuhi sebelum surat diterbitkan" class="mb-6">
        <ul class="divide-y divide-border dark:divide-slate-800">
            @foreach ($check['checks'] as $item)
                <li class="flex items-start gap-3 py-2.5" wire:key="check-{{ $item['key'] }}">
                    @if ($item['status'] === 'passed')
                        <x-heroicon-s-check-circle class="mt-0.5 h-5 w-5 shrink-0 text-success" />
                    @else
                        <x-heroicon-s-x-circle class="mt-0.5 h-5 w-5 shrink-0 text-danger" />
                    @endif
                    <div class="min-w-0">
                        <p class="text-sm font-medium">{{ $item['label'] }}</p>
                        <p class="text-xs text-text-secondary">{{ $item['message'] }}</p>
                    </div>
                </li>
            @endforeach
        </ul>
        <div class="mt-4">
            @if ($check['eligible'])
                <x-ui.alert type="success">Peserta telah memenuhi syarat penerbitan Surat Keterangan Selesai Magang.</x-ui.alert>
            @else
                <x-ui.alert type="warning">{{ $check['reason'] }}</x-ui.alert>
            @endif
        </div>
    </x-ui.card>

    {{-- 2. DATA PESERTA --}}
    <x-ui.card title="Data Peserta" class="mb-6">
        <dl class="{{ $dl }}">
            @foreach ([
                'Nama' => $peserta->full_name,
                'NIM' => $peserta->nim ?: '—',
                'Tempat, Tanggal Lahir' => ($peserta->birth_place ?: '—').', '.\App\Support\IndonesianDate::long($peserta->birth_date),
                'Jenis Kelamin' => $peserta->gender?->label() ?? '—',
                'Institusi' => $peserta->suratMasuk?->campus?->name ?? '—',
                'Program Studi' => $peserta->studyProgram?->name ?? '—',
                'Jurusan' => $peserta->major?->name ?? '—',
                'Jenjang' => $peserta->educationLevel?->name ?? '—',
                'Nomor Registrasi' => $peserta->registration_number ?? '—',
                'Email' => $peserta->email ?: '—',
                'Telepon' => $peserta->phone ?: '—',
            ] as $label => $value)
                <div>
                    <dt class="text-xs text-text-secondary">{{ $label }}</dt>
                    <dd class="mt-0.5 font-medium">{{ $value }}</dd>
                </div>
            @endforeach
        </dl>
    </x-ui.card>

    {{-- 3. RIWAYAT MAGANG --}}
    <x-ui.card title="Riwayat Magang"
        :subtitle="$period['start'] ? \App\Models\Magang\MagangPenempatan::formatRange($period['start'], $period['end']).' · total '.$period['days'].' hari'.($period['gap_days'] > 0 ? ' (jeda '.$period['gap_days'].' hari tidak dihitung)' : '') : 'Belum ada periode penempatan'"
        class="mb-6">
        @if ($peserta->penempatan->isEmpty())
            <p class="text-sm text-text-secondary">Peserta belum memiliki periode penempatan.</p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="text-left text-xs uppercase tracking-wide text-text-secondary">
                            <th class="py-2 pr-4">Periode</th>
                            <th class="py-2 pr-4">Tanggal</th>
                            <th class="py-2 pr-4">Durasi</th>
                            <th class="py-2 pr-4">Ruangan</th>
                            <th class="py-2 pr-4">CI</th>
                            <th class="py-2 pr-4">Lembar Pemantauan</th>
                            <th class="py-2">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($peserta->penempatan as $p)
                            @php $state = $p->effectiveStatus(); @endphp
                            <tr class="border-t border-border dark:border-slate-800" wire:key="placement-{{ $p->id }}">
                                <td class="py-2 pr-4 font-medium">{{ $p->periodLabel() }}</td>
                                <td class="py-2 pr-4 whitespace-nowrap">{{ $p->dateRange() }}</td>
                                <td class="py-2 pr-4">{{ $p->durationDays() }} hari</td>
                                <td class="py-2 pr-4">{{ $p->ruangan?->name ?? '—' }}</td>
                                <td class="py-2 pr-4">{{ $p->ci?->name ?? '—' }}</td>
                                <td class="py-2 pr-4">
                                    @if ($p->lembarPemantauan)
                                        <x-ui.badge size="sm" :variant="$p->lembarPemantauan->status->color()">{{ $p->lembarPemantauan->status->label() }}</x-ui.badge>
                                    @else
                                        <span class="text-text-secondary">—</span>
                                    @endif
                                </td>
                                <td class="py-2"><x-ui.badge size="sm" :variant="$state->color()">{{ $state->label() }}</x-ui.badge></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-ui.card>

    <div class="mb-6 grid gap-6 xl:grid-cols-2">
        {{-- 4. PENILAIAN AKHIR --}}
        <x-ui.card title="Penilaian Akhir">
            @if (! $penilaian)
                <p class="text-sm text-text-secondary">Penilaian akhir belum dibuat.</p>
            @else
                <dl class="grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-xs text-text-secondary">Status</dt>
                        <dd class="mt-0.5"><x-ui.badge :variant="$penilaian->status->color()">{{ $penilaian->status->label() }}</x-ui.badge></dd>
                    </div>
                    @foreach ([
                        'Metode' => $penilaian->method?->label() ?? '—',
                        'Nilai Akhir' => $penilaian->final_score !== null ? $penilaian->scoreLabel() : '—',
                        'Predikat' => $penilaian->predikat_name ?: ($penilaian->predikat_code ?: '—'),
                        'Difinalisasi' => $penilaian->finalized_at?->translatedFormat('d F Y H:i') ?? '—',
                        'Oleh' => $penilaian->finalizer?->name ?? '—',
                    ] as $label => $value)
                        <div>
                            <dt class="text-xs text-text-secondary">{{ $label }}</dt>
                            <dd class="mt-0.5 font-medium">{{ $value }}</dd>
                        </div>
                    @endforeach
                    <div class="sm:col-span-2">
                        <dt class="text-xs text-text-secondary">Catatan</dt>
                        <dd class="mt-0.5 whitespace-pre-line">{{ $penilaian->final_notes ?: '—' }}</dd>
                    </div>
                </dl>
            @endif
        </x-ui.card>

        {{-- 5. SEMINAR --}}
        <x-ui.card title="Seminar (Opsional)">
            <dl class="grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-xs text-text-secondary">Mengikuti Seminar</dt>
                    <dd class="mt-0.5 font-medium">{{ $seminar['option'] }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-text-secondary">Status</dt>
                    <dd class="mt-0.5"><x-ui.badge :variant="$seminar['color']">{{ $seminar['status'] }}</x-ui.badge></dd>
                </div>
                @if ($peserta->seminarAktif?->isParticipating())
                    @foreach ([
                        'Jadwal' => $seminar['code'] ?? '—',
                        'Tanggal' => $seminar['date'] ?? '—',
                        'Waktu' => $seminar['time'] ?? '—',
                        'Lokasi' => $seminar['location'] ?? '—',
                    ] as $label => $value)
                        <div>
                            <dt class="text-xs text-text-secondary">{{ $label }}</dt>
                            <dd class="mt-0.5 font-medium">{{ $value }}</dd>
                        </div>
                    @endforeach
                    <div>
                        <dt class="text-xs text-text-secondary">Kehadiran</dt>
                        <dd class="mt-0.5">
                            @if ($seminar['attendance'])
                                <x-ui.badge :variant="$seminar['attendance_color']">{{ $seminar['attendance'] }}</x-ui.badge>
                            @else
                                —
                            @endif
                        </dd>
                    </div>
                @endif
            </dl>
        </x-ui.card>
    </div>

    {{-- 6. DATA SURAT --}}
    <x-ui.card title="Data Surat" class="mb-6">
        @if ($issued)
            <x-ui.alert type="success" title="Surat Sudah Diterbitkan" class="mb-4">
                Nomor {{ $active->nomor_surat }} · diterbitkan {{ $active->issued_at?->translatedFormat('d F Y H:i') }} oleh {{ $active->issuer?->name ?? 'Sistem' }}.
            </x-ui.alert>
            <dl class="{{ $dl }}">
                @foreach ([
                    'Nomor Surat' => $active->nomor_surat,
                    'Tanggal Surat' => \App\Support\IndonesianDate::long($active->tanggal_surat),
                    'Jenis Surat' => \App\Support\Enums\LetterType::MagangCompletion->label(),
                    'Versi Surat' => $active->version,
                    'Template' => ($active->template_name ?? '—').' (v'.($active->template_version ?? '-').')',
                    'Penandatangan' => $active->signatoryName().' — '.$active->signatoryPosition(),
                    'Periode Magang' => $active->periodLabel().' ('.$active->total_durasi_hari.' hari)',
                    'Nilai / Predikat' => ($active->nilai_akhir !== null ? \App\Models\Master\AssessmentPredicate::formatScore($active->nilai_akhir) : '—').' / '.($active->predikat ?? '—'),
                    'Email' => $active->emailed_at ? 'Terkirim '.$active->emailed_at->translatedFormat('d M Y H:i') : 'Belum terkirim',
                    'Diunduh' => $active->download_count.' kali',
                    'Diverifikasi Publik' => $active->verification_count.' kali',
                    'UUID' => $active->uuid,
                ] as $label => $value)
                    <div>
                        <dt class="text-xs text-text-secondary">{{ $label }}</dt>
                        <dd class="mt-0.5 break-all font-medium">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
            <div class="mt-5 flex flex-wrap gap-2 border-t border-border pt-4 dark:border-slate-800">
                @can('download', $active)
                    <x-ui.button variant="outline" icon="heroicon-o-eye" :href="route('magang.surat-selesai.view', $active)" target="_blank">Lihat</x-ui.button>
                    <x-ui.button icon="heroicon-o-arrow-down-tray" :href="route('magang.surat-selesai.download', $active)">Download PDF</x-ui.button>
                    <x-ui.button variant="outline" icon="heroicon-o-printer" :href="route('magang.surat-selesai.print', $active)" target="_blank">Cetak</x-ui.button>
                @endcan
                <x-ui.button variant="outline" icon="heroicon-o-qr-code" :href="$active->verification_url" target="_blank">Verifikasi</x-ui.button>
                <x-ui.button variant="ghost" icon="heroicon-o-clock" href="#riwayat-penerbitan">Riwayat</x-ui.button>
                @if ($canIssue)
                    <x-ui.button variant="ghost" icon="heroicon-o-envelope" wire:click="resendEmail('{{ $active->uuid }}')" wireTarget="resendEmail">Kirim Ulang Email</x-ui.button>
                @endif
                @can('reissue', $active)
                    <x-ui.button variant="secondary" icon="heroicon-o-arrow-path" wire:click="openReissue('{{ $active->uuid }}')">Terbitkan Ulang</x-ui.button>
                @endcan
                @can('cancel', $active)
                    <x-ui.button variant="danger" icon="heroicon-o-no-symbol" wire:click="openCancel('{{ $active->uuid }}')">Batalkan Surat</x-ui.button>
                @endcan
            </div>
        @else
            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <p class="ds-label">Template Surat</p>
                    @if ($template)
                        <p class="text-sm font-medium">{{ $template->name }} <span class="text-text-secondary">· v{{ $template->version }}</span></p>
                        <p class="text-xs text-text-secondary">Master Template Surat · jenis {{ \App\Support\Enums\LetterType::MagangCompletion->label() }} (aktif)</p>
                    @else
                        <x-ui.alert type="warning">Belum ada template aktif berjenis Surat Keterangan Selesai Magang. Aktifkan template melalui Master Template Surat.</x-ui.alert>
                    @endif
                </div>
                <x-ui.select label="Penandatangan" wire:model.live="penandatangan_id" required :error="$errors->first('penandatangan_id')" :disabled="! $canCreate && ! $canIssue">
                    <option value="">Pilih penandatangan aktif</option>
                    @foreach ($signatories as $signatory)
                        <option value="{{ $signatory->id }}">{{ $signatory->name }} — {{ $signatory->position }}</option>
                    @endforeach
                </x-ui.select>
            </div>
            @if ($signatories->isEmpty())
                <x-ui.alert type="warning" class="mt-4">Belum ada penandatangan aktif. Tambahkan melalui Master Penandatangan.</x-ui.alert>
            @endif
            @if ($active?->isPending())
                <p class="mt-3 text-xs text-text-secondary">Draft tersimpan: {{ $active->template_name }} v{{ $active->template_version }} · status {{ $active->status->label() }}.</p>
            @endif
            <div class="mt-5 flex flex-wrap items-center gap-2 border-t border-border pt-4 dark:border-slate-800">
                @if ($canCreate)
                    <x-ui.button variant="outline" icon="heroicon-o-document" wire:click="saveDraft" wireTarget="saveDraft" :disabled="! $template">Simpan Draft</x-ui.button>
                    <x-ui.button variant="outline" icon="heroicon-o-eye" wire:click="openPreview" wireTarget="openPreview" :disabled="! $template">Preview Surat</x-ui.button>
                    @if ($template && $penandatangan_id !== '')
                        <x-ui.button variant="ghost" icon="heroicon-o-document-arrow-down" :href="route('magang.surat-selesai.preview', ['peserta' => $peserta, 'penandatangan' => $penandatangan_id])" target="_blank">Preview PDF</x-ui.button>
                    @endif
                @endif
                @if ($canIssue)
                    <x-ui.button icon="heroicon-o-check-badge" wire:click="openConfirm" wireTarget="openConfirm" :disabled="! $canIssueNow">Terbitkan Surat</x-ui.button>
                @endif
                @if ($active?->isPending())
                    @can('cancel', $active)
                        <x-ui.button variant="ghost" icon="heroicon-o-trash" wire:click="openCancel('{{ $active->uuid }}')">Batalkan Draft</x-ui.button>
                    @endcan
                @endif
            </div>
            @if (! $canIssueNow && $canIssue)
                <p class="mt-2 text-xs text-danger">
                    {{ ! $check['eligible'] ? $check['reason'] : 'Template surat aktif belum tersedia.' }}
                </p>
            @endif
        @endif
    </x-ui.card>

    {{-- 7. PREVIEW SURAT --}}
    @if ($issued && $user->can('download', $active))
        <x-ui.card title="Preview Surat" subtitle="PDF arsip (tidak digenerate ulang)" class="mb-6">
            <iframe src="{{ route('magang.surat-selesai.view', $active) }}" class="h-[720px] w-full rounded-[var(--radius-md)] border border-border dark:border-slate-800" title="Preview Surat"></iframe>
        </x-ui.card>
    @endif

    {{-- 8. RIWAYAT PENERBITAN --}}
    <div id="riwayat-penerbitan" class="grid gap-6 xl:grid-cols-12">
        <div class="min-w-0 space-y-6 xl:col-span-7">
            <x-ui.card title="Riwayat Penerbitan" :subtitle="$letters->count().' surat'">
                @if ($letters->isEmpty())
                    <p class="text-sm text-text-secondary">Belum ada surat untuk peserta ini.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead>
                                <tr class="text-left text-xs uppercase tracking-wide text-text-secondary">
                                    <th class="py-2 pr-4">Versi</th>
                                    <th class="py-2 pr-4">Nomor</th>
                                    <th class="py-2 pr-4">Tanggal</th>
                                    <th class="py-2 pr-4">Status</th>
                                    <th class="py-2 pr-4">Keterangan</th>
                                    <th class="py-2"></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($letters as $letter)
                                    <tr class="border-t border-border align-top dark:border-slate-800" wire:key="letter-{{ $letter->id }}">
                                        <td class="py-2 pr-4">v{{ $letter->version }}</td>
                                        <td class="py-2 pr-4 font-medium whitespace-nowrap">{{ $letter->nomor_surat ?? '—' }}</td>
                                        <td class="py-2 pr-4 whitespace-nowrap">{{ $letter->tanggal_surat ? \App\Support\IndonesianDate::long($letter->tanggal_surat) : '—' }}</td>
                                        <td class="py-2 pr-4"><x-ui.badge size="sm" :variant="$letter->status->color()">{{ $letter->status->label() }}</x-ui.badge></td>
                                        <td class="py-2 pr-4 text-xs text-text-secondary">
                                            @if ($letter->issued_at)
                                                Terbit {{ $letter->issued_at->translatedFormat('d M Y H:i') }} · {{ $letter->issuer?->name ?? 'Sistem' }}<br>
                                            @endif
                                            @if ($letter->replaces)
                                                Menggantikan {{ $letter->replaces->nomor_surat }}. Alasan: {{ $letter->reissue_reason }}<br>
                                            @endif
                                            @if ($letter->isCancelled())
                                                Dibatalkan {{ $letter->cancelled_at?->translatedFormat('d M Y H:i') }} · {{ $letter->canceller?->name ?? 'Sistem' }}: {{ $letter->cancel_reason }}
                                                @if ($letter->replacedBy)
                                                    <br>Digantikan oleh {{ $letter->replacedBy->nomor_surat }}
                                                @endif
                                            @endif
                                        </td>
                                        <td class="py-2 text-right">
                                            @if ($letter->hasPdf() && $user->can('download', $letter))
                                                <x-ui.button size="sm" variant="ghost" icon="heroicon-o-arrow-down-tray" :href="route('magang.surat-selesai.download', $letter)">PDF</x-ui.button>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-ui.card>

            <x-ui.card title="Jejak Audit" subtitle="Seluruh aktivitas surat peserta ini">
                @if ($histories->isEmpty())
                    <p class="text-sm text-text-secondary">Belum ada aktivitas.</p>
                @else
                    <ul class="divide-y divide-border text-sm dark:divide-slate-800">
                        @foreach ($histories as $history)
                            @continue($history->event === \App\Support\Enums\MagangSuratSelesaiEvent::Verified && ! $user->can('viewVerifications', \App\Models\Magang\MagangSuratSelesai::class))
                            <li class="py-2" wire:key="history-{{ $history->id }}">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="font-medium">{{ $history->event->label() }}</span>
                                    <span class="text-xs text-text-secondary">{{ $history->occurred_at?->translatedFormat('d M Y H:i') }}</span>
                                </div>
                                <p class="text-xs text-text-secondary">
                                    {{ $history->subject }}
                                    · {{ $history->actor?->name ?? ($history->event === \App\Support\Enums\MagangSuratSelesaiEvent::Verified ? 'Publik' : 'Sistem') }}
                                    @if ($history->surat?->nomor_surat) · {{ $history->surat->nomor_surat }} @endif
                                </p>
                                @if ($history->notes)
                                    <p class="mt-0.5 text-xs">{{ $history->notes }}</p>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-ui.card>
        </div>
        <div class="min-w-0 xl:col-span-5">
            <x-ui.card title="Timeline Surat">
                <x-ui.timeline :items="$timeline" />
            </x-ui.card>
        </div>
    </div>

    {{-- MODAL PREVIEW --}}
    <div x-data="{ open: @entangle('previewOpen') }" x-cloak>
        <template x-teleport="body">
            <div x-show="open" x-transition.opacity class="fixed inset-0 z-[var(--ds-z-modal)] flex items-center justify-center p-4" role="dialog" aria-modal="true">
                <div class="ds-overlay" @click="$wire.closePreview()"></div>
                <div class="relative z-20 flex max-h-[92vh] w-full max-w-4xl flex-col" @click.stop>
                    <div class="ds-card flex min-h-0 flex-col overflow-hidden shadow-elevated">
                        <div class="border-b border-border/80 px-5 py-4 dark:border-slate-800">
                            <h2 class="text-lg font-semibold">Preview Surat Keterangan Selesai Magang</h2>
                            <p class="text-sm text-text-secondary">Data asli peserta. Nomor surat, QR Code, dan UUID dibuat saat surat diterbitkan.</p>
                        </div>
                        <div class="min-h-0 flex-1 overflow-y-auto bg-slate-100 p-4 dark:bg-slate-950">
                            <div class="mx-auto max-w-[210mm] bg-white p-10 font-serif text-[13px] leading-relaxed text-black shadow-soft">
                                {!! $previewHtml !!}
                            </div>
                        </div>
                        <div class="flex justify-end gap-2 border-t border-border/80 px-5 py-4 dark:border-slate-800">
                            <x-ui.button variant="ghost" wire:click="closePreview">KEMBALI</x-ui.button>
                            @if ($canIssue && ! $issued)
                                <x-ui.button icon="heroicon-o-check-badge" wire:click="openConfirm" wireTarget="openConfirm" :disabled="! $canIssueNow">TERBITKAN SURAT</x-ui.button>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </template>
    </div>

    {{-- MODAL KONFIRMASI TERBIT --}}
    <div x-data="{ open: @entangle('confirmOpen') }" x-cloak>
        <template x-teleport="body">
            <div x-show="open" x-transition.opacity class="fixed inset-0 z-[var(--ds-z-modal)] flex items-end justify-center p-4 sm:items-center" role="dialog" aria-modal="true">
                <div class="ds-overlay" @click="$wire.closeConfirm()"></div>
                <div class="relative z-20 w-full max-w-md" @click.stop>
                    <div class="ds-card overflow-hidden shadow-elevated">
                        <div class="border-b border-border/80 px-5 py-4 dark:border-slate-800">
                            <h2 class="text-lg font-semibold">Terbitkan Surat</h2>
                        </div>
                        <div class="space-y-3 px-5 py-4 text-sm">
                            <p>Apakah Anda yakin ingin menerbitkan Surat Keterangan Selesai Magang?</p>
                            <dl class="space-y-1.5 rounded-[var(--radius-md)] bg-slate-50 p-3 dark:bg-slate-900">
                                @php $chosen = $signatories->firstWhere('id', $penandatangan_id); @endphp
                                @foreach ([
                                    'Nama' => $peserta->full_name,
                                    'NoReg' => $peserta->registration_number,
                                    'Institusi' => $peserta->suratMasuk?->campus?->name ?? '—',
                                    'Periode' => $period['start'] ? \App\Models\Magang\MagangPenempatan::formatRange($period['start'], $period['end']) : '—',
                                    'Penandatangan' => $chosen ? $chosen->name.' — '.$chosen->position : '—',
                                ] as $label => $value)
                                    <div class="flex justify-between gap-3"><dt class="text-text-secondary">{{ $label }}</dt><dd class="text-right font-medium">{{ $value }}</dd></div>
                                @endforeach
                            </dl>
                            <p class="text-xs text-text-secondary">Nomor surat bersifat permanen dan tidak dapat diubah setelah terbit.</p>
                        </div>
                        <div class="flex justify-end gap-2 border-t border-border/80 px-5 py-4 dark:border-slate-800">
                            <x-ui.button variant="ghost" wire:click="closeConfirm">Batal</x-ui.button>
                            <x-ui.button icon="heroicon-o-check-badge" wire:click="issue" wireTarget="issue">Ya, Terbitkan</x-ui.button>
                        </div>
                    </div>
                </div>
            </div>
        </template>
    </div>

    {{-- DRAWER TERBITKAN ULANG --}}
    <div x-data="{ open: @entangle('reissueOpen') }" x-cloak>
        <template x-teleport="body">
            <div x-show="open" class="fixed inset-0 z-[var(--ds-z-modal)] flex justify-end" role="dialog" aria-modal="true">
                <div class="ds-overlay" @click="$wire.closeReissue()"></div>
                <div x-show="open" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0"
                    class="relative z-10 flex h-full w-full max-w-md flex-col bg-white shadow-elevated dark:bg-slate-900" @click.stop>
                    <div class="border-b border-border px-5 py-4 dark:border-slate-800">
                        <h2 class="text-lg font-semibold">Terbitkan Ulang Surat</h2>
                        <p class="text-sm text-text-secondary">{{ $active?->nomor_surat }}</p>
                    </div>
                    <div class="flex-1 space-y-4 overflow-y-auto px-5 py-4">
                        <x-ui.alert type="info" title="Surat lama tetap tersimpan">
                            Surat lama dibatalkan dan tetap tercatat di riwayat. Surat baru mendapat nomor baru dan versi berikutnya dengan data terkini.
                        </x-ui.alert>
                        <x-ui.select label="Penandatangan" wire:model="penandatangan_id" required :error="$errors->first('penandatangan_id')">
                            <option value="">Pilih penandatangan aktif</option>
                            @foreach ($signatories as $signatory)
                                <option value="{{ $signatory->id }}">{{ $signatory->name }} — {{ $signatory->position }}</option>
                            @endforeach
                        </x-ui.select>
                        <x-ui.textarea label="Alasan Penerbitan Ulang" wire:model="reason" required :rows="4" :error="$errors->first('reason')" />
                    </div>
                    <div class="flex justify-end gap-2 border-t border-border px-5 py-4 dark:border-slate-800">
                        <x-ui.button variant="ghost" wire:click="closeReissue">Kembali</x-ui.button>
                        <x-ui.button variant="secondary" icon="heroicon-o-arrow-path" wire:click="reissue" wireTarget="reissue">Terbitkan Ulang</x-ui.button>
                    </div>
                </div>
            </div>
        </template>
    </div>

    {{-- DRAWER BATALKAN --}}
    <div x-data="{ open: @entangle('cancelOpen') }" x-cloak>
        <template x-teleport="body">
            <div x-show="open" class="fixed inset-0 z-[var(--ds-z-modal)] flex justify-end" role="dialog" aria-modal="true">
                <div class="ds-overlay" @click="$wire.closeCancel()"></div>
                <div x-show="open" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0"
                    class="relative z-10 flex h-full w-full max-w-md flex-col bg-white shadow-elevated dark:bg-slate-900" @click.stop>
                    <div class="border-b border-border px-5 py-4 dark:border-slate-800">
                        <h2 class="text-lg font-semibold">Batalkan Surat</h2>
                        <p class="text-sm text-text-secondary">{{ $active?->nomor_surat ?? 'Draft surat' }}</p>
                    </div>
                    <div class="flex-1 space-y-4 overflow-y-auto px-5 py-4">
                        <x-ui.alert type="warning" title="Surat tidak lagi berlaku">
                            Surat yang dibatalkan tetap tersimpan sebagai arsip dan akan tampil sebagai tidak berlaku pada halaman verifikasi publik. Nomor surat tidak digunakan kembali.
                        </x-ui.alert>
                        <x-ui.textarea label="Alasan Pembatalan" wire:model="reason" required :rows="4" :error="$errors->first('reason')" />
                    </div>
                    <div class="flex justify-end gap-2 border-t border-border px-5 py-4 dark:border-slate-800">
                        <x-ui.button variant="ghost" wire:click="closeCancel">Kembali</x-ui.button>
                        <x-ui.button variant="danger" icon="heroicon-o-no-symbol" wire:click="cancel" wireTarget="cancel">Batalkan Surat</x-ui.button>
                    </div>
                </div>
            </div>
        </template>
    </div>
</div>
