<div>
    <x-layout.page-header
        :title="$title"
        :description="$description"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Magang'],
            ['label' => 'Lembar Pemantauan'],
        ]"
    >
        <x-slot:actions>
            @can('viewAny', \App\Models\Master\MonitoringAspect::class)
                <x-ui.button variant="outline" icon="heroicon-o-adjustments-horizontal" :href="route('master-data.monitoring-aspects')" wire:navigate>Aspek Pemantauan</x-ui.button>
            @endcan
            @if ($canRecord)
                <x-ui.button icon="heroicon-o-pencil-square" wire:click="openRecord">Catat Monitoring</x-ui.button>
            @endif
        </x-slot:actions>
    </x-layout.page-header>

    @php
        $th = 'px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary';
        $sortIcon = fn (string $column) => $sort === $column ? ($direction === 'asc' ? '↑' : '↓') : '';
        $hasFilters = $search !== '' || $status !== '' || $campus_id !== '' || $ruangan_id !== '' || $ci_id !== '' || $date !== '' || $period_number !== '';
        $cards = [
            ['label' => 'Total Periode', 'value' => $summary['total'], 'icon' => 'heroicon-o-rectangle-stack', 'tone' => 'primary', 'status' => '', 'change' => 'Periode penempatan yang dipantau'],
            ['label' => 'Belum Dinilai', 'value' => $summary['not_assessed'], 'icon' => 'heroicon-o-clock', 'tone' => 'warning', 'status' => 'not_assessed', 'change' => 'Belum ada monitoring'],
            ['label' => 'Dalam Proses', 'value' => $summary['in_progress'], 'icon' => 'heroicon-o-pencil-square', 'tone' => 'secondary', 'status' => 'in_progress', 'change' => 'Monitoring berjalan'],
            ['label' => 'Selesai', 'value' => $summary['completed'], 'icon' => 'heroicon-o-check-badge', 'tone' => 'success', 'status' => 'completed', 'change' => 'Lembar terkunci'],
            ['label' => 'Perlu Tindak Lanjut', 'value' => $summary['follow_up'], 'icon' => 'heroicon-o-exclamation-triangle', 'tone' => 'danger', 'status' => 'follow_up', 'change' => 'Ada catatan tindak lanjut'],
        ];
    @endphp

    @if ($scoped)
        <x-ui.alert type="info" class="mb-4">Anda melihat periode penempatan dengan Clinical Instructor yang terhubung ke akun Anda.</x-ui.alert>
    @endif

    <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-5">
        @foreach ($cards as $card)
            <button type="button" wire:click="setStatus('{{ $card['status'] }}')" @class([
                'ds-focus block w-full rounded-[var(--radius-lg)] text-left',
                'ring-2 ring-primary/40' => $card['status'] !== '' && $status === $card['status'],
            ])>
                <x-ui.statistic-card :label="$card['label']" :value="number_format($card['value'])" :icon="$card['icon']" :tone="$card['tone']" :change="$card['change']" />
            </button>
        @endforeach
    </div>

    <x-ui.card class="mb-4" title="Filter & Pencarian">
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
            <div class="md:col-span-2">
                <x-ui.search-box placeholder="Cari nama atau nomor registrasi..." wire:model.live.debounce.400ms="search" />
            </div>
            <x-ui.select label="Status" wire:model.live="status">
                <option value="">Semua status</option>
                @foreach ($statusFilters as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </x-ui.select>
            <x-ui.select label="Institusi" wire:model.live="campus_id">
                <option value="">Semua institusi</option>
                @foreach ($campuses as $campus)
                    <option value="{{ $campus->id }}">{{ $campus->name }}</option>
                @endforeach
            </x-ui.select>
            <x-ui.select label="Ruangan" wire:model.live="ruangan_id">
                <option value="">Semua ruangan</option>
                @foreach ($rooms as $room)
                    <option value="{{ $room->id }}">{{ $room->name }}</option>
                @endforeach
            </x-ui.select>
            <x-ui.select label="Clinical Instructor (CI)" wire:model.live="ci_id">
                <option value="">Semua CI</option>
                @foreach ($instructors as $instructor)
                    <option value="{{ $instructor->id }}">{{ $instructor->name }}</option>
                @endforeach
            </x-ui.select>
            <x-ui.select label="Periode" wire:model.live="period_number">
                <option value="">Semua periode</option>
                @for ($i = 1; $i <= $maxPeriod; $i++)
                    <option value="{{ $i }}">Periode {{ $i }}</option>
                @endfor
            </x-ui.select>
            <x-ui.input type="date" label="Berlangsung pada Tanggal" wire:model.live="date" />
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
                    <th class="{{ $th }}">Nomor Registrasi</th>
                    <th class="{{ $th }}">Nama</th>
                    <th class="{{ $th }}"><button type="button" wire:click="sortBy('period_number')">Periode {{ $sortIcon('period_number') }}</button></th>
                    <th class="{{ $th }}"><button type="button" wire:click="sortBy('start_date')">Tanggal Mulai {{ $sortIcon('start_date') }}</button></th>
                    <th class="{{ $th }}"><button type="button" wire:click="sortBy('end_date')">Tanggal Selesai {{ $sortIcon('end_date') }}</button></th>
                    <th class="{{ $th }}">Ruangan</th>
                    <th class="{{ $th }}">CI</th>
                    <th class="{{ $th }}">Jumlah Monitoring</th>
                    <th class="{{ $th }}">Status</th>
                    <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-text-secondary">Aksi</th>
                </tr>
            </x-slot:head>

            @if ($records->count())
                @foreach ($records as $item)
                    @php
                        $lembar = $item->lembarPemantauan;
                        $sheetStatus = $lembar?->status ?? \App\Support\Enums\MagangPemantauanStatus::NotAssessed;
                        $placementState = $item->effectiveStatus();
                    @endphp
                    <tr class="border-t border-border align-top dark:border-slate-800" wire:key="pemantauan-{{ $item->id }}">
                        <td class="px-4 py-3 text-sm text-text-secondary">{{ $records->firstItem() + $loop->index }}</td>
                        <td class="px-4 py-3 text-sm">
                            <a href="{{ route('magang.pemantauan.show', $item) }}" class="font-semibold text-primary hover:underline" wire:navigate>{{ $item->peserta?->registration_number ?? '—' }}</a>
                        </td>
                        <td class="px-4 py-3 text-sm">
                            <p class="font-medium">{{ $item->peserta?->full_name ?? '—' }}</p>
                            <p class="text-xs text-text-secondary">{{ $item->peserta?->suratMasuk?->campus?->name ?? '—' }}</p>
                        </td>
                        <td class="px-4 py-3 text-sm">
                            <p @class(['font-medium', 'line-through' => $item->isCancelled()])>{{ $item->periodLabel() }}</p>
                            <x-ui.badge size="sm" :variant="$placementState->color()">{{ $placementState->label() }}</x-ui.badge>
                        </td>
                        <td class="px-4 py-3 text-sm whitespace-nowrap">{{ $item->start_date->translatedFormat('d M Y') }}</td>
                        <td class="px-4 py-3 text-sm whitespace-nowrap">{{ $item->end_date->translatedFormat('d M Y') }}</td>
                        <td class="px-4 py-3 text-sm">{{ $item->ruangan?->name ?? '—' }}</td>
                        <td class="px-4 py-3 text-sm">{{ $item->ci?->name ?? '—' }}</td>
                        <td class="px-4 py-3 text-sm">
                            <span class="font-semibold">{{ $lembar?->entries_count ?? 0 }}</span> <span class="text-text-secondary">kali</span>
                        </td>
                        <td class="px-4 py-3">
                            <x-ui.badge :variant="$sheetStatus->color()">{{ $sheetStatus->label() }}</x-ui.badge>
                            @if (($lembar?->follow_up_count ?? 0) > 0)
                                <span class="mt-1 block text-xs font-medium text-red-700 dark:text-red-300">Perlu tindak lanjut ({{ $lembar->follow_up_count }})</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right">
                            <x-ui.button size="sm" variant="outline" icon="heroicon-o-clipboard-document-list" :href="route('magang.pemantauan.show', $item)" wire:navigate>{{ $lembar ? 'Buka Lembar' : 'Lihat' }}</x-ui.button>
                        </td>
                    </tr>
                @endforeach
            @else
                <x-slot:empty>
                    <x-ui.empty-state
                        title="Belum ada periode penempatan"
                        description="{{ $hasFilters ? 'Tidak ada periode yang sesuai dengan filter.' : 'Lembar pemantauan tersedia setelah peserta memiliki periode penempatan (menu Magang › Penempatan).' }}"
                        icon="heroicon-o-clipboard-document-list"
                    />
                </x-slot:empty>
            @endif
        </x-ui.table>

        <div class="mt-4">
            {{ $records->links() }}
        </div>
    </div>

    {{-- Modal catat monitoring berdasarkan tanggal --}}
    <div x-data="{ open: @entangle('showRecord') }" x-cloak>
        <template x-teleport="body">
            <div x-show="open" x-transition.opacity class="fixed inset-0 z-[var(--ds-z-modal)] flex items-end justify-center p-4 sm:items-center" role="dialog" aria-modal="true">
                <div class="ds-overlay" @click="$wire.closeRecord()"></div>
                <div class="relative z-20 w-full max-w-lg" @click.stop>
                    <div class="ds-card overflow-hidden shadow-elevated">
                        <div class="border-b border-border/80 px-5 py-4 dark:border-slate-800">
                            <h2 class="text-lg font-semibold">Catat Monitoring</h2>
                            <p class="text-sm text-text-secondary">Pilih peserta dan tanggal. Sistem menentukan periode, ruangan, dan CI dari data penempatan.</p>
                        </div>
                        <div class="space-y-4 px-5 py-4 text-sm">
                            <x-ui.input type="date" label="Tanggal Pemantauan" wire:model.live="record_date" required :max="now()->toDateString()" :error="$errors->first('record_date')" />
                            <div>
                                <x-ui.search-box placeholder="Cari nama, NIM, atau nomor registrasi..." wire:model.live.debounce.300ms="record_search" />
                                @error('record_peserta_id')<p class="ds-error">{{ $message }}</p>@enderror
                                <ul class="mt-2 max-h-64 divide-y divide-border overflow-y-auto rounded-[var(--radius-md)] border border-border dark:divide-slate-800 dark:border-slate-800">
                                    @forelse ($pesertaOptions as $option)
                                        @php
                                            $covering = $record_date !== '' ? $option->penempatan->first(fn ($p) => $p->covers(\Illuminate\Support\Carbon::parse($record_date))) : null;
                                        @endphp
                                        <li wire:key="opt-{{ $option->id }}">
                                            <button type="button" wire:click="selectPeserta('{{ $option->id }}')" @class([
                                                'flex w-full items-start justify-between gap-3 px-3 py-2 text-left transition hover:bg-slate-50 dark:hover:bg-slate-800/60',
                                                'bg-primary/5 ring-1 ring-inset ring-primary/40' => $record_peserta_id === $option->id,
                                            ])>
                                                <span>
                                                    <span class="block font-medium">{{ $option->full_name }}</span>
                                                    <span class="block text-xs text-text-secondary">{{ $option->registration_number }}{{ $option->nim ? ' · NIM '.$option->nim : '' }}</span>
                                                </span>
                                                <span class="text-right text-xs">
                                                    @if ($covering)
                                                        <span class="block font-medium text-green-700 dark:text-green-300">{{ $covering->periodLabel() }}</span>
                                                        <span class="block text-text-secondary">{{ $covering->ruangan?->name ?? '—' }} · {{ $covering->ci?->name ?? '—' }}</span>
                                                    @else
                                                        <span class="text-amber-700 dark:text-amber-300">Tidak ada periode pada tanggal ini</span>
                                                    @endif
                                                </span>
                                            </button>
                                        </li>
                                    @empty
                                        <li class="px-3 py-4 text-center text-text-secondary">Tidak ada peserta dengan periode penempatan{{ $record_search !== '' ? ' yang cocok' : '' }}.</li>
                                    @endforelse
                                </ul>
                            </div>
                        </div>
                        <div class="flex justify-end gap-2 border-t border-border/80 px-5 py-4 dark:border-slate-800">
                            <x-ui.button variant="ghost" wire:click="closeRecord">Batal</x-ui.button>
                            <x-ui.button icon="heroicon-o-arrow-right" iconPosition="right" wire:click="goRecord" wireTarget="goRecord" :disabled="$record_peserta_id === ''">Lanjut ke Lembar</x-ui.button>
                        </div>
                    </div>
                </div>
            </div>
        </template>
    </div>
</div>
