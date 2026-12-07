<div>
    <x-layout.page-header
        :title="'Penilaian Akhir · '.$peserta->full_name"
        :description="$peserta->registration_number.' · '.($peserta->suratMasuk?->campus?->name ?? '—')"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Magang'],
            ['label' => 'Penilaian Akhir', 'url' => route('magang.penilaian.index')],
            ['label' => $peserta->registration_number],
        ]"
    >
        <x-slot:actions>
            <x-ui.button variant="ghost" icon="heroicon-o-arrow-left" :href="route('magang.penilaian.index')" wire:navigate>Kembali</x-ui.button>
            <x-ui.button variant="outline" icon="heroicon-o-list-bullet" wire:click="openMonitoring" :disabled="$recap['totals']['monitoring'] === 0">Lihat Detail Monitoring</x-ui.button>
            @if ($canRevise)
                <x-ui.button variant="secondary" icon="heroicon-o-arrow-uturn-left" wire:click="openRevision">Ajukan Revisi</x-ui.button>
            @endif
        </x-slot:actions>
    </x-layout.page-header>

    @php
        $yesNo = \App\Support\Enums\MonitoringAssessmentType::YesNo;
        $note = \App\Support\Enums\MonitoringAssessmentType::Note;
        $canViewSheets = auth()->user()->can('viewAny', \App\Models\Magang\MagangLembarPemantauan::class);
        $toneClass = fn (string $tone) => match ($tone) {
            'success' => 'success', 'danger' => 'danger', 'warning' => 'warning', 'info' => 'info', default => 'gray',
        };
    @endphp

    @if ($penilaian?->isFinal())
        <x-ui.alert type="success" class="mb-6" title="Peserta telah menyelesaikan penilaian akhir.">
            Difinalisasi {{ $penilaian->finalized_at?->translatedFormat('d F Y H:i') }} oleh {{ $penilaian->finalizer?->name ?? 'Sistem' }}.
            Data siap digunakan untuk tahap berikutnya (Seminar atau Surat Keterangan Selesai Magang).
        </x-ui.alert>
    @elseif (! $isReady)
        <x-ui.alert type="warning" class="mb-6" title="Belum siap dinilai">
            <p>Penilaian akhir dapat dimulai setelah seluruh periode penempatan selesai dan lembar pemantauannya diselesaikan.</p>
            <ul class="mt-1 list-disc space-y-0.5 pl-4">
                @foreach ($readiness as $issue)
                    <li>{{ $issue }}</li>
                @endforeach
            </ul>
        </x-ui.alert>
    @elseif ($penilaian && $readiness !== [])
        <x-ui.alert type="warning" class="mb-6" title="Data pemantauan berubah setelah penilaian dimulai">
            <ul class="list-disc space-y-0.5 pl-4">
                @foreach ($readiness as $issue)
                    <li>{{ $issue }}</li>
                @endforeach
            </ul>
        </x-ui.alert>
    @endif

    @error('penilaian')
        <x-ui.alert type="danger" class="mb-6">
            <ul class="list-disc space-y-0.5 pl-4">
                @foreach ($errors->get('penilaian') as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </x-ui.alert>
    @enderror

    {{-- HEADER PESERTA --}}
    <x-ui.card title="Data Peserta" class="mb-6">
        <x-slot:actions>
            <x-ui.badge :variant="$status->color()">{{ strtoupper($status->label()) }}</x-ui.badge>
        </x-slot:actions>
        <dl class="grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2 xl:grid-cols-4">
            @foreach ([
                'Nama' => $peserta->full_name,
                'Nomor Registrasi' => $peserta->registration_number,
                'NIM' => $peserta->nim ?? '—',
                'Institusi' => $peserta->suratMasuk?->campus?->name ?? '—',
                'Program Studi' => $peserta->studyProgram?->name ?? '—',
                'Jurusan' => $peserta->major?->name ?? '—',
                'Jenjang' => $peserta->educationLevel?->name ?? '—',
                'Masa Magang' => $peserta->internshipPeriodLabel(),
            ] as $label => $value)
                <div>
                    <dt class="text-xs text-text-secondary">{{ $label }}</dt>
                    <dd class="mt-0.5 font-medium">{{ $value }}</dd>
                </div>
            @endforeach
        </dl>
        <div class="mt-5 border-t border-border pt-4 dark:border-slate-800">
            <p class="mb-3 text-xs font-semibold uppercase tracking-wide text-text-secondary">Progres Proses Magang</p>
            @include('livewire.magang.partials.stage-progress', ['stages' => $stages])
        </div>
    </x-ui.card>

    {{-- RINGKASAN PERIODE --}}
    <x-ui.card title="Ringkasan Periode" :subtitle="$recap['totals']['periods'].' periode · '.$recap['totals']['completed_sheets'].' lembar selesai · '.$recap['totals']['monitoring'].' monitoring'" class="mb-6">
        @if ($validPeriods->isEmpty())
            <p class="text-sm text-text-secondary">Peserta belum memiliki periode penempatan.</p>
        @else
            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                @foreach ($validPeriods as $period)
                    @php $p = $period['penempatan']; @endphp
                    <div class="flex flex-col rounded-[var(--radius-lg)] border border-border p-4 dark:border-slate-800" wire:key="period-{{ $period['key'] }}">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <p class="font-semibold">{{ $p->periodLabel() }}</p>
                                <p class="text-sm">{{ $p->dateRange() }} <span class="text-text-secondary">· {{ $p->durationDays() }} hari</span></p>
                            </div>
                            <x-ui.badge size="sm" :variant="$period['state']->color()">{{ $period['state']->label() }}</x-ui.badge>
                        </div>
                        <dl class="mt-3 space-y-1.5 text-sm">
                            <div class="flex justify-between gap-3"><dt class="text-text-secondary">Ruangan</dt><dd class="text-right font-medium">{{ $p->ruangan?->name ?? '—' }}</dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-text-secondary">CI</dt><dd class="text-right font-medium">{{ $p->ci?->name ?? '—' }}</dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-text-secondary">Monitoring</dt><dd class="text-right font-medium">{{ $period['entries_count'] }} kali</dd></div>
                            <div class="flex items-center justify-between gap-3"><dt class="text-text-secondary">Status Lembar</dt><dd><x-ui.badge size="sm" :variant="$period['sheet_status']->color()">{{ $period['sheet_status']->label() }}</x-ui.badge></dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-text-secondary">Tindak Lanjut</dt><dd @class(['text-right font-medium', 'text-danger' => count($period['follow_ups']) > 0])>{{ count($period['follow_ups']) }}</dd></div>
                        </dl>

                        <details class="group mt-3 rounded-[var(--radius-md)] bg-slate-50 px-3 py-2 text-sm dark:bg-slate-900">
                            <summary class="cursor-pointer list-none font-medium text-primary">
                                <span class="group-open:hidden">Lihat ringkasan periode ▾</span><span class="hidden group-open:inline">Sembunyikan ringkasan ▴</span>
                            </summary>
                            <div class="mt-2 space-y-2">
                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-wide text-text-secondary">Aspek yang dinilai</p>
                                    <p>{{ $period['assessed_aspects'] !== [] ? implode(', ', $period['assessed_aspects']) : '—' }}</p>
                                </div>
                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-wide text-text-secondary">Catatan Hasil Monitoring</p>
                                    @forelse ($period['notes'] as $item)
                                        <p class="mt-0.5"><span class="text-text-secondary">{{ $item['date']->translatedFormat('d M') }}:</span> {{ $item['text'] }}</p>
                                    @empty
                                        <p class="text-text-secondary">Tidak ada catatan.</p>
                                    @endforelse
                                </div>
                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-wide text-text-secondary">Tindak Lanjut</p>
                                    @forelse ($period['follow_ups'] as $item)
                                        <p class="mt-0.5"><span class="text-text-secondary">{{ $item['date']->translatedFormat('d M') }}:</span> {{ $item['text'] }}</p>
                                    @empty
                                        <p class="text-text-secondary">Tidak ada tindak lanjut.</p>
                                    @endforelse
                                </div>
                            </div>
                        </details>

                        <div class="mt-auto flex flex-wrap items-center gap-3 pt-3 text-sm">
                            @if ($period['entries_count'] > 0)
                                <button type="button" class="font-medium text-primary hover:underline" wire:click="openMonitoring('{{ $period['key'] }}')">Detail monitoring</button>
                            @endif
                            @if ($canViewSheets && $period['lembar'])
                                <a href="{{ route('magang.pemantauan.show', $p) }}" class="font-medium text-text-secondary hover:text-primary hover:underline" wire:navigate>Buka lembar →</a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        @php $cancelled = collect($recap['periods'])->where('cancelled', true); @endphp
        @if ($cancelled->isNotEmpty())
            <div class="mt-4 border-t border-border pt-3 text-xs text-text-secondary dark:border-slate-800">
                <p class="font-semibold uppercase tracking-wide">Periode dibatalkan (tidak diperhitungkan)</p>
                <ul class="mt-1 space-y-0.5">
                    @foreach ($cancelled as $period)
                        <li class="line-through">{{ $period['penempatan']->summaryLabel() }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    </x-ui.card>

    <div class="mb-6 grid gap-6 xl:grid-cols-3">
        {{-- REKAP PEMANTAUAN --}}
        <x-ui.card title="Rekap Pemantauan" subtitle="Hasil aspek per periode dari seluruh monitoring. Data monitoring tidak diubah oleh penilaian akhir." class="xl:col-span-2" :padding="false">
            @if ($recap['aspects'] === [] || $validPeriods->isEmpty())
                <p class="px-5 py-4 text-sm text-text-secondary">Belum ada data aspek pemantauan.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="border-b border-border bg-slate-50 dark:border-slate-800 dark:bg-slate-900">
                                <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Aspek</th>
                                @foreach ($validPeriods as $period)
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">
                                        {{ $period['penempatan']->periodLabel() }}
                                        <span class="block font-normal normal-case">{{ $period['penempatan']->ci?->name ?? '—' }}</span>
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($recap['aspects'] as $aspect)
                                <tr class="border-b border-border dark:border-slate-800" wire:key="rekap-{{ $aspect['code'] }}">
                                    <td class="px-5 py-2.5 font-medium">{{ $aspect['name'] }}<span class="block text-xs font-normal text-text-secondary">{{ $aspect['type']->label() }}</span></td>
                                    @foreach ($validPeriods as $period)
                                        @php $cell = $period['cells'][$aspect['code']]; @endphp
                                        <td class="px-4 py-2.5" title="{{ $cell['detail'] }}">
                                            @if ($cell['label'] === '—')
                                                <span class="text-text-secondary">—</span>
                                            @else
                                                <x-ui.badge size="sm" :variant="$toneClass($cell['tone'])">{{ $cell['label'] }}</x-ui.badge>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                            <tr class="bg-slate-50/60 dark:bg-slate-900/60">
                                <td class="px-5 py-2.5 text-xs font-semibold uppercase tracking-wide text-text-secondary">Jumlah Monitoring</td>
                                @foreach ($validPeriods as $period)
                                    <td class="px-4 py-2.5 font-semibold">{{ $period['entries_count'] }}</td>
                                @endforeach
                            </tr>
                        </tbody>
                    </table>
                </div>
                <p class="border-t border-border px-5 py-3 text-xs text-text-secondary dark:border-slate-800">
                    “Ya” = seluruh monitoring periode bernilai Ya; “Ya 2 · Tidak 1” = hasil bervariasi antar monitoring. Arahkan kursor ke sel untuk rinciannya atau buka
                    <button type="button" class="font-medium text-primary hover:underline" wire:click="openMonitoring">detail monitoring</button>.
                </p>
            @endif
        </x-ui.card>

        {{-- REKAP CI --}}
        <x-ui.card title="Rekap CI" subtitle="Clinical Instructor pada masing-masing periode.">
            @forelse ($recap['ci'] as $ci)
                <div @class(['text-sm', 'mt-4 border-t border-border pt-4 dark:border-slate-800' => ! $loop->first])>
                    <p class="font-semibold">{{ $ci['name'] }}</p>
                    @if ($ci['position'])<p class="text-xs text-text-secondary">{{ $ci['position'] }}</p>@endif
                    <ul class="mt-1 text-text-secondary">
                        @foreach ($ci['periods'] as $label)
                            <li>{{ $label }}</li>
                        @endforeach
                    </ul>
                    <p class="mt-1">{{ $ci['days'] }} hari · <span class="font-medium">{{ $ci['monitoring'] }} monitoring</span></p>
                </div>
            @empty
                <p class="text-sm text-text-secondary">Belum ada CI.</p>
            @endforelse
        </x-ui.card>
    </div>

    {{-- CATATAN DAN TINDAK LANJUT --}}
    <x-ui.card title="Catatan dan Tindak Lanjut" subtitle="Tindak lanjut tercatat pada monitoring setiap periode." class="mb-6">
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($validPeriods as $period)
                <div class="rounded-[var(--radius-md)] border border-border p-3 text-sm dark:border-slate-800" wire:key="fu-{{ $period['key'] }}">
                    <p class="font-semibold">{{ $period['penempatan']->periodLabel() }} <span class="font-normal text-text-secondary">· {{ $period['penempatan']->ci?->name ?? '—' }}</span></p>
                    @forelse ($period['follow_ups'] as $item)
                        <p @class(['mt-1.5 rounded px-2 py-1', 'bg-red-50 dark:bg-red-950/30' => $item['flagged'], 'bg-slate-50 dark:bg-slate-900' => ! $item['flagged']])>
                            <span class="text-xs text-text-secondary">{{ $item['date']->translatedFormat('d M Y') }}</span><br>{{ $item['text'] }}
                        </p>
                    @empty
                        <p class="mt-1 text-text-secondary">Tidak ada tindak lanjut.</p>
                    @endforelse
                </div>
            @endforeach
        </div>
    </x-ui.card>

    {{-- HASIL PENILAIAN AKHIR --}}
    <x-ui.card title="Hasil Penilaian Akhir" class="mb-6">
        <x-slot:actions>
            @if ($penilaian && $penilaian->revision_count > 0)
                <span class="text-xs text-text-secondary">Revisi ke-{{ $penilaian->revision_count }}</span>
            @endif
            <x-ui.badge :variant="$status->color()">{{ $status->label() }}</x-ui.badge>
        </x-slot:actions>

        @if ($penilaian?->isFinal())
            <dl class="grid gap-4 text-sm sm:grid-cols-3">
                <div class="rounded-[var(--radius-md)] bg-slate-50 p-3 dark:bg-slate-900">
                    <dt class="text-xs uppercase tracking-wide text-text-secondary">Metode Penilaian</dt>
                    <dd class="mt-1 font-semibold">{{ $penilaian->method->label() }}</dd>
                </div>
                <div class="rounded-[var(--radius-md)] bg-slate-50 p-3 dark:bg-slate-900">
                    <dt class="text-xs uppercase tracking-wide text-text-secondary">Nilai Akhir</dt>
                    <dd class="mt-1 text-2xl font-semibold">{{ $penilaian->final_score !== null ? $penilaian->scoreLabel() : '—' }}</dd>
                </div>
                <div class="rounded-[var(--radius-md)] bg-slate-50 p-3 dark:bg-slate-900">
                    <dt class="text-xs uppercase tracking-wide text-text-secondary">Predikat</dt>
                    <dd class="mt-1 text-2xl font-semibold text-primary">{{ $penilaian->predikat_code ?? '—' }}</dd>
                </div>
            </dl>
            <div class="mt-4 grid gap-4 text-sm md:grid-cols-2">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-text-secondary">Catatan Penilaian Akhir</p>
                    <p class="mt-1 whitespace-pre-line">{{ $penilaian->final_notes ?? '—' }}</p>
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-text-secondary">Ringkasan Tindak Lanjut</p>
                    <p class="mt-1 whitespace-pre-line">{{ $penilaian->follow_up_summary ?? '—' }}</p>
                </div>
            </div>
            <p class="mt-4 flex items-center gap-1.5 text-xs text-text-secondary"><x-heroicon-o-lock-closed class="h-4 w-4" /> Terkunci. Perubahan hanya melalui mekanisme revisi oleh petugas berwenang.</p>
        @elseif (! $editable)
            <x-ui.empty-state title="Penilaian belum dapat dimulai" description="Selesaikan seluruh periode penempatan dan lembar pemantauannya terlebih dahulu." icon="heroicon-o-lock-closed" />
        @else
            <div class="space-y-5">
                <div>
                    <x-ui.select label="Metode Penilaian" wire:model.live="method" required :disabled="! $canDraft" :error="$errors->first('method')">
                        @foreach ($methods as $option)
                            <option value="{{ $option->value }}">{{ $option->label() }}</option>
                        @endforeach
                    </x-ui.select>
                    <p class="mt-1 text-xs text-text-secondary">{{ $selectedMethod->description() }}</p>
                </div>

                @if ($selectedMethod->usesScore() || $selectedMethod->usesPredicate())
                    <div class="grid gap-4 md:grid-cols-2">
                        @if ($selectedMethod->usesScore())
                            <x-ui.input type="number" step="0.01" :min="$scoreMin" :max="$scoreMax" label="Nilai Akhir" wire:model.live.debounce.500ms="final_score"
                                :required="$selectedMethod->requiresScore()" :disabled="! $canDraft"
                                :hint="$selectedMethod->requiresScore() ? 'Wajib, rentang '.$scoreMin.'–'.$scoreMax.'.' : 'Opsional, rentang '.$scoreMin.'–'.$scoreMax.'.'"
                                :error="$errors->first('final_score')" />
                        @endif
                        @if ($selectedMethod === \App\Support\Enums\MagangAssessmentMethod::Numeric && $rangesConfigured)
                            <div>
                                <p class="ds-label">Predikat (otomatis)</p>
                                <div class="mt-1 flex h-10 items-center rounded-[var(--radius-md)] border border-dashed border-border px-3 text-sm dark:border-slate-700">
                                    @if ($previewPredicate)
                                        <span class="font-semibold text-primary">{{ $previewPredicate->code }}</span>
                                        <span class="ml-2 text-text-secondary">rentang {{ $previewPredicate->rangeLabel() }}</span>
                                    @else
                                        <span class="text-text-secondary">{{ $final_score ? 'Tidak ada rentang yang mencakup nilai ini' : 'Isi nilai akhir' }}</span>
                                    @endif
                                </div>
                                <p class="mt-1 text-xs text-text-secondary">Ditentukan dari rentang nilai di Master Predikat.</p>
                            </div>
                        @elseif ($selectedMethod->usesPredicate())
                            <div>
                                <x-ui.select label="Predikat" wire:model.live="predikat_id" :required="$selectedMethod->requiresPredicate()" :disabled="! $canDraft" :error="$errors->first('predikat_id')">
                                    <option value="">{{ $selectedMethod === \App\Support\Enums\MagangAssessmentMethod::Manual && $rangesConfigured ? 'Otomatis dari nilai (bila ada)' : '— Pilih predikat —' }}</option>
                                    @foreach ($predicates as $predicate)
                                        <option value="{{ $predicate->id }}">{{ $predicate->label() }}{{ $predicate->hasRange() ? ' ('.$predicate->rangeLabel().')' : '' }}</option>
                                    @endforeach
                                </x-ui.select>
                                <p class="mt-1 text-xs text-text-secondary">
                                    {{ $rangesConfigured ? 'Rentang predikat sudah dikonfigurasi di Master Predikat.' : 'Rentang predikat belum ditetapkan; predikat dipilih manual.' }}
                                    @if ($selectedMethod === \App\Support\Enums\MagangAssessmentMethod::Manual && $previewPredicate)
                                        Predikat tersimpan: <strong>{{ $previewPredicate->code }}</strong>.
                                    @endif
                                </p>
                            </div>
                        @endif
                    </div>
                @endif

                <x-ui.textarea label="Catatan Penilaian Akhir" wire:model.live.debounce.500ms="final_notes" rows="4" :required="$requireNotes" :disabled="! $canDraft"
                    placeholder="Kesimpulan keseluruhan pelaksanaan magang, contoh: Peserta menunjukkan kedisiplinan dan komunikasi yang baik selama pelaksanaan magang."
                    hint="Berbeda dengan Catatan Hasil Monitoring (per kegiatan/periode): catatan ini adalah kesimpulan keseluruhan dari petugas."
                    :error="$errors->first('final_notes')" />

                <div>
                    <div class="mb-1 flex items-center justify-between gap-2">
                        <span class="ds-label mb-0">Ringkasan Tindak Lanjut</span>
                        @if ($canDraft)
                            <button type="button" class="text-xs font-medium text-primary hover:underline" wire:click="fillFollowUpSummary">Isi ulang dari rekap periode</button>
                        @endif
                    </div>
                    <x-ui.textarea wire:model="follow_up_summary" rows="4" :disabled="! $canDraft" aria-label="Ringkasan Tindak Lanjut" :error="$errors->first('follow_up_summary')" />
                </div>

                @if ($finalizeIssues !== [])
                    <x-ui.alert type="warning" title="Belum dapat difinalisasi">
                        <ul class="list-disc space-y-0.5 pl-4">
                            @foreach ($finalizeIssues as $issue)
                                <li>{{ $issue }}</li>
                            @endforeach
                        </ul>
                    </x-ui.alert>
                @endif

                @if ($canDraft || $canFinalize)
                    <div class="flex flex-wrap items-center justify-end gap-2 border-t border-border pt-4 dark:border-slate-800">
                        @if ($canDraft)
                            <x-ui.button variant="outline" icon="heroicon-o-document-check" wire:click="saveDraft" wireTarget="saveDraft">Simpan Draft</x-ui.button>
                        @endif
                        @if ($canFinalize)
                            <x-ui.button icon="heroicon-o-lock-closed" wire:click="openFinalize">Finalisasi Penilaian</x-ui.button>
                        @endif
                    </div>
                @else
                    <p class="text-sm text-text-secondary">Anda hanya dapat melihat penilaian ini.</p>
                @endif
            </div>
        @endif
    </x-ui.card>

    {{-- RIWAYAT --}}
    <x-ui.card title="Riwayat Aktivitas">
        @if ($histories->isEmpty())
            <p class="text-sm text-text-secondary">Belum ada aktivitas penilaian akhir.</p>
        @else
            <ol class="relative space-y-5 border-l border-border pl-6 dark:border-slate-700">
                @foreach ($histories as $history)
                    <li class="relative" wire:key="hist-{{ $history->id }}">
                        <span @class([
                            'absolute -left-[1.95rem] top-0.5 flex h-4 w-4 items-center justify-center rounded-full border-2 bg-white dark:bg-slate-900',
                            'border-success' => $history->event->timelineStatus() === 'completed',
                            'border-primary' => $history->event->timelineStatus() === 'current',
                            'border-border dark:border-slate-600' => $history->event->timelineStatus() === 'default',
                        ])></span>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="text-sm font-semibold">{{ $history->event->label() }}</p>
                            <time class="text-xs text-text-secondary">{{ $history->occurred_at?->translatedFormat('d M Y H:i') }}</time>
                        </div>
                        @if ($history->subject)
                            <p class="text-sm">{{ $history->subject }}</p>
                        @endif
                        @if ($history->changes)
                            <ul class="mt-1 space-y-0.5 text-xs text-text-secondary">
                                @foreach ($history->changes as $field => $change)
                                    <li>
                                        <span class="font-medium text-text-primary dark:text-slate-200">{{ $field }}:</span>
                                        <span class="line-through">{{ \Illuminate\Support\Str::limit((string) ($change['from'] ?? '—'), 80) }}</span> → {{ \Illuminate\Support\Str::limit((string) ($change['to'] ?? '—'), 80) }}
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                        @if ($history->notes)
                            <p class="mt-1 text-xs text-text-secondary">{{ $history->notes }}</p>
                        @endif
                        <p class="mt-0.5 text-xs text-text-secondary">Oleh: {{ $history->actor?->name ?? 'Sistem' }}</p>
                    </li>
                @endforeach
            </ol>
        @endif
    </x-ui.card>

    {{-- Drawer detail monitoring --}}
    <x-master-data.form-drawer title="Detail Monitoring" width="42rem">
        <div class="space-y-4">
            <div class="flex flex-wrap gap-1.5" role="tablist" aria-label="Filter periode">
                <button type="button" wire:click="$set('detailPeriod', '')" @class([
                    'rounded-full border px-3 py-1 text-sm transition',
                    'border-primary bg-primary text-white' => $detailPeriod === '',
                    'border-border text-text-secondary hover:border-primary dark:border-slate-700' => $detailPeriod !== '',
                ])>Semua periode</button>
                @foreach ($validPeriods as $period)
                    <button type="button" wire:click="$set('detailPeriod', '{{ $period['key'] }}')" wire:key="tab-{{ $period['key'] }}" @class([
                        'rounded-full border px-3 py-1 text-sm transition',
                        'border-primary bg-primary text-white' => $detailPeriod === $period['key'],
                        'border-border text-text-secondary hover:border-primary dark:border-slate-700' => $detailPeriod !== $period['key'],
                    ])>{{ $period['penempatan']->periodLabel() }} ({{ $period['entries_count'] }})</button>
                @endforeach
            </div>

            @if ($showForm)
                @foreach ($validPeriods as $period)
                    @continue($detailPeriod !== '' && $detailPeriod !== $period['key'])
                    @php $p = $period['penempatan']; $definitions = $period['lembar']?->aspectDefinitions() ?? collect(); @endphp
                    <section wire:key="detail-{{ $period['key'] }}">
                        <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-text-secondary">{{ $p->periodLabel() }} · {{ $p->dateRange() }} · {{ $p->ruangan?->name ?? '—' }}</p>
                        @forelse ($period['entries'] as $entry)
                            @php $byCode = $entry->valuesByCode(); @endphp
                            <article class="mb-3 rounded-[var(--radius-lg)] border border-border p-4 text-sm dark:border-slate-800" wire:key="detail-entry-{{ $entry->id }}">
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <div>
                                        <p class="font-semibold">{{ $entry->monitoring_date->translatedFormat('l, d F Y') }}</p>
                                        <p class="text-xs text-text-secondary">{{ $p->periodLabel() }} · Ruangan {{ $p->ruangan?->name ?? '—' }} · CI {{ $entry->ci?->name ?? '—' }}</p>
                                    </div>
                                    @if ($entry->needs_follow_up)
                                        <x-ui.badge size="sm" variant="danger">Perlu Tindak Lanjut</x-ui.badge>
                                    @endif
                                </div>
                                <dl class="mt-3 grid gap-x-4 gap-y-1.5 sm:grid-cols-2">
                                    @foreach ($definitions as $aspect)
                                        @php $nilai = $byCode->get($aspect['code']); $value = $nilai?->value; @endphp
                                        <div class="flex items-start justify-between gap-2">
                                            <dt class="text-text-secondary">{{ $aspect['name'] }}</dt>
                                            <dd class="text-right">
                                                @if ($aspect['type'] === $note)
                                                    <span>{{ $value ?? '—' }}</span>
                                                @else
                                                    <span @class([
                                                        'font-semibold',
                                                        'text-green-700 dark:text-green-300' => $aspect['type'] === $yesNo && $value === 'yes',
                                                        'text-red-700 dark:text-red-300' => $aspect['type'] === $yesNo && $value === 'no',
                                                        'text-text-secondary' => blank($value),
                                                    ])>{{ $aspect['type']->displayValue($value) }}</span>
                                                @endif
                                                @if ($nilai?->notes)<span class="block text-xs text-text-secondary">{{ $nilai->notes }}</span>@endif
                                            </dd>
                                        </div>
                                    @endforeach
                                </dl>
                                <div class="mt-3 space-y-2">
                                    <div>
                                        <p class="text-xs font-semibold uppercase tracking-wide text-text-secondary">Catatan</p>
                                        <p class="whitespace-pre-line">{{ $entry->result_notes ?? '—' }}</p>
                                    </div>
                                    <div @class(['rounded-[var(--radius-md)] px-3 py-2', 'bg-red-50 dark:bg-red-950/30' => $entry->needs_follow_up, 'bg-slate-50 dark:bg-slate-900' => ! $entry->needs_follow_up])>
                                        <p class="text-xs font-semibold uppercase tracking-wide text-text-secondary">Tindak Lanjut</p>
                                        <p class="whitespace-pre-line">{{ $entry->follow_up ?? '—' }}</p>
                                    </div>
                                </div>
                            </article>
                        @empty
                            <p class="mb-3 text-sm text-text-secondary">Belum ada monitoring pada periode ini.</p>
                        @endforelse
                    </section>
                @endforeach
            @endif
        </div>
        <x-slot:footer>
            <div class="flex justify-end">
                <x-ui.button variant="ghost" wire:click="closePanels">Tutup</x-ui.button>
            </div>
        </x-slot:footer>
    </x-master-data.form-drawer>

    {{-- Modal finalisasi --}}
    @if ($canFinalize)
    <div x-data="{ open: @entangle('showFinalize') }" x-cloak wire:key="modal-finalize">
        <template x-teleport="body">
            <div x-show="open" x-transition.opacity class="fixed inset-0 z-[var(--ds-z-modal)] flex items-end justify-center p-4 sm:items-center" role="dialog" aria-modal="true">
                <div class="ds-overlay" @click="$wire.closePanels()"></div>
                <div class="relative z-20 w-full max-w-lg" @click.stop>
                    <div class="ds-card overflow-hidden shadow-elevated">
                        <div class="border-b border-border/80 px-5 py-4 dark:border-slate-800">
                            <h2 class="text-lg font-semibold">Finalisasi Penilaian Akhir</h2>
                            <p class="text-sm text-text-secondary">{{ $peserta->full_name }} · {{ $peserta->registration_number }}</p>
                        </div>
                        <div class="space-y-4 px-5 py-4 text-sm">
                            <dl class="grid grid-cols-3 gap-3 text-center">
                                <div class="rounded-[var(--radius-md)] bg-slate-50 p-2 dark:bg-slate-900"><dt class="text-xs text-text-secondary">Periode</dt><dd class="text-lg font-semibold">{{ $recap['totals']['periods'] }}</dd></div>
                                <div class="rounded-[var(--radius-md)] bg-slate-50 p-2 dark:bg-slate-900"><dt class="text-xs text-text-secondary">Monitoring</dt><dd class="text-lg font-semibold">{{ $recap['totals']['monitoring'] }}</dd></div>
                                <div class="rounded-[var(--radius-md)] bg-slate-50 p-2 dark:bg-slate-900"><dt class="text-xs text-text-secondary">Hasil</dt><dd class="text-lg font-semibold">{{ $previewPredicate?->code ?? ($final_score !== null && $final_score !== '' && $selectedMethod->usesScore() ? $final_score : ($selectedMethod->usesScore() ? '—' : 'Kualitatif')) }}</dd></div>
                            </dl>
                            <p class="text-text-secondary">Metode: <strong class="text-text-primary dark:text-white">{{ $selectedMethod->label() }}</strong></p>
                            @php $blocking = $errors->has('finalize') ? $errors->get('finalize') : $finalizeIssues; @endphp
                            @if ($blocking !== [])
                                <x-ui.alert type="danger" title="Belum dapat difinalisasi">
                                    <ul class="list-disc space-y-0.5 pl-4">
                                        @foreach ($blocking as $issue)
                                            <li>{{ $issue }}</li>
                                        @endforeach
                                    </ul>
                                </x-ui.alert>
                            @else
                                <x-ui.alert type="warning">Setelah difinalisasi, penilaian akhir terkunci dan tidak dapat diubah. Koreksi hanya melalui mekanisme revisi oleh petugas berwenang.</x-ui.alert>
                            @endif
                        </div>
                        <div class="flex justify-end gap-2 border-t border-border/80 px-5 py-4 dark:border-slate-800">
                            <x-ui.button variant="ghost" wire:click="closePanels">Kembali</x-ui.button>
                            <x-ui.button icon="heroicon-o-lock-closed" wire:click="finalize" wireTarget="finalize" :disabled="$finalizeIssues !== []">Finalisasi &amp; Kunci</x-ui.button>
                        </div>
                    </div>
                </div>
            </div>
        </template>
    </div>
    @endif

    {{-- Modal revisi --}}
    @if ($canRevise)
    <div x-data="{ open: @entangle('showRevision') }" x-cloak wire:key="modal-revision">
        <template x-teleport="body">
            <div x-show="open" x-transition.opacity class="fixed inset-0 z-[var(--ds-z-modal)] flex items-end justify-center p-4 sm:items-center" role="dialog" aria-modal="true">
                <div class="ds-overlay" @click="$wire.closePanels()"></div>
                <div class="relative z-20 w-full max-w-lg" @click.stop>
                    <div class="ds-card overflow-hidden shadow-elevated">
                        <div class="border-b border-border/80 px-5 py-4 dark:border-slate-800">
                            <h2 class="text-lg font-semibold">Ajukan Revisi Penilaian Akhir</h2>
                            <p class="text-sm text-text-secondary">Hasil saat ini: {{ $penilaian?->resultLabel() ?? '—' }}</p>
                        </div>
                        <div class="space-y-4 px-5 py-4 text-sm">
                            <x-ui.alert type="warning">Penilaian akan kembali berstatus Dalam Proses agar dapat dikoreksi lalu difinalisasi ulang. Hasil sebelumnya dan alasan revisi tercatat pada riwayat.</x-ui.alert>
                            <x-ui.textarea label="Alasan Revisi" wire:model="revision_reason" rows="3" required placeholder="Jelaskan alasan koreksi penilaian akhir." :error="$errors->first('reason')" />
                        </div>
                        <div class="flex justify-end gap-2 border-t border-border/80 px-5 py-4 dark:border-slate-800">
                            <x-ui.button variant="ghost" wire:click="closePanels">Batal</x-ui.button>
                            <x-ui.button variant="secondary" icon="heroicon-o-arrow-uturn-left" wire:click="submitRevision" wireTarget="submitRevision">Buka Revisi</x-ui.button>
                        </div>
                    </div>
                </div>
            </div>
        </template>
    </div>
    @endif
</div>
