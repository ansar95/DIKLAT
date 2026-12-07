<div>
    <x-layout.page-header
        :title="$title"
        :description="$description"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Magang'],
            ['label' => 'Orientasi'],
        ]"
    >
        @if ($canCreate)
            <x-slot:actions>
                <x-ui.button icon="heroicon-o-plus" :href="route('magang.orientasi.create')" wire:navigate>Jadwal Orientasi</x-ui.button>
            </x-slot:actions>
        @endif
    </x-layout.page-header>

    @php
        $th = 'px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary';
        $sortIcon = fn (string $column) => $sort === $column ? ($direction === 'asc' ? '↑' : '↓') : '';
        $statusTabs = array_merge(
            [['key' => '', 'label' => 'Semua', 'count' => $totalCount]],
            array_map(fn ($item) => ['key' => $item->value, 'label' => $item->label(), 'count' => (int) ($counts[$item->value] ?? 0)], $statuses),
        );
        $views = [
            'jadwal' => ['label' => 'Daftar Jadwal', 'icon' => 'heroicon-o-list-bullet', 'count' => null],
            'siap' => ['label' => 'Peserta Siap Orientasi', 'icon' => 'heroicon-o-user-group', 'count' => $summary['ready']],
            'kalender' => ['label' => 'Kalender', 'icon' => 'heroicon-o-calendar-days', 'count' => null],
        ];
        $hasFilters = $search !== '' || $date_from !== '' || $date_to !== '' || $status !== '';
        $cards = [
            ['label' => 'Jadwal Hari Ini', 'value' => $summary['today'], 'icon' => 'heroicon-o-calendar', 'tone' => 'primary', 'action' => 'showToday', 'change' => 'Tanpa jadwal dibatalkan'],
            ['label' => 'Peserta Terjadwal', 'value' => $summary['scheduled_participants'], 'icon' => 'heroicon-o-users', 'tone' => 'secondary', 'action' => "setStatus('scheduled')", 'change' => 'Jadwal berstatus Terjadwal'],
            ['label' => 'Belum Hadir', 'value' => $summary['not_present'], 'icon' => 'heroicon-o-clock', 'tone' => 'warning', 'action' => 'showToday', 'change' => 'Orientasi hari ini'],
            ['label' => 'Hadir', 'value' => $summary['present'], 'icon' => 'heroicon-o-check-circle', 'tone' => 'success', 'action' => 'showToday', 'change' => 'Orientasi hari ini'],
            ['label' => 'Jadwal Mendatang', 'value' => $summary['upcoming'], 'icon' => 'heroicon-o-calendar-days', 'tone' => 'primary', 'action' => 'showUpcoming', 'change' => 'Setelah hari ini'],
            ['label' => 'Siap Dijadwalkan', 'value' => $summary['ready'], 'icon' => 'heroicon-o-check-badge', 'tone' => 'success', 'action' => "setView('siap')", 'change' => 'Lunas, belum terjadwal'],
        ];
    @endphp

    <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-6">
        @foreach ($cards as $card)
            <button type="button" wire:click="{{ $card['action'] }}" class="ds-focus block w-full rounded-[var(--radius-lg)] text-left">
                <x-ui.statistic-card :label="$card['label']" :value="number_format($card['value'])" :icon="$card['icon']" :tone="$card['tone']" :change="$card['change']" />
            </button>
        @endforeach
    </div>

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
                @if ($item['count'] !== null)
                    <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold text-text-secondary dark:bg-slate-800">{{ number_format($item['count']) }}</span>
                @endif
            </button>
        @endforeach
    </div>

    @if ($view === 'jadwal')
        <x-ui.card class="mb-4" title="Filter & Pencarian">
            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-5">
                <div class="md:col-span-2">
                    <x-ui.search-box placeholder="Cari kode, judul, lokasi, nama peserta..." wire:model.live.debounce.400ms="search" />
                </div>
                <x-ui.select label="Status" wire:model.live="status">
                    <option value="">Semua status</option>
                    @foreach ($statuses as $item)
                        <option value="{{ $item->value }}">{{ $item->label() }}</option>
                    @endforeach
                </x-ui.select>
                <x-ui.input type="date" label="Tanggal Dari" wire:model.live="date_from" />
                <x-ui.input type="date" label="Tanggal Sampai" wire:model.live="date_to" />
            </div>
            <div class="mt-3 flex flex-wrap items-center justify-between gap-2">
                <div class="flex flex-wrap gap-1">
                    @foreach ($statusTabs as $tab)
                        <button type="button" wire:click="setStatus('{{ $tab['key'] }}')" @class([
                            'ds-focus inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-medium transition',
                            'border-primary bg-primary/10 text-primary' => $status === $tab['key'],
                            'border-border text-text-secondary hover:text-text-primary dark:border-slate-700' => $status !== $tab['key'],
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
                        <th class="{{ $th }}"><button type="button" wire:click="sortBy('code')">Kode {{ $sortIcon('code') }}</button></th>
                        <th class="{{ $th }}"><button type="button" wire:click="sortBy('date')">Tanggal {{ $sortIcon('date') }}</button></th>
                        <th class="{{ $th }}">Waktu</th>
                        <th class="{{ $th }}"><button type="button" wire:click="sortBy('location')">Lokasi {{ $sortIcon('location') }}</button></th>
                        <th class="{{ $th }}">Jumlah Peserta</th>
                        <th class="{{ $th }}"><button type="button" wire:click="sortBy('status')">Status {{ $sortIcon('status') }}</button></th>
                        <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-text-secondary">Aksi</th>
                    </tr>
                </x-slot:head>

                @if ($records->count())
                    @foreach ($records as $record)
                        <tr class="border-t border-border dark:border-slate-800" wire:key="orientasi-{{ $record->id }}">
                            <td class="px-5 py-3 text-sm text-text-secondary">{{ $records->firstItem() + $loop->index }}</td>
                            <td class="px-5 py-3 text-sm">
                                <a href="{{ route('magang.orientasi.show', $record) }}" class="font-semibold text-primary hover:underline" wire:navigate>{{ $record->code }}</a>
                                <p class="max-w-[16rem] truncate text-xs text-text-secondary">{{ $record->title }}</p>
                            </td>
                            <td class="px-5 py-3 text-sm font-medium">
                                {{ $record->date->translatedFormat('d M Y') }}
                                <span class="block text-xs font-normal text-text-secondary">{{ $record->date->translatedFormat('l') }}{{ $record->date->isToday() ? ' · Hari ini' : '' }}</span>
                            </td>
                            <td class="px-5 py-3 text-sm">{{ $record->timeRange() }}</td>
                            <td class="px-5 py-3 text-sm">{{ $record->location }}</td>
                            <td class="px-5 py-3 text-sm font-semibold">{{ number_format($record->peserta_count) }} <span class="font-normal text-text-secondary">peserta</span></td>
                            <td class="px-5 py-3"><x-ui.badge :variant="$record->status->color()">{{ $record->status->label() }}</x-ui.badge></td>
                            <td class="px-5 py-3 text-right">
                                <x-ui.button size="sm" variant="outline" icon="heroicon-o-eye" :href="route('magang.orientasi.show', $record)" wire:navigate>Detail</x-ui.button>
                            </td>
                        </tr>
                    @endforeach
                @else
                    <x-slot:empty>
                        <x-ui.empty-state title="Belum ada jadwal orientasi" description="Belum ada jadwal orientasi yang sesuai dengan filter." icon="heroicon-o-calendar-days">
                            @if ($canCreate)
                                <x-slot:actions>
                                    <x-ui.button size="sm" icon="heroicon-o-plus" :href="route('magang.orientasi.create')" wire:navigate>Jadwal Orientasi</x-ui.button>
                                </x-slot:actions>
                            @endif
                        </x-ui.empty-state>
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
                    <x-ui.search-box placeholder="Cari nama, nomor registrasi, institusi..." wire:model.live.debounce.400ms="search" />
                </div>
                @if ($canSchedule)
                    <div class="flex items-center gap-3">
                        <span class="text-sm text-text-secondary"><strong class="text-text-primary dark:text-white">{{ count($readySelected) }}</strong> dipilih</span>
                        <x-ui.button icon="heroicon-o-calendar-days" wire:click="openAssign" :disabled="count($readySelected) === 0">Tambahkan ke Jadwal</x-ui.button>
                    </div>
                @endif
            </div>
            <p class="mt-3 text-sm text-text-secondary">Peserta lolos verifikasi dan lunas yang belum terjadwal, termasuk yang perlu dijadwalkan ulang karena tidak hadir. Peserta dari institusi berbeda dapat digabung dalam satu jadwal.</p>
        </x-ui.card>

        <div wire:loading.delay class="mb-4 w-full">
            <x-ui.skeleton variant="table-row" :lines="5" />
        </div>

        <div wire:loading.remove.delay>
            <x-ui.table>
                <x-slot:head>
                    <tr>
                        @if ($canSchedule)<th class="w-10 px-5 py-3"></th>@endif
                        <th class="{{ $th }}">No</th>
                        <th class="{{ $th }}">Registrasi</th>
                        <th class="{{ $th }}">Nama</th>
                        <th class="{{ $th }}">Institusi</th>
                        <th class="{{ $th }}">Program Studi</th>
                        <th class="{{ $th }}">Status Pembayaran</th>
                        <th class="{{ $th }}">Status Orientasi</th>
                        @if ($canSchedule)<th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-text-secondary">Aksi</th>@endif
                    </tr>
                </x-slot:head>

                @if ($readyPeserta->count())
                    @foreach ($readyPeserta as $peserta)
                        <tr class="border-t border-border dark:border-slate-800" wire:key="siap-{{ $peserta->id }}">
                            @if ($canSchedule)
                                <td class="px-5 py-3">
                                    <input type="checkbox" value="{{ $peserta->id }}" wire:model.live="readySelected" class="h-4 w-4 rounded border-border text-primary focus:ring-primary/30" aria-label="Pilih {{ $peserta->full_name }}">
                                </td>
                            @endif
                            <td class="px-5 py-3 text-sm text-text-secondary">{{ $readyPeserta->firstItem() + $loop->index }}</td>
                            <td class="px-5 py-3 text-sm">
                                <a href="{{ route('magang.peserta.show', $peserta) }}" class="font-semibold text-primary hover:underline" wire:navigate>{{ $peserta->registration_number }}</a>
                            </td>
                            <td class="px-5 py-3 text-sm font-medium">{{ $peserta->full_name }}</td>
                            <td class="px-5 py-3 text-sm">{{ $peserta->suratMasuk?->campus?->name ?? '—' }}</td>
                            <td class="px-5 py-3 text-sm">{{ $peserta->studyProgram?->name ?? '—' }}</td>
                            <td class="px-5 py-3"><x-ui.badge :variant="$peserta->tagihanAktif?->status?->color() ?? 'gray'">{{ $peserta->tagihanAktif?->status?->label() ?? '—' }}</x-ui.badge></td>
                            <td class="px-5 py-3">
                                <x-ui.badge :variant="$peserta->orientationStatus()->color()">{{ $peserta->orientationStatus()->label() }}</x-ui.badge>
                                @if ($peserta->orientationStatus() === \App\Support\Enums\MagangPesertaOrientasiStatus::Absent)
                                    <span class="mt-1 block text-xs text-amber-700 dark:text-amber-300">Perlu dijadwalkan ulang</span>
                                @endif
                            </td>
                            @if ($canSchedule)
                                <td class="px-5 py-3 text-right">
                                    <x-ui.button size="sm" variant="outline" icon="heroicon-o-calendar-days" wire:click="openAssign('{{ $peserta->id }}')">Jadwalkan</x-ui.button>
                                </td>
                            @endif
                        </tr>
                    @endforeach
                @else
                    <x-slot:empty>
                        <x-ui.empty-state title="Tidak ada peserta siap orientasi" description="Peserta muncul di sini setelah pembayaran dinyatakan lunas." icon="heroicon-o-user-group" />
                    </x-slot:empty>
                @endif
            </x-ui.table>

            <div class="mt-4">
                {{ $readyPeserta->links() }}
            </div>
        </div>

        {{-- Modal tambahkan peserta terpilih ke jadwal --}}
        <div x-data="{ open: @entangle('showAssign') }" x-cloak>
            <template x-teleport="body">
                <div x-show="open" x-transition.opacity class="fixed inset-0 z-[var(--ds-z-modal)] flex items-end justify-center p-4 sm:items-center" role="dialog" aria-modal="true">
                    <div class="ds-overlay" @click="$wire.closeAssign()"></div>
                    <div class="relative z-20 w-full max-w-lg" @click.stop>
                        <div class="ds-card overflow-hidden shadow-elevated">
                            <div class="border-b border-border/80 px-5 py-4 dark:border-slate-800">
                                <h2 class="text-lg font-semibold">Tambahkan ke Jadwal Orientasi</h2>
                                <p class="text-sm text-text-secondary">{{ count($readySelected) }} peserta dipilih</p>
                            </div>
                            <div class="space-y-4 px-5 py-4 text-sm">
                                @if ($assignOptions->isEmpty())
                                    <x-ui.empty-state title="Belum ada jadwal aktif" description="Buat jadwal orientasi terlebih dahulu." icon="heroicon-o-calendar-days">
                                        @if ($canCreate)
                                            <x-slot:actions>
                                                <x-ui.button size="sm" icon="heroicon-o-plus" :href="route('magang.orientasi.create')" wire:navigate>Jadwal Orientasi</x-ui.button>
                                            </x-slot:actions>
                                        @endif
                                    </x-ui.empty-state>
                                @else
                                    <x-ui.select label="Jadwal Orientasi" wire:model="assignTargetId" required :error="$errors->first('assignTargetId')">
                                        <option value="">Pilih jadwal</option>
                                        @foreach ($assignOptions as $option)
                                            <option value="{{ $option->id }}">{{ $option->code }} · {{ $option->date->translatedFormat('d M Y') }} {{ $option->startTime() }}–{{ $option->endTime() }} · {{ $option->location }} ({{ $option->status->label() }}, {{ $option->peserta_count }} peserta)</option>
                                        @endforeach
                                    </x-ui.select>
                                    <p class="text-xs text-text-secondary">Semua peserta ditambahkan sekaligus. Bila ada peserta yang tidak memenuhi syarat, tidak ada peserta yang ditambahkan.</p>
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
        <x-ui.card :padding="false">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-border/80 px-5 py-4 dark:border-slate-800">
                <h2 class="text-base font-semibold">{{ $monthLabel }}</h2>
                <div class="flex items-center gap-2">
                    <x-ui.button size="sm" variant="outline" icon="heroicon-o-chevron-left" wire:click="changeMonth(-1)">Sebelumnya</x-ui.button>
                    <x-ui.button size="sm" variant="ghost" wire:click="$set('month', '{{ now()->format('Y-m') }}')">Bulan ini</x-ui.button>
                    <x-ui.button size="sm" variant="outline" icon="heroicon-o-chevron-right" iconPosition="right" wire:click="changeMonth(1)">Berikutnya</x-ui.button>
                </div>
            </div>
            <div class="overflow-x-auto">
                <div class="grid min-w-[720px] grid-cols-7 text-sm">
                    @foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $dayName)
                        <div class="border-b border-border bg-slate-50 px-3 py-2 text-xs font-semibold uppercase tracking-wide text-text-secondary dark:border-slate-800 dark:bg-slate-900">{{ $dayName }}</div>
                    @endforeach
                    @foreach ($calendarWeeks as $week)
                        @foreach ($week as $day)
                            <div @class([
                                'min-h-[110px] border-b border-r border-border p-2 dark:border-slate-800',
                                'bg-slate-50/60 text-text-secondary dark:bg-slate-900/40' => ! $day['inMonth'],
                            ]) wire:key="cal-{{ $day['date']->format('Ymd') }}">
                                <div @class([
                                    'mb-1 inline-flex h-6 w-6 items-center justify-center rounded-full text-xs font-semibold',
                                    'bg-primary text-white' => $day['isToday'],
                                ])>{{ $day['date']->day }}</div>
                                <div class="space-y-1">
                                    @foreach ($day['items'] as $item)
                                        @php
                                            $tone = [
                                                'draft' => 'border-slate-300 bg-slate-50 text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200',
                                                'scheduled' => 'border-sky-200 bg-sky-50 text-sky-800 dark:border-sky-900 dark:bg-sky-950/40 dark:text-sky-200',
                                                'completed' => 'border-green-200 bg-green-50 text-green-800 dark:border-green-900 dark:bg-green-950/40 dark:text-green-200',
                                                'cancelled' => 'border-red-200 bg-red-50 text-red-700 line-through dark:border-red-900 dark:bg-red-950/40 dark:text-red-300',
                                            ][$item->status->value] ?? '';
                                        @endphp
                                        <a href="{{ route('magang.orientasi.show', $item) }}" wire:navigate class="block rounded-md border px-1.5 py-1 text-[11px] leading-tight hover:shadow-sm {{ $tone }}" title="{{ $item->title }} · {{ $item->location }}">
                                            <span class="font-semibold">{{ str_replace(':', '.', $item->startTime()) }}</span> · {{ $item->code }}
                                            <span class="block truncate">{{ $item->peserta_count }} peserta · {{ $item->location }}</span>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    @endforeach
                </div>
            </div>
            <div class="flex flex-wrap gap-3 px-5 py-3 text-xs text-text-secondary">
                @foreach ($statuses as $item)
                    <span class="inline-flex items-center gap-1.5"><x-ui.badge size="sm" :variant="$item->color()">{{ $item->label() }}</x-ui.badge></span>
                @endforeach
            </div>
        </x-ui.card>
    @endif
</div>
