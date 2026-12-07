<div>
    @php
        $th = 'px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary';
        $status = $record->status;
        $statuses = \App\Support\Enums\MagangSeminarJadwalStatus::class;
        $kehadiran = \App\Support\Enums\MagangKehadiranStatus::class;
        $progress = $stats['total'] > 0 ? (int) round((($stats['present'] + $stats['absent']) / $stats['total']) * 100) : 0;
        $highlights = [
            ['label' => 'Tanggal', 'value' => $record->formattedDate(), 'icon' => 'heroicon-o-calendar'],
            ['label' => 'Waktu', 'value' => $record->timeRange(), 'icon' => 'heroicon-o-clock'],
            ['label' => 'Lokasi', 'value' => $record->location, 'icon' => 'heroicon-o-map-pin'],
            ['label' => 'Jumlah Peserta', 'value' => $stats['total'].' peserta', 'icon' => 'heroicon-o-users'],
        ];
    @endphp

    <x-layout.page-header
        :title="$record->code"
        description="Jadwal seminar magang (opsional) untuk peserta dengan pengajuan disetujui."
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Seminar', 'url' => route('magang.seminar.index', ['tampilan' => 'jadwal'])],
            ['label' => $record->code],
        ]"
    >
        <x-slot:actions>
            <x-ui.button variant="outline" icon="heroicon-o-arrow-left" :href="route('magang.seminar.index', ['tampilan' => 'jadwal'])" wire:navigate>Kembali</x-ui.button>
            @if ($canEdit)
                <x-ui.button variant="outline" icon="heroicon-o-pencil-square" :href="route('magang.seminar.jadwal.edit', $record)" wire:navigate>Ubah Jadwal</x-ui.button>
            @endif
            @if ($canSchedule && $status === $statuses::Draft)
                <x-ui.button icon="heroicon-o-paper-airplane" wire:click="openPublish">Terbitkan Jadwal</x-ui.button>
            @endif
            @if ($canCancel)
                <x-ui.button variant="danger" icon="heroicon-o-no-symbol" wire:click="openCancel">Batalkan</x-ui.button>
            @endif
        </x-slot:actions>
    </x-layout.page-header>

    @error('status')
        <x-ui.alert type="danger" title="Tindakan tidak dapat diproses" class="mb-6">{{ $message }}</x-ui.alert>
    @enderror

    @if ($status === $statuses::Draft)
        <x-ui.alert type="info" title="Jadwal masih Draft" class="mb-6">Peserta belum menerima email. Terbitkan jadwal agar berstatus Terjadwal dan email jadwal dikirim ke seluruh peserta.</x-ui.alert>
    @elseif ($status === $statuses::Scheduled && $record->date->isFuture())
        <x-ui.alert type="info" title="Jadwal terjadwal" class="mb-6">Kehadiran dapat dicatat mulai {{ $record->formattedDate() }}.</x-ui.alert>
    @elseif ($status === $statuses::Scheduled && $stats['pending'] > 0)
        <x-ui.alert type="warning" title="Kehadiran belum lengkap" class="mb-6">{{ $stats['pending'] }} peserta belum memiliki status kehadiran. Lengkapi sebelum menyelesaikan seminar.</x-ui.alert>
    @elseif ($status === $statuses::Scheduled && $stats['total'] > 0)
        <x-ui.alert type="success" title="Kehadiran lengkap" class="mb-6">Seluruh peserta sudah memiliki status kehadiran. Seminar siap diselesaikan.</x-ui.alert>
    @elseif ($status === $statuses::Completed)
        <x-ui.alert type="success" title="Seminar selesai" class="mb-6">
            Diselesaikan oleh {{ $record->completer?->name ?? '-' }} pada {{ $record->completed_at?->translatedFormat('d F Y H:i') }}.
            {{ $stats['present'] }} peserta hadir dan berstatus Selesai (siap Surat Keterangan Selesai).
            @if ($stats['absent'] > 0) {{ $stats['absent'] }} peserta tidak hadir dapat dijadwalkan ulang. @endif
        </x-ui.alert>
    @elseif ($status === $statuses::Cancelled)
        <x-ui.alert type="danger" title="Jadwal dibatalkan" class="mb-6">
            Dibatalkan oleh {{ $record->canceller?->name ?? '-' }} pada {{ $record->cancelled_at?->translatedFormat('d F Y H:i') }}. Alasan: {{ $record->cancellation_reason }}
            <span class="mt-1 block">Peserta pada jadwal ini dapat dijadwalkan ulang ke jadwal lain.</span>
        </x-ui.alert>
    @endif

    <x-ui.card class="mb-6">
        <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-5">
            @foreach ($highlights as $item)
                <div class="flex items-start gap-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary">
                        <x-dynamic-component :component="$item['icon']" class="h-5 w-5" />
                    </div>
                    <div class="min-w-0">
                        <p class="text-xs font-semibold uppercase tracking-wide text-text-secondary">{{ $item['label'] }}</p>
                        <p class="mt-0.5 text-sm font-semibold text-text-primary dark:text-white">{{ $item['value'] }}</p>
                    </div>
                </div>
            @endforeach
            <div class="flex items-start gap-3">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary">
                    <x-heroicon-o-flag class="h-5 w-5" />
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-text-secondary">Status</p>
                    <x-ui.badge class="mt-1" :variant="$status->color()">{{ $status->label() }}</x-ui.badge>
                </div>
            </div>
        </div>
    </x-ui.card>

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="min-w-0 space-y-6 xl:col-span-2">
            <x-ui.card title="Peserta Seminar" :subtitle="$stats['institutions'] > 0 ? $stats['total'].' peserta dari '.$stats['institutions'].' institusi' : 'Hanya peserta dengan pengajuan seminar disetujui yang dapat ditambahkan.'" :padding="false">
                <x-slot:actions>
                    <div class="flex flex-wrap gap-2">
                        @if ($canAttendance && $stats['pending'] > 0)
                            <x-ui.button size="sm" variant="outline" icon="heroicon-o-check-circle" wire:click="markRemainingPresent" wireTarget="markRemainingPresent"
                                wire:confirm="Tandai {{ $stats['pending'] }} peserta yang belum diisi sebagai Hadir?">Tandai Sisa Hadir</x-ui.button>
                        @endif
                        @if ($canSchedule)
                            <x-ui.button size="sm" icon="heroicon-o-plus" wire:click="openAdd">Tambah Peserta</x-ui.button>
                        @endif
                    </div>
                </x-slot:actions>

                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-slate-50 dark:bg-slate-900">
                            <tr>
                                <th class="{{ $th }}">No</th>
                                <th class="{{ $th }}">Peserta</th>
                                <th class="{{ $th }}">Institusi / Prodi</th>
                                <th class="{{ $th }}">Judul Seminar</th>
                                <th class="{{ $th }}">Kehadiran</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-text-secondary">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($participants as $row)
                                @php
                                    $peserta = $row->peserta;
                                    $attendance = $row->attendance();
                                @endphp
                                <tr class="border-t border-border align-top dark:border-slate-800" wire:key="peserta-row-{{ $row->id }}">
                                    <td class="px-4 py-3 text-text-secondary">{{ $loop->iteration }}</td>
                                    <td class="px-4 py-3">
                                        <p class="font-medium">{{ $peserta?->full_name ?? '—' }}</p>
                                        @if ($peserta)
                                            <a href="{{ route('magang.peserta.show', $peserta) }}" class="text-xs font-semibold text-primary hover:underline" wire:navigate>{{ $peserta->registration_number }}</a>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        {{ $peserta?->suratMasuk?->campus?->name ?? '—' }}
                                        <span class="block text-xs text-text-secondary">{{ $peserta?->studyProgram?->name ?? '—' }}</span>
                                    </td>
                                    <td class="max-w-[16rem] px-4 py-3">
                                        @if ($row->pengajuan)
                                            <a href="{{ route('magang.seminar.show', $row->pengajuan_id) }}" class="hover:text-primary hover:underline" wire:navigate>{{ $row->pengajuan->title }}</a>
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        <x-ui.badge :variant="$attendance->color()">{{ $attendance->label() }}</x-ui.badge>
                                        @if ($row->attendedTime())
                                            <span class="mt-1 block text-xs text-text-secondary">Jam {{ str_replace(':', '.', $row->attendedTime()) }}</span>
                                        @endif
                                        @if (filled($row->notes))
                                            <span class="mt-1 block max-w-[14rem] text-xs text-text-secondary">{{ $row->notes }}</span>
                                        @endif
                                        @if ($row->rescheduled_from_id)
                                            <span class="mt-1 block text-xs text-sky-700 dark:text-sky-300">Jadwal ulang</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="flex flex-wrap justify-end gap-1.5">
                                            @if ($canAttendance)
                                                <x-ui.button size="sm" :variant="$attendance === $kehadiran::Present ? 'success' : 'outline'" icon="heroicon-o-check"
                                                    wire:click="quickAttendance('{{ $row->id }}', 'present')" wireTarget="quickAttendance">Hadir</x-ui.button>
                                                <x-ui.button size="sm" :variant="$attendance === $kehadiran::Absent ? 'danger' : 'outline'" icon="heroicon-o-x-mark"
                                                    wire:click="quickAttendance('{{ $row->id }}', 'absent')" wireTarget="quickAttendance">Tidak Hadir</x-ui.button>
                                                <x-ui.button size="sm" variant="ghost" icon="heroicon-o-pencil-square" wire:click="openAttendance('{{ $row->id }}')" title="Jam hadir & catatan">Detail</x-ui.button>
                                            @endif
                                            @if (in_array($row->id, $reschedulable, true))
                                                <x-ui.button size="sm" variant="ghost" icon="heroicon-o-arrow-path" wire:click="openReschedule('{{ $row->id }}')">
                                                    {{ $record->isActive() ? 'Pindahkan' : 'Jadwalkan Ulang' }}
                                                </x-ui.button>
                                            @endif
                                            @if ($canSchedule)
                                                <x-ui.button size="sm" variant="ghost" icon="heroicon-o-user-minus" wire:click="openRemove('{{ $row->id }}')">Keluarkan</x-ui.button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-8">
                                        <x-ui.empty-state title="Belum ada peserta" description="Tambahkan peserta yang pengajuan seminarnya sudah disetujui." icon="heroicon-o-user-group">
                                            @if ($canSchedule)
                                                <x-slot:actions>
                                                    <x-ui.button size="sm" icon="heroicon-o-plus" wire:click="openAdd">Tambah Peserta</x-ui.button>
                                                </x-slot:actions>
                                            @endif
                                        </x-ui.empty-state>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-ui.card>

            @if ($formerParticipants->isNotEmpty())
                <x-ui.card title="Riwayat Peserta" subtitle="Peserta yang dikeluarkan atau dijadwalkan ulang dari jadwal ini. Data tetap tersimpan." :padding="false">
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead class="bg-slate-50 dark:bg-slate-900">
                                <tr>
                                    <th class="{{ $th }}">Peserta</th>
                                    <th class="{{ $th }}">Keterangan</th>
                                    <th class="{{ $th }}">Waktu</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($formerParticipants as $row)
                                    <tr class="border-t border-border align-top dark:border-slate-800" wire:key="former-{{ $row->id }}">
                                        <td class="px-4 py-3">
                                            <p class="font-medium">{{ $row->peserta?->full_name }}</p>
                                            <p class="text-xs text-text-secondary">{{ $row->peserta?->registration_number }} · {{ $row->peserta?->suratMasuk?->campus?->name ?? '-' }}</p>
                                        </td>
                                        <td class="px-4 py-3">
                                            <x-ui.badge size="sm" :variant="$row->removal_type === 'rescheduled' ? 'info' : 'gray'">{{ $row->removalLabel() }}</x-ui.badge>
                                            @if (filled($row->removal_reason))<p class="mt-1 text-xs text-text-secondary">{{ $row->removal_reason }}</p>@endif
                                        </td>
                                        <td class="px-4 py-3 text-xs text-text-secondary">{{ $row->removed_at?->translatedFormat('d M Y H:i') }} · {{ $row->remover?->name ?? 'Sistem' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </x-ui.card>
            @endif
        </div>

        <div class="min-w-0 space-y-6">
            <x-ui.card title="Kehadiran & Penyelesaian">
                <dl class="space-y-3 text-sm">
                    <div class="flex items-center justify-between"><dt class="text-text-secondary">Total peserta</dt><dd class="font-semibold">{{ $stats['total'] }}</dd></div>
                    <div class="flex items-center justify-between"><dt class="text-text-secondary">Hadir</dt><dd><x-ui.badge variant="success">{{ $stats['present'] }}</x-ui.badge></dd></div>
                    <div class="flex items-center justify-between"><dt class="text-text-secondary">Tidak Hadir</dt><dd><x-ui.badge variant="danger">{{ $stats['absent'] }}</x-ui.badge></dd></div>
                    <div class="flex items-center justify-between"><dt class="text-text-secondary">Belum Diisi</dt><dd><x-ui.badge variant="gray">{{ $stats['pending'] }}</x-ui.badge></dd></div>
                    <div class="flex items-center justify-between"><dt class="text-text-secondary">Institusi</dt><dd class="font-semibold">{{ $stats['institutions'] }}</dd></div>
                </dl>
                <div class="mt-4">
                    <div class="mb-1 flex justify-between text-xs text-text-secondary"><span>Kehadiran tercatat</span><span>{{ $progress }}%</span></div>
                    <div class="h-2 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                        <div class="h-full rounded-full bg-secondary transition-all" style="width: {{ $progress }}%"></div>
                    </div>
                </div>
                @if ($canComplete)
                    <div class="mt-5 border-t border-border pt-4 dark:border-slate-800">
                        <x-ui.button class="w-full" variant="success" icon="heroicon-o-check-badge" wire:click="openComplete">Selesaikan Seminar</x-ui.button>
                        <p class="mt-2 text-xs text-text-secondary">Seluruh kehadiran wajib terisi. Peserta hadir berstatus Selesai; peserta tidak hadir dapat dijadwalkan ulang.</p>
                    </div>
                @endif
            </x-ui.card>

            <x-ui.card title="Informasi Jadwal">
                <dl class="space-y-3 text-sm">
                    <div><dt class="text-xs text-text-secondary">Catatan</dt><dd class="mt-0.5 whitespace-pre-line">{{ filled($record->notes) ? $record->notes : '—' }}</dd></div>
                    <div class="flex justify-between gap-2"><dt class="text-text-secondary">Dibuat</dt><dd class="text-right">{{ $record->creator?->name ?? '-' }}<span class="block text-xs text-text-secondary">{{ $record->created_at?->translatedFormat('d M Y H:i') }}</span></dd></div>
                    @if ($record->scheduled_at)
                        <div class="flex justify-between gap-2"><dt class="text-text-secondary">Diterbitkan</dt><dd class="text-right">{{ $record->scheduled_at->translatedFormat('d M Y H:i') }}</dd></div>
                    @endif
                    @if ($record->updater && $record->updated_at?->ne($record->created_at))
                        <div class="flex justify-between gap-2"><dt class="text-text-secondary">Terakhir diubah</dt><dd class="text-right">{{ $record->updater->name }}<span class="block text-xs text-text-secondary">{{ $record->updated_at->translatedFormat('d M Y H:i') }}</span></dd></div>
                    @endif
                </dl>
            </x-ui.card>

            <x-ui.card title="Riwayat Aktivitas">
                @if ($timeline !== [])
                    <x-ui.timeline :items="$timeline" />
                @else
                    <p class="text-sm text-text-secondary">Belum ada aktivitas.</p>
                @endif
            </x-ui.card>
        </div>
    </div>

    {{-- Drawer tambah peserta --}}
    <div x-data="{ open: @entangle('showAdd') }" x-cloak>
        <template x-teleport="body">
            <div x-show="open" class="fixed inset-0 z-[var(--ds-z-modal)] flex justify-end" role="dialog" aria-modal="true">
                <div class="ds-overlay" @click="$wire.closeAdd()"></div>
                <div
                    x-show="open"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="translate-x-full"
                    x-transition:enter-end="translate-x-0"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="translate-x-0"
                    x-transition:leave-end="translate-x-full"
                    class="relative z-10 flex h-full w-full max-w-4xl flex-col bg-white shadow-elevated dark:bg-slate-900"
                    @click.stop
                >
                    <div class="border-b border-border px-5 py-4 dark:border-slate-800">
                        <h2 class="text-lg font-semibold">Tambah Peserta Seminar</h2>
                        <p class="text-sm text-text-secondary">{{ $record->code }} · {{ $record->formattedDate() }} · {{ $record->timeRange() }}</p>
                    </div>
                    <div class="space-y-3 border-b border-border px-5 py-3 dark:border-slate-800">
                        <div class="flex flex-wrap items-center gap-3">
                            <div class="min-w-0 flex-1">
                                <x-ui.search-box placeholder="Cari nama, nomor registrasi, institusi..." wire:model.live.debounce.400ms="addSearch" />
                            </div>
                            <label class="flex cursor-pointer items-center gap-2 text-sm">
                                <input type="checkbox" wire:model.live="addShowAll" class="h-4 w-4 rounded border-border text-primary focus:ring-primary/30">
                                Tampilkan peserta belum memenuhi syarat
                            </label>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
                            <span class="text-text-secondary"><strong class="text-text-primary dark:text-white">{{ count($selected) }}</strong> dipilih · {{ count($eligibleIds) }} peserta memenuhi syarat</span>
                            <div class="flex gap-2">
                                <x-ui.button size="sm" variant="ghost" wire:click="selectAllEligible" :disabled="count($eligibleIds) === 0">Pilih semua</x-ui.button>
                                <x-ui.button size="sm" variant="ghost" wire:click="clearSelection" :disabled="count($selected) === 0">Kosongkan</x-ui.button>
                            </div>
                        </div>
                        @if ($errors->has('peserta_ids') || $errors->has('peserta_ids.*'))
                            <x-ui.alert type="danger" title="Peserta tidak dapat ditambahkan">
                                <ul class="list-disc space-y-0.5 pl-4">
                                    @foreach (array_merge($errors->get('peserta_ids'), $errors->get('peserta_ids.*') ? array_merge(...array_values($errors->get('peserta_ids.*'))) : []) as $message)
                                        <li>{{ $message }}</li>
                                    @endforeach
                                </ul>
                                <p class="mt-1 text-xs">Tidak ada peserta yang ditambahkan. Perbaiki pilihan lalu coba lagi.</p>
                            </x-ui.alert>
                        @endif
                    </div>
                    <div class="flex-1 overflow-y-auto">
                        <div wire:loading.delay wire:target="addSearch,addShowAll" class="p-5">
                            <x-ui.skeleton variant="table-row" :lines="4" />
                        </div>
                        <table class="min-w-full text-sm" wire:loading.remove.delay wire:target="addSearch,addShowAll">
                            <thead class="sticky top-0 bg-slate-50 dark:bg-slate-900">
                                <tr>
                                    <th class="w-10 px-4 py-3"></th>
                                    <th class="{{ $th }}">Peserta</th>
                                    <th class="{{ $th }}">Institusi / Prodi</th>
                                    <th class="{{ $th }}">Judul Seminar</th>
                                    <th class="{{ $th }}">Status Seminar</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($candidates as $item)
                                    @php
                                        $candidate = $item['peserta'];
                                        $eligible = $item['reason'] === null;
                                        $pengajuan = $candidate->seminarAktif;
                                    @endphp
                                    <tr @class(['border-t border-border align-top dark:border-slate-800', 'opacity-70' => ! $eligible]) wire:key="cand-{{ $candidate->id }}">
                                        <td class="px-4 py-3">
                                            <input type="checkbox" value="{{ $candidate->id }}" wire:model.live="selected" @disabled(! $eligible)
                                                class="h-4 w-4 rounded border-border text-primary focus:ring-primary/30 disabled:cursor-not-allowed" aria-label="Pilih {{ $candidate->full_name }}">
                                        </td>
                                        <td class="px-4 py-3">
                                            <p class="font-medium">{{ $candidate->full_name }}</p>
                                            <p class="text-xs text-text-secondary">{{ $candidate->registration_number }}</p>
                                            @unless ($eligible)
                                                <span class="mt-1 block text-xs text-danger">{{ $item['reason'] }}</span>
                                            @endunless
                                        </td>
                                        <td class="px-4 py-3">
                                            {{ $candidate->suratMasuk?->campus?->name ?? '—' }}
                                            <span class="block text-xs text-text-secondary">{{ $candidate->studyProgram?->name ?? '—' }}</span>
                                        </td>
                                        <td class="max-w-[16rem] px-4 py-3">{{ $pengajuan?->title ?? '—' }}</td>
                                        <td class="px-4 py-3"><x-ui.badge size="sm" :variant="$pengajuan?->status->color() ?? 'gray'">{{ $pengajuan?->status->label() ?? 'Belum memilih' }}</x-ui.badge></td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-4 py-8">
                                            <x-ui.empty-state title="Tidak ada peserta" :description="$addShowAll ? 'Tidak ada peserta pengaju seminar yang sesuai pencarian.' : 'Belum ada peserta dengan pengajuan seminar disetujui. Centang opsi Tampilkan peserta belum memenuhi syarat untuk melihat alasannya.'" icon="heroicon-o-user-group" />
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="flex items-center justify-between gap-2 border-t border-border px-5 py-4 dark:border-slate-800">
                        <p class="text-xs text-text-secondary">
                            @if ($record->status === $statuses::Scheduled)
                                Email jadwal seminar dikirim ke setiap peserta yang ditambahkan.
                            @else
                                Email dikirim saat jadwal diterbitkan.
                            @endif
                        </p>
                        <div class="flex gap-2">
                            <x-ui.button variant="ghost" wire:click="closeAdd">Batal</x-ui.button>
                            <x-ui.button icon="heroicon-o-user-plus" wire:click="addParticipants" wireTarget="addParticipants" :disabled="count($selected) === 0">Tambahkan ke Jadwal</x-ui.button>
                        </div>
                    </div>
                </div>
            </div>
        </template>
    </div>

    {{-- Drawer kehadiran --}}
    <div x-data="{ open: @entangle('showAttendance') }" x-cloak>
        <template x-teleport="body">
            <div x-show="open" class="fixed inset-0 z-[var(--ds-z-modal)] flex justify-end" role="dialog" aria-modal="true">
                <div class="ds-overlay" @click="$wire.closeAttendance()"></div>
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
                        <h2 class="text-lg font-semibold">Catat Kehadiran Seminar</h2>
                        <p class="text-sm text-text-secondary">{{ $attendanceRow?->peserta?->full_name }} · {{ $attendanceRow?->peserta?->registration_number }}</p>
                    </div>
                    <div class="flex-1 space-y-4 overflow-y-auto px-5 py-4">
                        <div>
                            <p class="ds-label">Kehadiran <span class="text-danger">*</span></p>
                            <div class="grid grid-cols-2 gap-2">
                                @foreach ($kehadiran::decisions() as $option)
                                    <label @class([
                                        'flex cursor-pointer items-center justify-center gap-2 rounded-lg border px-3 py-2.5 text-sm font-medium transition',
                                        'border-green-300 bg-green-50 text-green-800 dark:border-green-800 dark:bg-green-950/40 dark:text-green-200' => $attendanceStatus === $option->value && $option === $kehadiran::Present,
                                        'border-red-300 bg-red-50 text-red-700 dark:border-red-800 dark:bg-red-950/40 dark:text-red-200' => $attendanceStatus === $option->value && $option === $kehadiran::Absent,
                                        'border-border text-text-secondary dark:border-slate-700' => $attendanceStatus !== $option->value,
                                    ])>
                                        <input type="radio" class="sr-only" value="{{ $option->value }}" wire:model.live="attendanceStatus">
                                        {{ $option->label() }}
                                    </label>
                                @endforeach
                            </div>
                            @error('status')<p class="ds-error">{{ $message }}</p>@enderror
                        </div>
                        @if ($attendanceStatus === $kehadiran::Present->value)
                            <x-ui.input type="time" label="Jam Hadir (opsional)" wire:model="attendedAt" :error="$errors->first('attended_at')" />
                        @endif
                        <x-ui.textarea label="Catatan (opsional)" wire:model="attendanceNotes" :rows="3" hint="Contoh: Terlambat 10 menit / berhalangan karena sakit." :error="$errors->first('notes')" />
                    </div>
                    <div class="flex justify-end gap-2 border-t border-border px-5 py-4 dark:border-slate-800">
                        <x-ui.button variant="ghost" wire:click="closeAttendance">Batal</x-ui.button>
                        <x-ui.button icon="heroicon-o-check" wire:click="saveAttendance" wireTarget="saveAttendance">Simpan Kehadiran</x-ui.button>
                    </div>
                </div>
            </div>
        </template>
    </div>

    {{-- Drawer jadwalkan ulang --}}
    <div x-data="{ open: @entangle('showReschedule') }" x-cloak>
        <template x-teleport="body">
            <div x-show="open" class="fixed inset-0 z-[var(--ds-z-modal)] flex justify-end" role="dialog" aria-modal="true">
                <div class="ds-overlay" @click="$wire.closeReschedule()"></div>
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
                        <h2 class="text-lg font-semibold">{{ $record->isActive() ? 'Pindahkan Peserta' : 'Jadwalkan Ulang Peserta' }}</h2>
                        <p class="text-sm text-text-secondary">{{ $rescheduleRow?->peserta?->full_name }} · {{ $rescheduleRow?->peserta?->registration_number }}</p>
                    </div>
                    <div class="flex-1 space-y-4 overflow-y-auto px-5 py-4">
                        <x-ui.alert type="info" title="Riwayat tetap tersimpan">
                            Keikutsertaan pada {{ $record->code }} tetap tercatat sebagai riwayat. Peserta ditambahkan ke jadwal tujuan sebagai baris baru dengan kehadiran Belum Diisi.
                        </x-ui.alert>
                        @if ($rescheduleOptions->isEmpty())
                            <x-ui.empty-state title="Belum ada jadwal tujuan" description="Buat jadwal seminar baru terlebih dahulu." icon="heroicon-o-calendar-days">
                                @can('create', \App\Models\Magang\MagangSeminarJadwal::class)
                                    <x-slot:actions>
                                        <x-ui.button size="sm" icon="heroicon-o-plus" :href="route('magang.seminar.jadwal.create')" wire:navigate>Jadwal Seminar</x-ui.button>
                                    </x-slot:actions>
                                @endcan
                            </x-ui.empty-state>
                        @else
                            <x-ui.select label="Jadwal Tujuan" wire:model="targetJadwalId" required :error="$errors->first('target_jadwal_id')">
                                <option value="">Pilih jadwal seminar</option>
                                @foreach ($rescheduleOptions as $option)
                                    <option value="{{ $option->id }}">{{ $option->code }} · {{ $option->date->translatedFormat('d M Y') }} {{ $option->startTime() }}–{{ $option->endTime() }} · {{ $option->location }} ({{ $option->status->label() }}, {{ $option->peserta_count }} peserta)</option>
                                @endforeach
                            </x-ui.select>
                            <x-ui.textarea label="Keterangan (opsional)" wire:model="rescheduleReason" :rows="3" hint="Contoh: Peserta sakit pada jadwal sebelumnya." :error="$errors->first('reason')" />
                        @endif
                    </div>
                    <div class="flex justify-end gap-2 border-t border-border px-5 py-4 dark:border-slate-800">
                        <x-ui.button variant="ghost" wire:click="closeReschedule">Batal</x-ui.button>
                        <x-ui.button icon="heroicon-o-arrow-path" wire:click="submitReschedule" wireTarget="submitReschedule" :disabled="$rescheduleOptions->isEmpty()">Jadwalkan Ulang</x-ui.button>
                    </div>
                </div>
            </div>
        </template>
    </div>

    {{-- Drawer pembatalan jadwal --}}
    <div x-data="{ open: @entangle('showCancel') }" x-cloak>
        <template x-teleport="body">
            <div x-show="open" class="fixed inset-0 z-[var(--ds-z-modal)] flex justify-end" role="dialog" aria-modal="true">
                <div class="ds-overlay" @click="$wire.closeCancel()"></div>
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
                        <h2 class="text-lg font-semibold">Batalkan Jadwal Seminar</h2>
                        <p class="text-sm text-text-secondary">{{ $record->code }} · {{ $record->formattedDate() }}</p>
                    </div>
                    <div class="flex-1 space-y-4 overflow-y-auto px-5 py-4">
                        <x-ui.alert type="warning" title="Jadwal akan dibatalkan">
                            {{ $stats['total'] }} peserta kembali dapat dijadwalkan ke jadwal lain. Data jadwal dan riwayat tetap tersimpan.
                            @if ($status === $statuses::Scheduled) Email pembatalan dikirim ke peserta. @endif
                        </x-ui.alert>
                        <x-ui.textarea label="Alasan Pembatalan" wire:model="cancelReason" required :rows="4" :error="$errors->first('reason')" />
                    </div>
                    <div class="flex justify-end gap-2 border-t border-border px-5 py-4 dark:border-slate-800">
                        <x-ui.button variant="ghost" wire:click="closeCancel">Kembali</x-ui.button>
                        <x-ui.button variant="danger" icon="heroicon-o-no-symbol" wire:click="submitCancel" wireTarget="submitCancel">Batalkan Jadwal</x-ui.button>
                    </div>
                </div>
            </div>
        </template>
    </div>

    {{-- Konfirmasi: keluarkan peserta, terbitkan, selesaikan --}}
    @foreach ([
        'showRemove' => [
            'title' => 'Keluarkan Peserta',
            'body' => 'Keluarkan '.($removeRow?->peserta?->full_name ?? 'peserta').' dari jadwal '.$record->code.'? Riwayat keikutsertaan tetap tersimpan dan peserta dapat dijadwalkan kembali.',
            'confirm' => 'Ya, Keluarkan',
            'action' => 'removeParticipant',
            'variant' => 'danger',
            'reason' => true,
        ],
        'showPublish' => [
            'title' => 'Terbitkan Jadwal',
            'body' => 'Terbitkan jadwal '.$record->code.' ('.$record->formattedDate().', '.$record->timeRange().')? Status menjadi Terjadwal dan email jadwal dikirim ke '.$stats['total'].' peserta.',
            'confirm' => 'Ya, Terbitkan',
            'action' => 'publish',
            'variant' => 'primary',
            'reason' => false,
        ],
        'showComplete' => [
            'title' => 'Selesaikan Seminar',
            'body' => 'Selesaikan seminar '.$record->code.'? Hadir: '.$stats['present'].', Tidak Hadir: '.$stats['absent'].'. Peserta hadir berstatus SELESAI; peserta tidak hadir berstatus TIDAK HADIR dan dapat dijadwalkan ulang. Jadwal tidak dapat diubah setelah selesai.',
            'confirm' => 'Ya, Selesaikan',
            'action' => 'complete',
            'variant' => 'success',
            'reason' => false,
        ],
    ] as $property => $dialog)
        <div x-data="{ open: @entangle($property) }" x-cloak wire:key="dialog-{{ $property }}">
            <template x-teleport="body">
                <div x-show="open" x-transition.opacity class="fixed inset-0 z-[var(--ds-z-modal)] flex items-end justify-center p-4 sm:items-center" role="dialog" aria-modal="true">
                    <div class="ds-overlay" @click="open = false"></div>
                    <div class="relative z-20 w-full max-w-md" @click.stop>
                        <div class="ds-card overflow-hidden shadow-elevated">
                            <div class="border-b border-border/80 px-5 py-4 dark:border-slate-800">
                                <h2 class="text-lg font-semibold">{{ $dialog['title'] }}</h2>
                            </div>
                            <div class="space-y-3 px-5 py-4 text-sm">
                                <p>{{ $dialog['body'] }}</p>
                                @if ($dialog['reason'])
                                    <x-ui.textarea label="Alasan (opsional)" wire:model="removeReason" :rows="2" />
                                @endif
                            </div>
                            <div class="flex justify-end gap-2 border-t border-border/80 px-5 py-4 dark:border-slate-800">
                                <x-ui.button variant="ghost" x-on:click="open = false">Batal</x-ui.button>
                                <x-ui.button :variant="$dialog['variant']" icon="heroicon-o-check" wire:click="{{ $dialog['action'] }}" wireTarget="{{ $dialog['action'] }}">{{ $dialog['confirm'] }}</x-ui.button>
                            </div>
                        </div>
                    </div>
                </div>
            </template>
        </div>
    @endforeach
</div>
