<div>
    <x-layout.page-header
        :title="'Lembar Pemantauan · '.$peserta->full_name"
        :description="$penempatan->periodLabel().' · '.$penempatan->dateRange().' · '.($penempatan->ruangan?->name ?? '—')"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Magang'],
            ['label' => 'Lembar Pemantauan', 'url' => route('magang.pemantauan.index')],
            ['label' => $peserta->registration_number.' · '.$penempatan->periodLabel()],
        ]"
    >
        <x-slot:actions>
            <x-ui.button variant="ghost" icon="heroicon-o-arrow-left" :href="route('magang.pemantauan.index')" wire:navigate>Kembali</x-ui.button>
            @if (! $lembar && $canRecord)
                <x-ui.button variant="outline" icon="heroicon-o-document-plus" wire:click="createSheet" wireTarget="createSheet">Buat Lembar Pemantauan</x-ui.button>
            @endif
            @if ($canRecord)
                <x-ui.button icon="heroicon-o-plus" wire:click="openCreate">Catat Monitoring</x-ui.button>
            @endif
            @if ($canComplete)
                <x-ui.button variant="secondary" icon="heroicon-o-lock-closed" wire:click="openComplete">Selesaikan Pemantauan</x-ui.button>
            @endif
        </x-slot:actions>
    </x-layout.page-header>

    @php
        $sheetStatus = $lembar?->status ?? \App\Support\Enums\MagangPemantauanStatus::NotAssessed;
        $duration = $penempatan->durationDays();
        $periodProgress = $duration > 0 ? round($elapsedDays / $duration * 100) : 0;
        $requiredCount = $aspects->where('required', true)->count();
        $completeEntries = $entries->filter(fn ($entry) => $aspects->where('required', true)->every(fn ($aspect) => filled($entry->valuesByCode()->get($aspect['code'])?->value)))->count();
        $followUps = $entries->where('needs_follow_up', true)->count();
        $yesNo = \App\Support\Enums\MonitoringAssessmentType::YesNo;
    @endphp

    @if ($lockReason)
        <x-ui.alert :type="$lembar?->isCompleted() ? 'success' : 'warning'" class="mb-6" :title="$lembar?->isCompleted() ? 'Pemantauan selesai' : 'Lembar tidak dapat diubah'">
            {{ $lockReason }}
            @if ($lembar?->isCompleted())
                Diselesaikan {{ $lembar->completed_at?->translatedFormat('d F Y H:i') }} oleh {{ $lembar->completer?->name ?? 'Sistem' }}.
            @endif
        </x-ui.alert>
    @endif

    @error('penempatan')
        <x-ui.alert type="danger" class="mb-6">{{ $message }}</x-ui.alert>
    @enderror

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6">
            <x-ui.card title="Data Mahasiswa">
                <dl class="space-y-3 text-sm">
                    @foreach ([
                        'Nomor Registrasi' => $peserta->registration_number,
                        'Nama' => $peserta->full_name,
                        'NIM' => $peserta->nim ?? '—',
                        'Institusi' => $peserta->suratMasuk?->campus?->name ?? '—',
                        'Program Studi' => $peserta->studyProgram?->name ?? '—',
                        'Jurusan' => $peserta->major?->name ?? '—',
                        'Jenjang' => $peserta->educationLevel?->name ?? '—',
                    ] as $label => $value)
                        <div class="flex justify-between gap-4">
                            <dt class="text-text-secondary">{{ $label }}</dt>
                            <dd class="text-right font-medium">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
            </x-ui.card>

            <x-ui.card title="Penempatan" subtitle="Diambil dari data Penempatan dan tidak dapat diubah di sini.">
                <dl class="space-y-3 text-sm">
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-text-secondary">Periode</dt>
                        <dd class="flex items-center gap-2 font-medium">{{ $penempatan->periodLabel() }} <x-ui.badge size="sm" :variant="$placementState->color()">{{ $placementState->label() }}</x-ui.badge></dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-text-secondary">Tanggal Mulai</dt>
                        <dd class="text-right font-medium">{{ $penempatan->start_date->translatedFormat('d F Y') }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-text-secondary">Tanggal Selesai</dt>
                        <dd class="text-right font-medium">{{ $penempatan->end_date->translatedFormat('d F Y') }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-text-secondary">Ruangan</dt>
                        <dd class="text-right font-medium">{{ $penempatan->ruangan?->name ?? '—' }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-text-secondary">Clinical Instructor</dt>
                        <dd class="text-right">
                            <span class="font-medium">{{ $penempatan->ci?->name ?? '—' }}</span>
                            @if ($penempatan->ci?->position)<span class="block text-xs text-text-secondary">{{ $penempatan->ci->position }}</span>@endif
                        </dd>
                    </div>
                </dl>
                @can('viewAny', \App\Models\Magang\MagangPenempatan::class)
                    <div class="mt-4 border-t border-border pt-3 text-sm dark:border-slate-800">
                        <a href="{{ route('magang.penempatan.show', $peserta) }}" class="font-medium text-primary hover:underline" wire:navigate>Lihat seluruh periode penempatan →</a>
                    </div>
                @endcan
            </x-ui.card>

            <x-ui.card title="Aspek Penilaian" :subtitle="$lembar ? 'Snapshot saat lembar dibuat '.$lembar->created_at?->translatedFormat('d M Y') : 'Aspek aktif yang akan disalin saat lembar dibuat.'">
                @if ($aspects->isEmpty())
                    <p class="text-sm text-text-secondary">Belum ada aspek pemantauan aktif.</p>
                @else
                    <ol class="space-y-2 text-sm">
                        @foreach ($aspects as $aspect)
                            <li class="flex items-start justify-between gap-3" wire:key="aspek-{{ $aspect['code'] }}">
                                <span>
                                    <span class="font-medium">{{ $aspect['name'] }}</span>
                                    <span class="block text-xs text-text-secondary">{{ $aspect['type']->label() }}@if ($aspect['type'] === \App\Support\Enums\MonitoringAssessmentType::Numeric) ({{ $aspect['min'] }}–{{ $aspect['max'] }})@endif</span>
                                </span>
                                @if ($aspect['required'])<x-ui.badge size="sm" variant="primary">Wajib</x-ui.badge>@else<span class="text-xs text-text-secondary">Opsional</span>@endif
                            </li>
                        @endforeach
                    </ol>
                @endif
            </x-ui.card>
        </div>

        <div class="space-y-6 lg:col-span-2">
            <x-ui.card title="Ringkasan Pemantauan">
                <x-slot:actions>
                    <x-ui.badge :variant="$sheetStatus->color()">{{ $sheetStatus->label() }}</x-ui.badge>
                </x-slot:actions>
                <div class="grid gap-4 sm:grid-cols-3">
                    <div class="rounded-[var(--radius-md)] bg-slate-50 p-3 dark:bg-slate-900">
                        <p class="text-xs uppercase tracking-wide text-text-secondary">Jumlah Monitoring</p>
                        <p class="mt-1 text-2xl font-semibold">{{ $entries->count() }}</p>
                    </div>
                    <div class="rounded-[var(--radius-md)] bg-slate-50 p-3 dark:bg-slate-900">
                        <p class="text-xs uppercase tracking-wide text-text-secondary">Lengkap (aspek wajib)</p>
                        <p class="mt-1 text-2xl font-semibold">{{ $completeEntries }}<span class="text-sm font-normal text-text-secondary"> / {{ $entries->count() }}</span></p>
                    </div>
                    <div @class(['rounded-[var(--radius-md)] p-3', 'bg-red-50 dark:bg-red-950/30' => $followUps > 0, 'bg-slate-50 dark:bg-slate-900' => $followUps === 0])>
                        <p class="text-xs uppercase tracking-wide text-text-secondary">Perlu Tindak Lanjut</p>
                        <p @class(['mt-1 text-2xl font-semibold', 'text-danger' => $followUps > 0])>{{ $followUps }}</p>
                    </div>
                </div>
                <x-ui.progress-bar class="mt-4" :value="$periodProgress" :label="'Hari ke-'.$elapsedDays.' dari '.$duration.' hari periode'" show-value :tone="$periodProgress >= 100 ? 'success' : 'primary'" />
                @if ($issues !== [] && $entries->isNotEmpty())
                    <x-ui.alert type="warning" class="mt-4" title="Belum dapat diselesaikan">
                        <ul class="list-disc space-y-0.5 pl-4">
                            @foreach ($issues as $issue)
                                <li>{{ $issue }}</li>
                            @endforeach
                        </ul>
                    </x-ui.alert>
                @endif
            </x-ui.card>

            <x-ui.card title="Timeline Monitoring">
                @if ($entries->isEmpty())
                    <x-ui.empty-state
                        title="{{ $lembar ? 'Belum ada monitoring' : 'Lembar pemantauan belum dibuat' }}"
                        description="{{ $canRecord ? 'Catat monitoring pertama untuk periode ini. Lembar dibuat otomatis bila belum ada.' : ($lockReason ?? 'Belum ada monitoring yang dicatat.') }}"
                        icon="heroicon-o-clipboard-document-list"
                    >
                        @if ($canRecord)
                            <x-slot:actions>
                                <x-ui.button size="sm" icon="heroicon-o-plus" wire:click="openCreate">Catat Monitoring</x-ui.button>
                            </x-slot:actions>
                        @endif
                    </x-ui.empty-state>
                @else
                    <ol class="relative space-y-6 border-l border-border pl-6 dark:border-slate-700">
                        @foreach ($entries as $entry)
                            @php $byCode = $entry->valuesByCode(); @endphp
                            <li class="relative" wire:key="entry-{{ $entry->id }}">
                                <span @class([
                                    'absolute -left-[1.95rem] top-1 flex h-4 w-4 items-center justify-center rounded-full border-2 bg-white dark:bg-slate-900',
                                    'border-danger' => $entry->needs_follow_up,
                                    'border-success' => ! $entry->needs_follow_up && ! $entry->hasUnmetAspect(),
                                    'border-warning' => ! $entry->needs_follow_up && $entry->hasUnmetAspect(),
                                ])></span>
                                <div class="rounded-[var(--radius-lg)] border border-border p-4 dark:border-slate-800">
                                    <div class="flex flex-wrap items-start justify-between gap-2">
                                        <div>
                                            <p class="font-semibold">{{ $entry->monitoring_date->translatedFormat('l, d F Y') }}</p>
                                            <p class="text-xs text-text-secondary">CI: {{ $entry->ci?->name ?? '—' }} · dicatat {{ $entry->creator?->name ?? 'Sistem' }}{{ $entry->updated_by && $entry->updated_at?->gt($entry->created_at->copy()->addSecond()) ? ' · diperbarui '.$entry->updated_at->translatedFormat('d M Y H:i') : '' }}</p>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            @if ($entry->needs_follow_up)
                                                <x-ui.badge variant="danger">Perlu Tindak Lanjut</x-ui.badge>
                                            @endif
                                            @if ($canEdit)
                                                <x-ui.button size="sm" variant="outline" icon="heroicon-o-pencil-square" wire:click="openEdit('{{ $entry->id }}')">Ubah</x-ui.button>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="mt-3 flex flex-wrap gap-2">
                                        @foreach ($aspects as $aspect)
                                            @php
                                                $nilai = $byCode->get($aspect['code']);
                                                $value = $nilai?->value;
                                                $variant = match (true) {
                                                    blank($value) => 'gray',
                                                    $aspect['type'] === $yesNo && $value === 'yes' => 'success',
                                                    $aspect['type'] === $yesNo && $value === 'no' => 'danger',
                                                    default => 'info',
                                                };
                                            @endphp
                                            @continue($aspect['type'] === \App\Support\Enums\MonitoringAssessmentType::Note)
                                            <x-ui.badge :variant="$variant" title="{{ $nilai?->notes }}">
                                                {{ $aspect['name'] }}: {{ $aspect['type']->displayValue($value) }}@if ($nilai?->notes) *@endif
                                            </x-ui.badge>
                                        @endforeach
                                    </div>
                                    @php
                                        $notes = $entry->nilai->filter(fn ($n) => filled($n->notes) || ($n->assessment_type === \App\Support\Enums\MonitoringAssessmentType::Note && filled($n->value)));
                                    @endphp
                                    @if ($notes->isNotEmpty())
                                        <ul class="mt-2 space-y-0.5 text-xs text-text-secondary">
                                            @foreach ($notes as $n)
                                                <li><span class="font-medium text-text-primary dark:text-slate-200">{{ $n->aspect_name }}:</span> {{ $n->assessment_type === \App\Support\Enums\MonitoringAssessmentType::Note ? $n->value : $n->notes }}</li>
                                            @endforeach
                                        </ul>
                                    @endif
                                    @if ($entry->result_notes)
                                        <div class="mt-3 text-sm">
                                            <p class="text-xs font-semibold uppercase tracking-wide text-text-secondary">Catatan Hasil Monitoring</p>
                                            <p class="mt-0.5 whitespace-pre-line">{{ $entry->result_notes }}</p>
                                        </div>
                                    @endif
                                    @if ($entry->follow_up)
                                        <div @class(['mt-3 rounded-[var(--radius-md)] px-3 py-2 text-sm', 'bg-red-50 dark:bg-red-950/30' => $entry->needs_follow_up, 'bg-slate-50 dark:bg-slate-900' => ! $entry->needs_follow_up])>
                                            <p class="text-xs font-semibold uppercase tracking-wide text-text-secondary">Tindak Lanjut</p>
                                            <p class="mt-0.5 whitespace-pre-line">{{ $entry->follow_up }}</p>
                                        </div>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </x-ui.card>

            <x-ui.card title="Riwayat Aktivitas">
                @if ($histories->isEmpty())
                    <p class="text-sm text-text-secondary">Belum ada aktivitas.</p>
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
        </div>
    </div>

    {{-- Drawer catat / ubah monitoring --}}
    <x-master-data.form-drawer :title="$editingEntry ? 'Ubah Monitoring '.$editingEntry->monitoring_date->translatedFormat('d F Y') : 'Catat Monitoring'" width="40rem">
        <div class="space-y-5">
            <div class="grid gap-2 rounded-[var(--radius-md)] bg-slate-50 px-3 py-2 text-xs text-text-secondary sm:grid-cols-2 dark:bg-slate-900">
                <p>Peserta: <strong class="text-text-primary dark:text-white">{{ $peserta->full_name }}</strong></p>
                <p>{{ $penempatan->periodLabel() }}: <strong class="text-text-primary dark:text-white">{{ $penempatan->dateRange() }}</strong></p>
                <p>Ruangan: <strong class="text-text-primary dark:text-white">{{ $penempatan->ruangan?->name ?? '—' }}</strong></p>
                <p>CI: <strong class="text-text-primary dark:text-white">{{ $penempatan->ci?->name ?? '—' }}</strong></p>
            </div>

            <x-ui.input type="date" label="Tanggal Pemantauan" wire:model="monitoring_date" required
                :min="$penempatan->start_date->toDateString()" :max="$maxDate"
                hint="Harus berada di dalam periode ini dan tidak melebihi hari ini."
                :error="$errors->first('monitoring_date')" />

            <div>
                <p class="mb-2 text-sm font-semibold">Penilaian Aspek</p>
                @error('values')<x-ui.alert type="danger" class="mb-3">{{ $message }}</x-ui.alert>@enderror
                <div class="divide-y divide-border rounded-[var(--radius-lg)] border border-border dark:divide-slate-800 dark:border-slate-800">
                    @foreach ($aspects as $aspect)
                        @php $code = $aspect['code']; $error = $errors->first('values.'.$code); @endphp
                        <div class="px-4 py-3" wire:key="form-aspek-{{ $code }}" x-data="{ note: @js(filled($value_notes[$code] ?? null)) }">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-sm font-medium">{{ $aspect['name'] }}@if ($aspect['required'])<span class="text-danger"> *</span>@endif</p>
                                    @if ($aspect['description'])<p class="text-xs text-text-secondary">{{ $aspect['description'] }}</p>@endif
                                </div>
                                @switch($aspect['type'])
                                    @case(\App\Support\Enums\MonitoringAssessmentType::YesNo)
                                        <div class="inline-flex rounded-[var(--radius-md)] border border-border bg-white p-0.5 dark:border-slate-700 dark:bg-slate-900" role="radiogroup" aria-label="{{ $aspect['name'] }}">
                                            <label class="cursor-pointer">
                                                <input type="radio" class="peer sr-only" value="yes" wire:model="values.{{ $code }}" name="aspek-{{ $code }}">
                                                <span class="block rounded-[calc(var(--radius-md)-2px)] px-4 py-1.5 text-sm font-medium text-text-secondary transition peer-checked:bg-success peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-primary/40">Ya</span>
                                            </label>
                                            <label class="cursor-pointer">
                                                <input type="radio" class="peer sr-only" value="no" wire:model="values.{{ $code }}" name="aspek-{{ $code }}">
                                                <span class="block rounded-[calc(var(--radius-md)-2px)] px-4 py-1.5 text-sm font-medium text-text-secondary transition peer-checked:bg-danger peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-primary/40">Tidak</span>
                                            </label>
                                        </div>
                                        @break
                                    @case(\App\Support\Enums\MonitoringAssessmentType::Choice)
                                        <div class="flex flex-wrap gap-1.5" role="radiogroup" aria-label="{{ $aspect['name'] }}">
                                            @foreach ($aspect['options'] as $option)
                                                <label class="cursor-pointer">
                                                    <input type="radio" class="peer sr-only" value="{{ $option }}" wire:model="values.{{ $code }}" name="aspek-{{ $code }}">
                                                    <span class="block rounded-full border border-border px-3 py-1 text-sm text-text-secondary transition peer-checked:border-primary peer-checked:bg-primary peer-checked:text-white dark:border-slate-700">{{ $option }}</span>
                                                </label>
                                            @endforeach
                                        </div>
                                        @break
                                    @case(\App\Support\Enums\MonitoringAssessmentType::Numeric)
                                        <div class="w-32">
                                            <x-ui.input type="number" step="any" :min="$aspect['min']" :max="$aspect['max']" wire:model="values.{{ $code }}" placeholder="{{ $aspect['min'] }}–{{ $aspect['max'] }}" aria-label="{{ $aspect['name'] }}" />
                                        </div>
                                        @break
                                @endswitch
                            </div>
                            @if ($aspect['type'] === \App\Support\Enums\MonitoringAssessmentType::Note)
                                <div class="mt-2"><x-ui.textarea rows="2" wire:model="values.{{ $code }}" placeholder="Tulis catatan..." aria-label="{{ $aspect['name'] }}" /></div>
                            @else
                                <button type="button" class="mt-1 text-xs font-medium text-primary hover:underline" x-show="! note" @click="note = true">+ Catatan aspek</button>
                                <div x-show="note" x-cloak class="mt-2">
                                    <x-ui.input wire:model="value_notes.{{ $code }}" placeholder="Catatan untuk aspek {{ $aspect['name'] }} (opsional)" aria-label="Catatan {{ $aspect['name'] }}" />
                                </div>
                            @endif
                            @if ($error)<p class="ds-error">{{ $error }}</p>@endif
                        </div>
                    @endforeach
                </div>
                <p class="mt-1 text-xs text-text-secondary">Tanda <span class="text-danger">*</span> wajib diisi sebelum lembar diselesaikan. Simpan Draft boleh dengan aspek yang belum lengkap.</p>
            </div>

            <x-ui.textarea label="Catatan Hasil Monitoring" wire:model="result_notes" rows="3" placeholder="Ringkasan pengamatan CI pada tanggal ini." :error="$errors->first('result_notes')" />

            <div class="rounded-[var(--radius-lg)] border border-border p-4 dark:border-slate-800">
                <x-ui.toggle label="Perlu Tindak Lanjut" description="Tandai bila ada hal yang harus ditindaklanjuti oleh peserta/CI/DIKLAT." wire:model.live="needs_follow_up" :checked="$needs_follow_up" />
                <div class="mt-3">
                    <x-ui.textarea label="Tindak Lanjut" wire:model="follow_up" rows="3" :required="$needs_follow_up" placeholder="Rencana tindak lanjut, contoh: pembinaan ulang SOP cuci tangan." :error="$errors->first('follow_up')" />
                </div>
            </div>

            @if ($errors->has('complete'))
                <x-ui.alert type="danger" title="Lembar belum dapat diselesaikan">
                    <ul class="list-disc space-y-0.5 pl-4">
                        @foreach ($errors->get('complete') as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                </x-ui.alert>
            @endif
        </div>

        <x-slot:footer>
            <div class="flex flex-wrap items-center justify-end gap-2">
                <x-ui.button variant="ghost" wire:click="closeForm">Batal</x-ui.button>
                <x-ui.button variant="outline" icon="heroicon-o-document-check" wire:click="saveDraft" wireTarget="saveDraft">{{ $editingEntry ? 'Simpan Perubahan' : 'Simpan Draft' }}</x-ui.button>
                @if ($canComplete || (! $lembar && $canRecord && auth()->user()->hasEffectivePermission('magang_monitoring.complete')))
                    <x-ui.button icon="heroicon-o-lock-closed" wire:click="saveAndComplete" wireTarget="saveAndComplete"
                        wire:confirm="Simpan monitoring ini lalu selesaikan lembar pemantauan? Lembar akan terkunci dan tidak dapat diubah lagi.">Simpan &amp; Selesaikan</x-ui.button>
                @endif
            </div>
        </x-slot:footer>
    </x-master-data.form-drawer>

    {{-- Modal konfirmasi penyelesaian --}}
    <div x-data="{ open: @entangle('showComplete') }" x-cloak>
        <template x-teleport="body">
            <div x-show="open" x-transition.opacity class="fixed inset-0 z-[var(--ds-z-modal)] flex items-end justify-center p-4 sm:items-center" role="dialog" aria-modal="true">
                <div class="ds-overlay" @click="$wire.closeComplete()"></div>
                <div class="relative z-20 w-full max-w-lg" @click.stop>
                    <div class="ds-card overflow-hidden shadow-elevated">
                        <div class="border-b border-border/80 px-5 py-4 dark:border-slate-800">
                            <h2 class="text-lg font-semibold">Selesaikan Pemantauan</h2>
                            <p class="text-sm text-text-secondary">{{ $peserta->full_name }} · {{ $penempatan->periodLabel() }} · {{ $penempatan->dateRange() }}</p>
                        </div>
                        <div class="space-y-4 px-5 py-4 text-sm">
                            <dl class="grid grid-cols-3 gap-3 text-center">
                                <div class="rounded-[var(--radius-md)] bg-slate-50 p-2 dark:bg-slate-900"><dt class="text-xs text-text-secondary">Monitoring</dt><dd class="text-lg font-semibold">{{ $entries->count() }}</dd></div>
                                <div class="rounded-[var(--radius-md)] bg-slate-50 p-2 dark:bg-slate-900"><dt class="text-xs text-text-secondary">Aspek wajib</dt><dd class="text-lg font-semibold">{{ $requiredCount }}</dd></div>
                                <div class="rounded-[var(--radius-md)] bg-slate-50 p-2 dark:bg-slate-900"><dt class="text-xs text-text-secondary">Tindak lanjut</dt><dd class="text-lg font-semibold">{{ $followUps }}</dd></div>
                            </dl>
                            @php $blocking = $errors->has('complete') ? $errors->get('complete') : $issues; @endphp
                            @if ($blocking !== [])
                                <x-ui.alert type="danger" title="Belum dapat diselesaikan">
                                    <ul class="list-disc space-y-0.5 pl-4">
                                        @foreach ($blocking as $issue)
                                            <li>{{ $issue }}</li>
                                        @endforeach
                                    </ul>
                                </x-ui.alert>
                            @else
                                <x-ui.alert type="warning">Setelah diselesaikan, lembar pemantauan periode ini terkunci: monitoring tidak dapat ditambah maupun diubah.</x-ui.alert>
                            @endif
                        </div>
                        <div class="flex justify-end gap-2 border-t border-border/80 px-5 py-4 dark:border-slate-800">
                            <x-ui.button variant="ghost" wire:click="closeComplete">Kembali</x-ui.button>
                            <x-ui.button icon="heroicon-o-lock-closed" wire:click="complete" wireTarget="complete" :disabled="$issues !== []">Selesaikan &amp; Kunci</x-ui.button>
                        </div>
                    </div>
                </div>
            </div>
        </template>
    </div>
</div>
