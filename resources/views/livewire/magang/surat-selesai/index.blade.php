<div>
    <x-layout.page-header
        :title="$title"
        :description="$description"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Magang'],
            ['label' => 'Surat Selesai Magang'],
        ]"
    >
        @if (auth()->user()->isSuperAdmin() || auth()->user()->hasEffectivePermission('master_data.manage'))
            <x-slot:actions>
                <x-ui.button variant="outline" icon="heroicon-o-document-text" :href="route('master-data.letter-templates')" wire:navigate>Master Template Surat</x-ui.button>
            </x-slot:actions>
        @endif
    </x-layout.page-header>

    @php
        $th = 'px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary';
        $sortIcon = fn (string $column) => $sort === $column ? ($direction === 'asc' ? '▲' : '▼') : '';
        $hasFilters = $search !== '' || $registration_number !== '' || $name !== '' || $campus_id !== '' || $study_program_id !== ''
            || $eligibility !== '' || $letter_status !== '' || $year !== '' || $date_from !== '' || $date_to !== '';
        $renderer = app(\App\Services\Magang\MagangSuratSelesaiRenderer::class);
        $cards = [
            ['key' => 'total', 'label' => 'Total Surat', 'icon' => 'heroicon-o-document-duplicate', 'tone' => 'primary', 'change' => 'Seluruh surat bernomor (termasuk dibatalkan)', 'active' => false],
            ['key' => 'waiting', 'label' => 'Menunggu Penerbitan', 'icon' => 'heroicon-o-clock', 'tone' => 'secondary', 'change' => 'Memenuhi syarat, belum terbit', 'active' => $eligibility === 'eligible' && $letter_status === ''],
            ['key' => 'issued', 'label' => 'Sudah Terbit', 'icon' => 'heroicon-o-check-badge', 'tone' => 'success', 'change' => 'Surat aktif yang berlaku', 'active' => $letter_status === 'issued' && $eligibility === ''],
            ['key' => 'not_eligible', 'label' => 'Belum Memenuhi Syarat', 'icon' => 'heroicon-o-exclamation-triangle', 'tone' => 'warning', 'change' => 'Masih ada tahap yang belum selesai', 'active' => $eligibility === 'not_eligible' && $letter_status === ''],
        ];
    @endphp

    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($cards as $card)
            <button type="button" wire:click="applyCard('{{ $card['key'] }}')" @class([
                'ds-focus block w-full rounded-[var(--radius-lg)] text-left',
                'ring-2 ring-primary/40' => $card['active'],
            ])>
                <x-ui.statistic-card :label="$card['label']" :value="number_format($summary[$card['key']])" :icon="$card['icon']" :tone="$card['tone']" :change="$card['change']" />
            </button>
        @endforeach
    </div>

    <x-ui.card class="mb-4" title="Filter & Pencarian">
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
            <div class="md:col-span-2">
                <x-ui.search-box placeholder="Cari nama, NIM, nomor registrasi, atau institusi..." wire:model.live.debounce.400ms="search" />
            </div>
            <x-ui.input label="Nomor Registrasi" wire:model.live.debounce.400ms="registration_number" placeholder="MAG-2026-..." />
            <x-ui.input label="Nama Peserta" wire:model.live.debounce.400ms="name" />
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
            <x-ui.select label="Status Kelayakan" wire:model.live="eligibility">
                <option value="">Semua</option>
                <option value="eligible">Memenuhi Syarat</option>
                <option value="not_eligible">Belum Memenuhi Syarat</option>
            </x-ui.select>
            <x-ui.select label="Status Surat" wire:model.live="letter_status">
                <option value="">Semua</option>
                <option value="none">Belum Dibuat</option>
                <option value="draft">Draft</option>
                <option value="ready">Siap Diterbitkan</option>
                <option value="issued">Diterbitkan</option>
                <option value="cancelled">Dibatalkan</option>
            </x-ui.select>
            <x-ui.select label="Tahun Surat" wire:model.live="year">
                <option value="">Semua tahun</option>
                @foreach ($years as $option)
                    <option value="{{ $option }}">{{ $option }}</option>
                @endforeach
            </x-ui.select>
            <x-ui.input type="date" label="Tanggal Surat Dari" wire:model.live="date_from" />
            <x-ui.input type="date" label="Tanggal Surat Sampai" wire:model.live="date_to" />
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
                    <th class="{{ $th }}"><button type="button" wire:click="sortBy('registration_number')">NoReg {{ $sortIcon('registration_number') }}</button></th>
                    <th class="{{ $th }}"><button type="button" wire:click="sortBy('full_name')">Nama {{ $sortIcon('full_name') }}</button></th>
                    <th class="{{ $th }}">Institusi</th>
                    <th class="{{ $th }}">Prodi</th>
                    <th class="{{ $th }}">Periode Magang</th>
                    <th class="{{ $th }}">Status Kelayakan</th>
                    <th class="{{ $th }}">Status Surat</th>
                    <th class="{{ $th }}">Nomor Surat</th>
                    <th class="{{ $th }}">Tanggal Surat</th>
                    <th class="{{ $th }}">Penandatangan</th>
                    <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-text-secondary">Aksi</th>
                </tr>
            </x-slot:head>

            @if ($records->count())
                @foreach ($records as $item)
                    @php
                        $check = $eligibilityService->canIssueCertificate($item);
                        $active = $item->suratSelesaiAktif;
                        $latest = $item->suratSelesai->first();
                        $shown = $active ?? $latest;
                        $display = $eligibilityService->displayStatus($check['eligible'], $active, $latest);
                        $period = $renderer->period($item);
                    @endphp
                    <tr class="border-t border-border align-top dark:border-slate-800" wire:key="sksm-{{ $item->id }}">
                        <td class="px-4 py-3 text-sm text-text-secondary">{{ $records->firstItem() + $loop->index }}</td>
                        <td class="px-4 py-3 text-sm">
                            <a href="{{ route('magang.surat-selesai.show', $item) }}" class="font-semibold text-primary hover:underline" wire:navigate>{{ $item->registration_number ?? '-' }}</a>
                        </td>
                        <td class="px-4 py-3 text-sm font-medium">{{ $item->full_name }}</td>
                        <td class="px-4 py-3 text-sm">{{ $item->suratMasuk?->campus?->name ?? '-' }}</td>
                        <td class="px-4 py-3 text-sm">{{ $item->studyProgram?->name ?? '-' }}</td>
                        <td class="px-4 py-3 text-sm whitespace-nowrap">
                            @if ($period['start'] && $period['end'])
                                {{ \App\Models\Magang\MagangPenempatan::formatRange($period['start'], $period['end']) }}
                                <span class="block text-xs text-text-secondary">{{ $period['days'] }} hari</span>
                            @else
                                —
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            @if ($check['eligible'])
                                <x-ui.badge variant="success">Memenuhi Syarat</x-ui.badge>
                            @else
                                <x-ui.badge variant="warning">Belum Memenuhi</x-ui.badge>
                                <span class="mt-1 block max-w-[14rem] text-xs text-text-secondary">{{ \Illuminate\Support\Str::after($check['reason'], 'karena ') }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <x-ui.badge :variant="$display['color']">{{ $display['label'] }}</x-ui.badge>
                            @if ($active?->isPending())
                                <span class="mt-1 block text-xs text-text-secondary">{{ $active->status->label() }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-sm font-medium whitespace-nowrap">{{ $shown?->nomor_surat ?? '—' }}</td>
                        <td class="px-4 py-3 text-sm whitespace-nowrap">{{ $shown?->tanggal_surat ? \App\Support\IndonesianDate::long($shown->tanggal_surat) : '—' }}</td>
                        <td class="px-4 py-3 text-sm">{{ $shown?->nomor_surat ? $shown->signatoryName() : '—' }}</td>
                        <td class="px-4 py-3 text-right">
                            <div class="flex flex-wrap justify-end gap-2">
                                @if ($active?->isIssued())
                                    @can('download', $active)
                                        <x-ui.button size="sm" variant="ghost" icon="heroicon-o-arrow-down-tray" :href="route('magang.surat-selesai.download', $active)">PDF</x-ui.button>
                                    @endcan
                                @endif
                                <x-ui.button size="sm" variant="outline" icon="heroicon-o-document-check" :href="route('magang.surat-selesai.show', $item)" wire:navigate>
                                    {{ $display['key'] === 'ready' ? 'Terbitkan' : 'Detail' }}
                                </x-ui.button>
                            </div>
                        </td>
                    </tr>
                @endforeach
            @else
                <x-slot:empty>
                    <x-ui.empty-state
                        title="{{ $hasFilters ? 'Tidak ada peserta yang sesuai dengan filter.' : 'Belum ada peserta yang siap diterbitkan Surat Keterangan Selesai Magang.' }}"
                        description="Peserta akan muncul di sini setelah seluruh proses magang dan penilaian selesai."
                        icon="heroicon-o-document-check"
                    />
                </x-slot:empty>
            @endif
        </x-ui.table>

        <div class="mt-4">
            {{ $records->links() }}
        </div>
    </div>
</div>
