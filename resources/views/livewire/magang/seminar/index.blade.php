<div>
    <x-layout.page-header
        :title="$title"
        :description="$description"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Magang'],
            ['label' => 'Seminar'],
        ]"
    >
        @if ($canCreateSchedule)
            <x-slot:actions>
                <x-ui.button icon="heroicon-o-plus" :href="route('magang.seminar.jadwal.create')" wire:navigate>Jadwal Seminar</x-ui.button>
            </x-slot:actions>
        @endif
    </x-layout.page-header>

    @php
        $th = 'px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary';
        $sortIcon = fn (string $column) => $sort === $column ? ($direction === 'asc' ? '↑' : '↓') : '';
        $cards = [
            ['label' => 'Pengajuan Seminar', 'value' => $summary['submissions'], 'icon' => 'heroicon-o-document-text', 'tone' => 'primary', 'status' => '', 'change' => 'Peserta yang memilih mengikuti'],
            ['label' => 'Menunggu Verifikasi', 'value' => $summary['submitted'], 'icon' => 'heroicon-o-clock', 'tone' => 'warning', 'status' => 'submitted', 'change' => 'Status Diajukan'],
            ['label' => 'Perlu Revisi', 'value' => $summary['revision_required'], 'icon' => 'heroicon-o-pencil-square', 'tone' => 'warning', 'status' => 'revision_required', 'change' => 'Menunggu perbaikan peserta'],
            ['label' => 'Terjadwal', 'value' => $summary['scheduled'], 'icon' => 'heroicon-o-calendar-days', 'tone' => 'secondary', 'status' => 'scheduled', 'change' => 'Masuk jadwal seminar'],
            ['label' => 'Selesai', 'value' => $summary['completed'], 'icon' => 'heroicon-o-check-badge', 'tone' => 'success', 'status' => 'completed', 'change' => 'Seminar telah dilaksanakan'],
            ['label' => 'Tidak Mengikuti', 'value' => $summary['not_participating'], 'icon' => 'heroicon-o-forward', 'tone' => 'primary', 'status' => 'not_participating', 'change' => 'Langsung ke Surat Selesai'],
        ];
        $views = [
            'pengajuan' => ['label' => 'Pilihan & Pengajuan', 'icon' => 'heroicon-o-document-text', 'count' => $summary['total']],
            'siap' => ['label' => 'Siap Dijadwalkan', 'icon' => 'heroicon-o-user-group', 'count' => ($summary['approved'] ?? 0) + ($summary['absent'] ?? 0)],
            'jadwal' => ['label' => 'Jadwal Seminar', 'icon' => 'heroicon-o-calendar-days', 'count' => $jadwalTotal],
        ];
        $jadwalTabs = array_merge(
            [['key' => '', 'label' => 'Semua', 'count' => $jadwalTotal]],
            array_map(fn ($item) => ['key' => $item->value, 'label' => $item->label(), 'count' => (int) ($jadwalCounts[$item->value] ?? 0)], $jadwalStatuses),
        );
        $hasFilters = $search !== '' || $status !== '' || $campus_id !== '' || $study_program_id !== '' || $period_number !== '' || $date !== '' || $jadwal_status !== '' || $date_from !== '' || $date_to !== '';
    @endphp

    <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-6">
        @foreach ($cards as $card)
            <button type="button" wire:click="setStatus('{{ $card['status'] }}')" @class([
                'ds-focus block w-full rounded-[var(--radius-lg)] text-left',
                'ring-2 ring-primary/40' => $view === 'pengajuan' && $card['status'] !== '' && $status === $card['status'],
            ])>
                <x-ui.statistic-card :label="$card['label']" :value="number_format($card['value'] ?? 0)" :icon="$card['icon']" :tone="$card['tone']" :change="$card['change']" />
            </button>
        @endforeach
    </div>

    <x-ui.alert type="info" class="mb-4">
        Seminar bersifat opsional. Peserta yang memilih tidak mengikuti seminar tetap dapat melanjutkan proses ke Surat Keterangan Selesai Magang.
    </x-ui.alert>

    <div class="mb-4 flex gap-1 overflow-x-auto border-b border-border/80 dark:border-slate-800" role="tablist">
        @foreach ($views as $key => $item)
            <button
                type="button"
                role="tab"
                wire:click="setView('{{ $key }}')"
                aria-selected="{{ $view === $key ? 'true' : 'false' }}"
                @class([
                    'ds-focus inline-flex shrink-0 items-center gap-2 border-b-2 px-4 py-2.5 text-sm font-medium transition',
                    'border-primary text-primary' => $view === $key,
                    'border-transparent text-text-secondary hover:text-text-primary dark:hover:text-slate-200' => $view !== $key,
                ])
            >
                <x-dynamic-component :component="$item['icon']" class="h-4 w-4" />
                {{ $item['label'] }}
                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold text-text-secondary dark:bg-slate-800">{{ number_format($item['count']) }}</span>
            </button>
        @endforeach
    </div>

    @if ($view === 'pengajuan')
        <x-ui.card class="mb-4" title="Filter & Pencarian">
            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                <div class="md:col-span-2 xl:col-span-1">
                    <x-ui.search-box placeholder="Cari nama, nomor registrasi, nomor seminar..." wire:model.live.debounce.400ms="search" />
                </div>
                <x-ui.select label="Status Seminar" wire:model.live="status">
                    <option value="">Semua status</option>
                    @foreach ($statusOptions as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </x-ui.select>
                <x-ui.select label="Institusi" wire:model.live="campus_id">
                    <option value="">Semua institusi</option>
                    @foreach ($campuses as $campus)
                        <option value="{{ $campus->id }}">{{ $campus->name }}</option>
                    @endforeach
                </x-ui.select>
                <x-ui.select label="Program Studi" wire:model.live="study_program_id">
                    <option value="">Semua program studi</option>
                    @foreach ($studyPrograms as $program)
                        <option value="{{ $program->id }}">{{ $program->name }}</option>
                    @endforeach
                </x-ui.select>
                <x-ui.select label="Memiliki Periode" wire:model.live="period_number">
                    <option value="">Semua periode</option>
                    @for ($i = 1; $i <= $maxPeriod; $i++)
                        <option value="{{ $i }}">Periode {{ $i }}</option>
                    @endfor
                </x-ui.select>
                <x-ui.input type="date" label="Tanggal Pengajuan / Seminar" wire:model.live="date" />
            </div>
            @if ($hasFilters)
                <div class="mt-3 flex justify-end">
                    <x-ui.button variant="ghost" size="sm" icon="heroicon-o-x-mark" wire:click="resetFilters">Reset filter</x-ui.button>
                </div>
            @endif
        </x-ui.card>

        <div wire:loading.delay class="mb-4 w-full">
            <x-ui.skeleton variant="table-row" :lines="5" />
        </div>

        <div wire:loading.remove.delay>
            <x-ui.table>
                <x-slot:head>
                    <tr>
                        <th class="{{ $th }}">No</th>
                        <th class="{{ $th }}"><button type="button" wire:click="sortBy('registration_number')">Nomor Registrasi {{ $sortIcon('registration_number') }}</button></th>
                        <th class="{{ $th }}"><button type="button" wire:click="sortBy('full_name')">Nama {{ $sortIcon('full_name') }}</button></th>
                        <th class="{{ $th }}">Institusi / Prodi</th>
                        <th class="{{ $th }}">Penilaian Akhir</th>
                        <th class="{{ $th }}">Pilihan / Judul</th>
                        <th class="{{ $th }}">Tanggal Pengajuan</th>
                        <th class="{{ $th }}">Status Seminar</th>
                        <th class="{{ $th }}">Jadwal</th>
                        <th class="{{ $th }}">Surat Selesai</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-text-secondary">Aksi</th>
                    </tr>
                </x-slot:head>

                @if ($records->count())
                    @foreach ($records as $item)
                        @php
                            $pengajuan = $item->seminarAktif;
                            $card = $service->card($item);
                            $readiness = $service->completionReadiness($item);
                        @endphp
                        <tr class="border-t border-border align-top dark:border-slate-800" wire:key="seminar-{{ $item->id }}">
                            <td class="px-4 py-3 text-sm text-text-secondary">{{ $records->firstItem() + $loop->index }}</td>
                            <td class="px-4 py-3 text-sm">
                                <a href="{{ route('magang.peserta.show', $item) }}" class="font-semibold text-primary hover:underline" wire:navigate>{{ $item->registration_number ?? '—' }}</a>
                            </td>
                            <td class="px-4 py-3 text-sm font-medium">{{ $item->full_name }}</td>
                            <td class="px-4 py-3 text-sm">
                                {{ $item->suratMasuk?->campus?->name ?? '—' }}
                                <span class="block text-xs text-text-secondary">{{ $item->studyProgram?->name ?? '—' }}</span>
                            </td>
                            <td class="px-4 py-3 text-sm">
                                @if ($item->penilaianAkhir?->isFinal())
                                    <x-ui.badge variant="success">Selesai</x-ui.badge>
                                    <span class="mt-1 block text-xs text-text-secondary">{{ $item->penilaianAkhir->resultLabel() }}</span>
                                @else
                                    <x-ui.badge variant="gray">Belum final</x-ui.badge>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-sm">
                                <span class="font-medium">{{ $card['option'] }}</span>
                                @if ($pengajuan?->title)
                                    <p class="max-w-[16rem] truncate text-xs text-text-secondary" title="{{ $pengajuan->title }}">{{ $pengajuan->title }}</p>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-sm">{{ $pengajuan?->submitted_at?->translatedFormat('d M Y') ?? '—' }}</td>
                            <td class="px-4 py-3"><x-ui.badge :variant="$card['color']">{{ $card['status'] }}</x-ui.badge></td>
                            <td class="px-4 py-3 text-sm">
                                @if ($card['code'])
                                    <a href="{{ route('magang.seminar.jadwal.show', $card['row']->jadwal_id) }}" class="font-semibold text-primary hover:underline" wire:navigate>{{ $card['code'] }}</a>
                                    <span class="block text-xs text-text-secondary">{{ $card['date'] }}</span>
                                @else
                                    <span class="text-text-secondary">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <x-ui.badge :variant="$readiness['color']">{{ $readiness['ready'] ? 'Siap' : 'Belum Siap' }}</x-ui.badge>
                            </td>
                            <td class="px-4 py-3 text-right">
                                @if ($pengajuan?->isParticipating())
                                    <x-ui.button size="sm" variant="outline" icon="heroicon-o-eye" :href="route('magang.seminar.show', $pengajuan)" wire:navigate>
                                        {{ $pengajuan->status === \App\Support\Enums\MagangSeminarStatus::Submitted ? 'Verifikasi' : 'Detail' }}
                                    </x-ui.button>
                                @else
                                    <x-ui.button size="sm" variant="outline" icon="heroicon-o-hand-raised" :href="route('magang.seminar.pilihan', $item)" wire:navigate>
                                        {{ $pengajuan === null ? 'Catat Pilihan' : 'Pilihan' }}
                                    </x-ui.button>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                @else
                    <x-slot:empty>
                        <x-ui.empty-state
                            title="Belum ada peserta seminar"
                            description="{{ $hasFilters ? 'Tidak ada peserta yang sesuai dengan filter.' : 'Peserta tampil di sini setelah penilaian akhir magang selesai.' }}"
                            icon="heroicon-o-presentation-chart-bar"
                        />
                    </x-slot:empty>
                @endif
            </x-ui.table>

            <div class="mt-4">
                {{ $records->links() }}
            </div>
        </div>
    @elseif ($view === 'siap')
        <x-ui.card class="mb-4">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div class="min-w-0 flex-1 md:max-w-md">
                    <x-ui.search-box placeholder="Cari nama, nomor registrasi..." wire:model.live.debounce.400ms="search" />
                </div>
                @if ($canSchedule)
                    <div class="flex items-center gap-3">
                        <span class="text-sm text-text-secondary"><strong class="text-text-primary dark:text-white">{{ count($readySelected) }}</strong> dipilih</span>
                        <x-ui.button icon="heroicon-o-calendar-days" wire:click="openAssign" :disabled="count($readySelected) === 0">Tambahkan ke Jadwal</x-ui.button>
                    </div>
                @endif
            </div>
            <p class="mt-3 text-sm text-text-secondary">Pengajuan seminar yang telah disetujui dan belum terjadwal, termasuk peserta yang tidak hadir dan perlu dijadwalkan ulang. Satu jadwal dapat memuat banyak peserta.</p>
        </x-ui.card>

        <div wire:loading.delay class="mb-4 w-full">
            <x-ui.skeleton variant="table-row" :lines="5" />
        </div>

        <div wire:loading.remove.delay>
            <x-ui.table>
                <x-slot:head>
                    <tr>
                        @if ($canSchedule)<th class="w-10 px-4 py-3"></th>@endif
                        <th class="{{ $th }}">No</th>
                        <th class="{{ $th }}">Registrasi</th>
                        <th class="{{ $th }}">Nama</th>
                        <th class="{{ $th }}">Institusi / Prodi</th>
                        <th class="{{ $th }}">Judul Seminar</th>
                        <th class="{{ $th }}">Status Seminar</th>
                        @if ($canSchedule)<th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-text-secondary">Aksi</th>@endif
                    </tr>
                </x-slot:head>

                @if ($readyPeserta->count())
                    @foreach ($readyPeserta as $peserta)
                        <tr class="border-t border-border align-top dark:border-slate-800" wire:key="siap-{{ $peserta->id }}">
                            @if ($canSchedule)
                                <td class="px-4 py-3">
                                    <input type="checkbox" value="{{ $peserta->id }}" wire:model.live="readySelected" class="h-4 w-4 rounded border-border text-primary focus:ring-primary/30" aria-label="Pilih {{ $peserta->full_name }}">
                                </td>
                            @endif
                            <td class="px-4 py-3 text-sm text-text-secondary">{{ $readyPeserta->firstItem() + $loop->index }}</td>
                            <td class="px-4 py-3 text-sm">
                                <a href="{{ route('magang.seminar.show', $peserta->seminarAktif) }}" class="font-semibold text-primary hover:underline" wire:navigate>{{ $peserta->registration_number }}</a>
                            </td>
                            <td class="px-4 py-3 text-sm font-medium">{{ $peserta->full_name }}</td>
                            <td class="px-4 py-3 text-sm">
                                {{ $peserta->suratMasuk?->campus?->name ?? '—' }}
                                <span class="block text-xs text-text-secondary">{{ $peserta->studyProgram?->name ?? '—' }}</span>
                            </td>
                            <td class="px-4 py-3 text-sm"><span class="line-clamp-2 max-w-[20rem]">{{ $peserta->seminarAktif?->title ?? '—' }}</span></td>
                            <td class="px-4 py-3">
                                <x-ui.badge :variant="$peserta->seminarAktif->status->color()">{{ $peserta->seminarAktif->status->label() }}</x-ui.badge>
                                @if ($peserta->seminarAktif->status === \App\Support\Enums\MagangSeminarStatus::Absent)
                                    <span class="mt-1 block text-xs text-amber-700 dark:text-amber-300">Perlu dijadwalkan ulang</span>
                                @endif
                            </td>
                            @if ($canSchedule)
                                <td class="px-4 py-3 text-right">
                                    <x-ui.button size="sm" variant="outline" icon="heroicon-o-calendar-days" wire:click="openAssign('{{ $peserta->id }}')">Jadwalkan</x-ui.button>
                                </td>
                            @endif
                        </tr>
                    @endforeach
                @else
                    <x-slot:empty>
                        <x-ui.empty-state title="Tidak ada peserta siap dijadwalkan" description="Peserta muncul di sini setelah pengajuan seminarnya disetujui." icon="heroicon-o-user-group" />
                    </x-slot:empty>
                @endif
            </x-ui.table>

            <div class="mt-4">
                {{ $readyPeserta->links() }}
            </div>
        </div>

        <div x-data="{ open: @entangle('showAssign') }" x-cloak>
            <template x-teleport="body">
                <div x-show="open" x-transition.opacity class="fixed inset-0 z-[var(--ds-z-modal)] flex items-end justify-center p-4 sm:items-center" role="dialog" aria-modal="true">
                    <div class="ds-overlay" @click="$wire.closeAssign()"></div>
                    <div class="relative z-20 w-full max-w-lg" @click.stop>
                        <div class="ds-card overflow-hidden shadow-elevated">
                            <div class="border-b border-border/80 px-5 py-4 dark:border-slate-800">
                                <h2 class="text-lg font-semibold">Tambahkan ke Jadwal Seminar</h2>
                                <p class="text-sm text-text-secondary">{{ count($readySelected) }} peserta dipilih</p>
                            </div>
                            <div class="space-y-4 px-5 py-4 text-sm">
                                @if ($assignOptions->isEmpty())
                                    <x-ui.empty-state title="Belum ada jadwal aktif" description="Buat jadwal seminar terlebih dahulu." icon="heroicon-o-calendar-days">
                                        @if ($canCreateSchedule)
                                            <x-slot:actions>
                                                <x-ui.button size="sm" icon="heroicon-o-plus" :href="route('magang.seminar.jadwal.create')" wire:navigate>Jadwal Seminar</x-ui.button>
                                            </x-slot:actions>
                                        @endif
                                    </x-ui.empty-state>
                                @else
                                    <x-ui.select label="Jadwal Seminar" wire:model="assignTargetId" required :error="$errors->first('assignTargetId')">
                                        <option value="">Pilih jadwal</option>
                                        @foreach ($assignOptions as $option)
                                            <option value="{{ $option->id }}">{{ $option->code }} · {{ $option->formattedDate() }} {{ $option->timeRange() }} · {{ $option->location }} ({{ $option->status->label() }}, {{ $option->peserta_count }} peserta)</option>
                                        @endforeach
                                    </x-ui.select>
                                    <p class="text-xs text-text-secondary">Semua peserta ditambahkan sekaligus. Bila ada peserta yang tidak memenuhi syarat atau jadwalnya bentrok, tidak ada peserta yang ditambahkan.</p>
                                @endif
                                @if ($errors->has('peserta_ids'))
                                    <x-ui.alert type="danger" title="Peserta tidak dapat ditambahkan">
                                        <ul class="list-disc space-y-0.5 pl-4">
                                            @foreach ($errors->get('peserta_ids') as $message)
                                                <li>{{ $message }}</li>
                                            @endforeach
                                        </ul>
                                    </x-ui.alert>
                                @endif
                            </div>
                            <div class="flex justify-end gap-2 border-t border-border/80 px-5 py-4 dark:border-slate-800">
                                <x-ui.button variant="ghost" wire:click="closeAssign">Batal</x-ui.button>
                                <x-ui.button icon="heroicon-o-user-plus" wire:click="assign" wireTarget="assign" :disabled="$assignOptions->isEmpty()">Tambahkan ke Jadwal</x-ui.button>
                            </div>
                        </div>
                    </div>
                </div>
            </template>
        </div>
    @else
        <x-ui.card class="mb-4" title="Filter & Pencarian">
            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                <div class="md:col-span-2">
                    <x-ui.search-box placeholder="Cari nomor seminar, lokasi, nama peserta..." wire:model.live.debounce.400ms="search" />
                </div>
                <x-ui.input type="date" label="Tanggal Dari" wire:model.live="date_from" />
                <x-ui.input type="date" label="Tanggal Sampai" wire:model.live="date_to" />
            </div>
            <div class="mt-3 flex flex-wrap items-center justify-between gap-2">
                <div class="flex flex-wrap gap-1">
                    @foreach ($jadwalTabs as $tab)
                        <button type="button" wire:click="setJadwalStatus('{{ $tab['key'] }}')" @class([
                            'ds-focus inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-medium transition',
                            'border-primary bg-primary/10 text-primary' => $jadwal_status === $tab['key'],
                            'border-border text-text-secondary hover:text-text-primary dark:border-slate-700' => $jadwal_status !== $tab['key'],
                        ])>
                            {{ $tab['label'] }}
                            <span class="font-semibold">{{ number_format($tab['count']) }}</span>
                        </button>
                    @endforeach
                </div>
                @if ($hasFilters)
                    <x-ui.button variant="ghost" size="sm" icon="heroicon-o-x-mark" wire:click="resetFilters">Reset filter</x-ui.button>
                @endif
            </div>
        </x-ui.card>

        <div wire:loading.delay class="mb-4 w-full">
            <x-ui.skeleton variant="table-row" :lines="5" />
        </div>

        <div wire:loading.remove.delay>
            <x-ui.table>
                <x-slot:head>
                    <tr>
                        <th class="{{ $th }}">No</th>
                        <th class="{{ $th }}"><button type="button" wire:click="sortBy('code')">Nomor Seminar {{ $sortIcon('code') }}</button></th>
                        <th class="{{ $th }}"><button type="button" wire:click="sortBy('date')">Tanggal {{ $sortIcon('date') }}</button></th>
                        <th class="{{ $th }}">Waktu</th>
                        <th class="{{ $th }}"><button type="button" wire:click="sortBy('location')">Lokasi {{ $sortIcon('location') }}</button></th>
                        <th class="{{ $th }}">Jumlah Peserta</th>
                        <th class="{{ $th }}"><button type="button" wire:click="sortBy('status')">Status {{ $sortIcon('status') }}</button></th>
                        <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-text-secondary">Aksi</th>
                    </tr>
                </x-slot:head>

                @if ($jadwals->count())
                    @foreach ($jadwals as $record)
                        <tr class="border-t border-border dark:border-slate-800" wire:key="jadwal-{{ $record->id }}">
                            <td class="px-4 py-3 text-sm text-text-secondary">{{ $jadwals->firstItem() + $loop->index }}</td>
                            <td class="px-4 py-3 text-sm">
                                <a href="{{ route('magang.seminar.jadwal.show', $record) }}" class="font-semibold text-primary hover:underline" wire:navigate>{{ $record->code }}</a>
                            </td>
                            <td class="px-4 py-3 text-sm font-medium">
                                {{ $record->date->translatedFormat('d M Y') }}
                                <span class="block text-xs font-normal text-text-secondary">{{ $record->date->translatedFormat('l') }}{{ $record->date->isToday() ? ' · Hari ini' : '' }}</span>
                            </td>
                            <td class="px-4 py-3 text-sm">{{ $record->timeRange() }}</td>
                            <td class="px-4 py-3 text-sm">{{ $record->location }}</td>
                            <td class="px-4 py-3 text-sm font-semibold">{{ number_format($record->peserta_count) }} <span class="font-normal text-text-secondary">peserta</span></td>
                            <td class="px-4 py-3"><x-ui.badge :variant="$record->status->color()">{{ $record->status->label() }}</x-ui.badge></td>
                            <td class="px-4 py-3 text-right">
                                <x-ui.button size="sm" variant="outline" icon="heroicon-o-eye" :href="route('magang.seminar.jadwal.show', $record)" wire:navigate>Detail</x-ui.button>
                            </td>
                        </tr>
                    @endforeach
                @else
                    <x-slot:empty>
                        <x-ui.empty-state title="Belum ada jadwal seminar" description="Belum ada jadwal seminar yang sesuai dengan filter." icon="heroicon-o-calendar-days">
                            @if ($canCreateSchedule)
                                <x-slot:actions>
                                    <x-ui.button size="sm" icon="heroicon-o-plus" :href="route('magang.seminar.jadwal.create')" wire:navigate>Jadwal Seminar</x-ui.button>
                                </x-slot:actions>
                            @endif
                        </x-ui.empty-state>
                    </x-slot:empty>
                @endif
            </x-ui.table>

            <div class="mt-4">
                {{ $jadwals->links() }}
            </div>
        </div>
    @endif
</div>
