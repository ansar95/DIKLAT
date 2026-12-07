<div>
    <x-layout.page-header
        :title="$peserta->full_name"
        description="Penempatan periode magang, ruangan, dan Clinical Instructor (CI)."
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Magang'],
            ['label' => 'Penempatan', 'url' => route('magang.penempatan.index')],
            ['label' => $peserta->registration_number],
        ]"
    >
        <x-slot:actions>
            <x-ui.button variant="ghost" icon="heroicon-o-arrow-left" :href="route('magang.penempatan.index')" wire:navigate>Kembali</x-ui.button>
            @if ($canCreate)
                <x-ui.button variant="outline" icon="heroicon-o-calendar" wire:click="openInternship">Atur Masa Magang</x-ui.button>
                <x-ui.button icon="heroicon-o-plus" wire:click="openCreate" :disabled="$eligibilityReason !== null">Tambah Periode</x-ui.button>
            @endif
        </x-slot:actions>
    </x-layout.page-header>

    @php
        $cardTone = fn (\App\Support\Enums\MagangPenempatanStatus $status) => match ($status) {
            \App\Support\Enums\MagangPenempatanStatus::Active => 'border-green-300 bg-green-50/70 ring-1 ring-green-200 dark:border-green-800 dark:bg-green-950/30 dark:ring-green-900',
            \App\Support\Enums\MagangPenempatanStatus::Scheduled => 'border-sky-200 bg-white dark:border-sky-900 dark:bg-slate-900',
            \App\Support\Enums\MagangPenempatanStatus::Completed => 'border-border bg-slate-50 dark:border-slate-800 dark:bg-slate-900/60',
            \App\Support\Enums\MagangPenempatanStatus::Cancelled => 'border-dashed border-red-200 bg-red-50/40 opacity-75 dark:border-red-900 dark:bg-red-950/20',
        };
    @endphp

    @if ($eligibilityReason)
        <x-ui.alert type="warning" title="Peserta belum dapat ditempatkan" class="mb-6">
            {{ $eligibilityReason }}
        </x-ui.alert>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6">
            <x-ui.card title="Data Mahasiswa">
                <dl class="space-y-3 text-sm">
                    @foreach ([
                        'Nomor Registrasi' => $peserta->registration_number,
                        'Nama' => $peserta->full_name,
                        'Institusi' => $peserta->suratMasuk?->campus?->name ?? '—',
                        'Program Studi' => $peserta->studyProgram?->name ?? '—',
                        'Jenjang' => $peserta->educationLevel?->name ?? '—',
                    ] as $label => $value)
                        <div class="flex justify-between gap-4">
                            <dt class="text-text-secondary">{{ $label }}</dt>
                            <dd class="text-right font-medium">{{ $value }}</dd>
                        </div>
                    @endforeach
                    <div class="flex justify-between gap-4">
                        <dt class="text-text-secondary">Tanggal Mulai Magang</dt>
                        <dd class="text-right font-medium">{{ $peserta->internship_start_date?->translatedFormat('d F Y') ?? '—' }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-text-secondary">Tanggal Selesai Magang</dt>
                        <dd class="text-right font-medium">{{ $peserta->internship_end_date?->translatedFormat('d F Y') ?? '—' }}</dd>
                    </div>
                </dl>
                @unless ($peserta->hasInternshipPeriod())
                    <p class="mt-3 rounded-[var(--radius-md)] bg-amber-50 px-3 py-2 text-xs text-amber-800 dark:bg-amber-950/40 dark:text-amber-200">Masa magang belum ditentukan. Atur masa magang sebelum menambahkan periode penempatan.</p>
                @endunless
                <div class="mt-4 border-t border-border pt-3 text-sm dark:border-slate-800">
                    <a href="{{ route('magang.peserta.show', $peserta) }}" class="font-medium text-primary hover:underline" wire:navigate>Lihat profil peserta lengkap →</a>
                </div>
            </x-ui.card>

            <x-ui.card title="Penempatan Saat Ini">
                @if ($current)
                    <div class="space-y-3 text-sm">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-semibold">{{ $current->periodLabel() }}</span>
                            <x-ui.badge variant="success">Aktif</x-ui.badge>
                        </div>
                        <div>
                            <p class="text-xs uppercase tracking-wide text-text-secondary">Ruangan</p>
                            <p class="font-medium">{{ $current->ruangan?->name ?? '—' }}</p>
                        </div>
                        <div>
                            <p class="text-xs uppercase tracking-wide text-text-secondary">Clinical Instructor (CI)</p>
                            <p class="font-medium">{{ $current->ci?->name ?? '—' }}</p>
                            @if ($current->ci?->position)
                                <p class="text-xs text-text-secondary">{{ $current->ci->position }}</p>
                            @endif
                        </div>
                        <div>
                            <p class="text-xs uppercase tracking-wide text-text-secondary">Periode</p>
                            <p class="font-medium">{{ $current->dateRange() }}</p>
                            <p class="text-xs text-text-secondary">{{ $current->durationDays() }} hari · {{ $current->end_date->isToday() ? 'berakhir hari ini' : 'sisa '.((int) now()->startOfDay()->diffInDays($current->end_date)).' hari' }}</p>
                        </div>
                    </div>
                @else
                    <x-ui.empty-state title="Belum ada penempatan aktif." description="{{ $next ? 'Periode berikutnya dimulai '.$next->start_date->translatedFormat('d F Y').' di '.($next->ruangan?->name ?? '—').'.' : 'Tidak ada periode yang berjalan hari ini.' }}" icon="heroicon-o-map-pin" />
                @endif
            </x-ui.card>
        </div>

        <div class="space-y-6 lg:col-span-2">
            <x-ui.card title="Timeline Penempatan">
                <x-slot:actions>
                    <x-ui.badge :variant="$summary['color']">{{ $summary['label'] }} · {{ $summary['valid_count'] }} periode</x-ui.badge>
                </x-slot:actions>

                @if ($placements->isEmpty())
                    <x-ui.empty-state title="Belum ada periode penempatan" description="Tambahkan periode pertama untuk menentukan ruangan dan CI peserta." icon="heroicon-o-calendar-days">
                        @if ($canCreate && ! $eligibilityReason)
                            <x-slot:actions>
                                <x-ui.button size="sm" icon="heroicon-o-plus" wire:click="openCreate">Tambah Periode</x-ui.button>
                            </x-slot:actions>
                        @endif
                    </x-ui.empty-state>
                @else
                    <div class="flex flex-col gap-3 md:flex-row md:flex-wrap md:items-stretch">
                        @foreach ($placements as $item)
                            @php $state = $item->effectiveStatus(); @endphp
                            @if (! $loop->first)
                                <div class="flex items-center justify-center text-text-secondary" aria-hidden="true">
                                    <x-heroicon-o-arrow-down class="h-5 w-5 md:hidden" />
                                    <x-heroicon-o-arrow-right class="hidden h-5 w-5 md:block" />
                                </div>
                            @endif
                            <div class="flex w-full flex-col rounded-[var(--radius-lg)] border p-4 text-sm md:w-[15.5rem] {{ $cardTone($state) }}" wire:key="periode-{{ $item->id }}">
                                <div class="flex items-start justify-between gap-2">
                                    <p @class(['font-semibold', 'line-through' => $item->isCancelled()])>{{ $item->periodLabel() }}</p>
                                    <x-ui.badge size="sm" :variant="$state->color()">{{ $state->label() }}</x-ui.badge>
                                </div>
                                <p class="mt-1 font-medium">{{ $item->dateRange() }}</p>
                                <p class="text-xs text-text-secondary">{{ $item->durationDays() }} hari</p>
                                <div class="mt-3 space-y-1.5">
                                    <p class="flex items-start gap-1.5"><x-heroicon-o-building-office-2 class="mt-0.5 h-4 w-4 shrink-0 text-text-secondary" /><span>{{ $item->ruangan?->name ?? '—' }}@if ($item->ruangan && ! $item->ruangan->is_active) <span class="text-xs text-text-secondary">(nonaktif)</span>@endif</span></p>
                                    <p class="flex items-start gap-1.5"><x-heroicon-o-user-circle class="mt-0.5 h-4 w-4 shrink-0 text-text-secondary" /><span>{{ $item->ci?->name ?? '—' }}@if ($item->ci && ! $item->ci->is_active) <span class="text-xs text-text-secondary">(nonaktif)</span>@endif</span></p>
                                </div>
                                @if ($item->notes)
                                    <p class="mt-2 text-xs text-text-secondary">Catatan: {{ \Illuminate\Support\Str::limit($item->notes, 120) }}</p>
                                @endif
                                @if ($item->isCancelled())
                                    <p class="mt-2 text-xs text-red-700 dark:text-red-300">Dibatalkan {{ $item->cancelled_at?->translatedFormat('d M Y H:i') }} oleh {{ $item->canceller?->name ?? 'Sistem' }}: {{ $item->cancellation_reason }}</p>
                                @endif
                                @php $lembar = $item->lembarPemantauan; @endphp
                                @if ($lembar || ! $item->isCancelled())
                                    <div class="mt-3 rounded-[var(--radius-md)] border border-border/70 bg-white/70 px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-900/60">
                                        <p class="font-semibold text-text-primary dark:text-slate-100">Lembar Pemantauan</p>
                                        <p @class(['mt-0.5', 'text-green-700 dark:text-green-300' => $lembar, 'text-text-secondary' => ! $lembar])>{{ $lembar ? '✓ Sudah dibuat' : 'Belum dibuat' }}</p>
                                        <p class="text-text-secondary">Monitoring: <span class="font-medium text-text-primary dark:text-slate-100">{{ $lembar?->entries_count ?? 0 }} kali</span></p>
                                        <p class="mt-1 flex items-center gap-1.5 text-text-secondary">Status:
                                            <x-ui.badge size="sm" :variant="($lembar?->status ?? \App\Support\Enums\MagangPemantauanStatus::NotAssessed)->color()">{{ ($lembar?->status ?? \App\Support\Enums\MagangPemantauanStatus::NotAssessed)->label() }}</x-ui.badge>
                                        </p>
                                        @if (auth()->user()->can('view', [\App\Models\Magang\MagangLembarPemantauan::class, $item]))
                                            <a href="{{ route('magang.pemantauan.show', $item) }}" class="mt-1 inline-block font-medium text-primary hover:underline" wire:navigate>Buka lembar →</a>
                                        @endif
                                    </div>
                                @endif
                                <div class="mt-auto flex flex-wrap gap-2 pt-3">
                                    @if ($item->isEditable() && auth()->user()->can('update', $item))
                                        <x-ui.button size="sm" variant="outline" icon="heroicon-o-pencil-square" wire:click="openEdit('{{ $item->id }}')">Ubah</x-ui.button>
                                    @endif
                                    @if ($item->isCancellable() && auth()->user()->can('cancel', $item))
                                        <x-ui.button size="sm" variant="ghost" icon="heroicon-o-x-circle" class="text-danger" wire:click="openCancel('{{ $item->id }}')">Batalkan</x-ui.button>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>

                    @if ($gaps !== [])
                        <x-ui.alert type="warning" class="mt-4" title="Masa magang belum tercakup seluruhnya">
                            <ul class="list-disc space-y-0.5 pl-4">
                                @foreach ($gaps as $gap)
                                    <li>Masih terdapat jeda periode {{ $gap }}.</li>
                                @endforeach
                            </ul>
                        </x-ui.alert>
                    @endif
                    <p class="mt-3 text-xs text-text-secondary">Periode Terjadwal dapat diubah. Periode Aktif tidak dapat diubah; batalkan dengan alasan lalu buat periode baru. Periode Selesai dan Dibatalkan tetap tersimpan sebagai riwayat.</p>
                @endif
            </x-ui.card>

            <x-ui.card title="Riwayat">
                @if ($histories->isEmpty())
                    <p class="text-sm text-text-secondary">Belum ada aktivitas penempatan.</p>
                @else
                    <ol class="relative space-y-5 border-l border-border pl-6 dark:border-slate-700">
                        @foreach ($histories as $history)
                            <li class="relative" wire:key="hist-{{ $history->id }}">
                                <span @class([
                                    'absolute -left-[1.95rem] top-0.5 flex h-4 w-4 items-center justify-center rounded-full border-2 bg-white dark:bg-slate-900',
                                    'border-success' => $history->event->timelineStatus() === 'completed',
                                    'border-primary' => $history->event->timelineStatus() === 'current',
                                    'border-border dark:border-slate-600' => ! in_array($history->event->timelineStatus(), ['completed', 'current'], true),
                                ])></span>
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <p class="text-sm font-semibold">{{ $history->event->label() }}</p>
                                    <time class="text-xs text-text-secondary">{{ $history->occurred_at?->translatedFormat('d M Y H:i') }}</time>
                                </div>
                                @if ($history->subject)
                                    <p class="text-sm">{{ $history->subject }}</p>
                                @endif
                                @if ($history->changes && $history->event !== \App\Support\Enums\MagangPenempatanEvent::Cancelled)
                                    @php
                                        $isCreation = in_array($history->event, [\App\Support\Enums\MagangPenempatanEvent::Created, \App\Support\Enums\MagangPenempatanEvent::BulkAssigned], true);
                                        $changeLabels = [
                                            'start_date' => 'Tanggal mulai', 'end_date' => 'Tanggal selesai', 'ruangan' => 'Ruangan', 'ci' => 'CI', 'notes' => 'Catatan',
                                            'internship_start_date' => 'Mulai magang', 'internship_end_date' => 'Selesai magang', 'status' => 'Status',
                                        ];
                                    @endphp
                                    <ul class="mt-1 space-y-0.5 text-xs text-text-secondary">
                                        @foreach ($changeLabels as $field => $fieldLabel)
                                            @php $change = $history->changes[$field] ?? null; @endphp
                                            @continue(! $change || (($change['from'] ?? null) === null && ($change['to'] ?? null) === null) || ($isCreation && $field === 'notes'))
                                            <li>
                                                <span class="font-medium text-text-primary dark:text-slate-200">{{ $fieldLabel }}:</span>
                                                @if (($change['from'] ?? null) !== null)
                                                    <span class="line-through">{{ \App\Livewire\Magang\Penempatan\Show::formatChange($field, $change['from']) }}</span> →
                                                @endif
                                                {{ \App\Livewire\Magang\Penempatan\Show::formatChange($field, $change['to'] ?? null) }}
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                                @if ($history->notes)
                                    <p class="mt-1 text-xs text-text-secondary">{{ $history->event === \App\Support\Enums\MagangPenempatanEvent::Cancelled ? 'Alasan' : 'Catatan' }}: {{ $history->notes }}</p>
                                @endif
                                <p class="mt-0.5 text-xs text-text-secondary">Oleh: {{ $history->actor?->name ?? 'Sistem' }}</p>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </x-ui.card>
        </div>
    </div>

    {{-- Drawer tambah / ubah periode --}}
    <x-master-data.form-drawer :title="$editingId ? 'Ubah '.($editing?->periodLabel() ?? 'Periode') : 'Tambah Periode Penempatan'" width="34rem">
        <div class="space-y-4">
            <div class="rounded-[var(--radius-md)] bg-slate-50 px-3 py-2 text-xs text-text-secondary dark:bg-slate-900">
                Masa magang: <strong class="text-text-primary dark:text-white">{{ $peserta->internshipPeriodLabel() }}</strong>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.input type="date" label="Tanggal Mulai" wire:model.live="start_date" required :error="$errors->first('start_date')"
                    :min="$peserta->internship_start_date?->toDateString()" :max="$peserta->internship_end_date?->toDateString()" />
                <x-ui.input type="date" label="Tanggal Selesai" wire:model.live="end_date" required :error="$errors->first('end_date')"
                    :min="$start_date ?: $peserta->internship_start_date?->toDateString()" :max="$peserta->internship_end_date?->toDateString()" />
            </div>

            @if ($check)
                @if ($check['errors'] !== [])
                    <x-ui.alert type="danger" title="Periode tidak valid">
                        <ul class="list-disc space-y-0.5 pl-4">
                            @foreach ($check['errors'] as $message)
                                <li>{{ $message }}</li>
                            @endforeach
                        </ul>
                    </x-ui.alert>
                @else
                    <x-ui.alert type="success">Tanggal tersedia: {{ \App\Models\Magang\MagangPenempatan::formatRange(\Illuminate\Support\Carbon::parse($start_date), \Illuminate\Support\Carbon::parse($end_date)) }} ({{ \Illuminate\Support\Carbon::parse($start_date)->diffInDays(\Illuminate\Support\Carbon::parse($end_date)) + 1 }} hari).</x-ui.alert>
                    @foreach ($check['warnings'] as $warning)
                        <x-ui.alert type="warning">{{ $warning }}</x-ui.alert>
                    @endforeach
                @endif
            @endif

            <x-ui.select label="Ruangan" wire:model="ruangan_id" required :error="$errors->first('ruangan_id')" hint="Ruangan dari Master Unit / Ruangan. Ruangan nonaktif tidak dapat dipilih.">
                <option value="">Pilih ruangan</option>
                @foreach ($rooms as $room)
                    <option value="{{ $room->id }}">{{ $room->name }}{{ $room->is_active ? '' : ' (nonaktif)' }}</option>
                @endforeach
            </x-ui.select>
            <x-ui.select label="Clinical Instructor (CI)" wire:model="ci_id" required :error="$errors->first('ci_id')" hint="Hanya CI aktif dari Master CI.">
                <option value="">Pilih CI</option>
                @foreach ($instructors as $instructor)
                    <option value="{{ $instructor->id }}">{{ $instructor->optionLabel() }}{{ $instructor->is_active ? '' : ' (nonaktif)' }}</option>
                @endforeach
            </x-ui.select>
            <x-ui.textarea label="Catatan" wire:model="notes" rows="3" placeholder="Opsional, dikirim ke peserta" :error="$errors->first('notes')" />
            @if ($editingId)
                <x-ui.textarea label="Keterangan Perubahan" wire:model="change_note" rows="2" placeholder="Alasan perubahan (dicatat di riwayat dan email)" :error="$errors->first('change_note')" />
            @endif
            @if ($errors->has('peserta'))
                <x-ui.alert type="danger">{{ $errors->first('peserta') }}</x-ui.alert>
            @endif
        </div>

        <x-slot:footer>
            <div class="flex items-center justify-end gap-2">
                <x-ui.button variant="ghost" wire:click="closeForm">Batal</x-ui.button>
                <x-ui.button icon="heroicon-o-check" wire:click="save" wireTarget="save" :disabled="$check && $check['errors'] !== []">{{ $editingId ? 'Simpan Perubahan' : 'Simpan Periode' }}</x-ui.button>
            </div>
        </x-slot:footer>
    </x-master-data.form-drawer>

    {{-- Modal pembatalan --}}
    <div x-data="{ open: @entangle('showCancel') }" x-cloak>
        <template x-teleport="body">
            <div x-show="open" x-transition.opacity class="fixed inset-0 z-[var(--ds-z-modal)] flex items-end justify-center p-4 sm:items-center" role="dialog" aria-modal="true">
                <div class="ds-overlay" @click="$wire.closeCancel()"></div>
                <div class="relative z-20 w-full max-w-lg" @click.stop>
                    <div class="ds-card overflow-hidden shadow-elevated">
                        <div class="border-b border-border/80 px-5 py-4 dark:border-slate-800">
                            <h2 class="text-lg font-semibold">Batalkan {{ $cancelling?->periodLabel() ?? 'Periode' }}</h2>
                            @if ($cancelling)
                                <p class="text-sm text-text-secondary">{{ $cancelling->dateRange() }} · {{ $cancelling->ruangan?->name ?? '—' }} / {{ $cancelling->ci?->name ?? '—' }}</p>
                            @endif
                        </div>
                        <div class="space-y-4 px-5 py-4 text-sm">
                            @if ($cancelling?->effectiveStatus() === \App\Support\Enums\MagangPenempatanStatus::Active)
                                <x-ui.alert type="warning">Periode ini sedang berjalan. Setelah dibatalkan, buat periode baru untuk penempatan pengganti.</x-ui.alert>
                            @endif
                            <x-ui.textarea label="Alasan Pembatalan" wire:model="cancel_reason" rows="3" required placeholder="Contoh: Peserta dipindahkan ke ruangan lain atas permintaan CI." :error="$errors->first('reason')" />
                            <p class="text-xs text-text-secondary">Data periode tetap tersimpan sebagai riwayat dan peserta menerima email pemberitahuan.</p>
                        </div>
                        <div class="flex justify-end gap-2 border-t border-border/80 px-5 py-4 dark:border-slate-800">
                            <x-ui.button variant="ghost" wire:click="closeCancel">Kembali</x-ui.button>
                            <x-ui.button variant="danger" icon="heroicon-o-x-circle" wire:click="cancel" wireTarget="cancel">Batalkan Periode</x-ui.button>
                        </div>
                    </div>
                </div>
            </div>
        </template>
    </div>

    {{-- Modal masa magang --}}
    <div x-data="{ open: @entangle('showInternship') }" x-cloak>
        <template x-teleport="body">
            <div x-show="open" x-transition.opacity class="fixed inset-0 z-[var(--ds-z-modal)] flex items-end justify-center p-4 sm:items-center" role="dialog" aria-modal="true">
                <div class="ds-overlay" @click="$wire.closeInternship()"></div>
                <div class="relative z-20 w-full max-w-lg" @click.stop>
                    <div class="ds-card overflow-hidden shadow-elevated">
                        <div class="border-b border-border/80 px-5 py-4 dark:border-slate-800">
                            <h2 class="text-lg font-semibold">Atur Masa Magang</h2>
                            <p class="text-sm text-text-secondary">Seluruh periode penempatan harus berada di dalam masa magang.</p>
                        </div>
                        <div class="space-y-4 px-5 py-4 text-sm">
                            <div class="grid gap-4 sm:grid-cols-2">
                                <x-ui.input type="date" label="Tanggal Mulai Magang" wire:model="internship_start_date" required :error="$errors->first('internship_start_date')" />
                                <x-ui.input type="date" label="Tanggal Selesai Magang" wire:model="internship_end_date" required :error="$errors->first('internship_end_date')" />
                            </div>
                            <x-ui.textarea label="Catatan" wire:model="internship_note" rows="2" placeholder="Opsional" :error="$errors->first('note')" />
                            @if ($errors->has('peserta_ids'))
                                <x-ui.alert type="danger" title="Masa magang tidak disimpan">
                                    <ul class="list-disc space-y-0.5 pl-4">
                                        @foreach ($errors->get('peserta_ids') as $message)
                                            <li>{{ $message }}</li>
                                        @endforeach
                                    </ul>
                                </x-ui.alert>
                            @endif
                        </div>
                        <div class="flex justify-end gap-2 border-t border-border/80 px-5 py-4 dark:border-slate-800">
                            <x-ui.button variant="ghost" wire:click="closeInternship">Batal</x-ui.button>
                            <x-ui.button icon="heroicon-o-check" wire:click="saveInternship" wireTarget="saveInternship">Simpan Masa Magang</x-ui.button>
                        </div>
                    </div>
                </div>
            </div>
        </template>
    </div>
</div>
