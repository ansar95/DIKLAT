<div>
    <x-layout.page-header
        :title="$title"
        :description="$description"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Magang'],
            ['label' => 'Penetapan Tarif'],
        ]"
    >
        @if ($canManageMaster)
            <x-slot:actions>
                <x-ui.button variant="outline" icon="heroicon-o-banknotes" :href="route('master-data.tariffs', ['kategori' => 'internship'])" wire:navigate>Master Tarif Magang</x-ui.button>
            </x-slot:actions>
        @endif
    </x-layout.page-header>

    @php
        $th = 'px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary';
        $sortIcon = fn (string $column) => $sort === $column ? ($direction === 'asc' ? '↑' : '↓') : '';
        $pending = \App\Repositories\MagangTagihanRepository::TARIFF_PENDING;
        $determined = \App\Repositories\MagangTagihanRepository::TARIFF_DETERMINED;
        $tabs = [
            ['key' => $pending, 'label' => 'Belum Ditetapkan', 'count' => $counts[$pending]],
            ['key' => $determined, 'label' => 'Sudah Ditetapkan', 'count' => $counts[$determined]],
            ['key' => '', 'label' => 'Semua Lolos Verifikasi', 'count' => $counts[$pending] + $counts[$determined]],
        ];
    @endphp

    <div class="mb-6 grid gap-4 sm:grid-cols-2">
        <button type="button" wire:click="setTariffStatus('{{ $pending }}')" class="ds-focus block w-full rounded-[var(--radius-lg)] text-left">
            <x-ui.statistic-card label="Belum Ditetapkan" :value="number_format($counts[$pending])" icon="heroicon-o-clock" tone="warning" />
        </button>
        <button type="button" wire:click="setTariffStatus('{{ $determined }}')" class="ds-focus block w-full rounded-[var(--radius-lg)] text-left">
            <x-ui.statistic-card label="Sudah Ditetapkan" :value="number_format($counts[$determined])" icon="heroicon-o-document-check" tone="success" />
        </button>
    </div>

    <div class="mb-4 flex gap-1 overflow-x-auto border-b border-border/80 dark:border-slate-800" role="tablist">
        @foreach ($tabs as $tab)
            <button
                type="button"
                role="tab"
                wire:click="setTariffStatus('{{ $tab['key'] }}')"
                aria-selected="{{ $tariffStatus === $tab['key'] ? 'true' : 'false' }}"
                @class([
                    'ds-focus inline-flex shrink-0 items-center gap-2 border-b-2 px-4 py-2.5 text-sm font-medium transition',
                    'border-primary text-primary' => $tariffStatus === $tab['key'],
                    'border-transparent text-text-secondary hover:text-text-primary dark:hover:text-slate-200' => $tariffStatus !== $tab['key'],
                ])
            >
                {{ $tab['label'] }}
                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold text-text-secondary dark:bg-slate-800">{{ number_format($tab['count']) }}</span>
            </button>
        @endforeach
    </div>

    <x-ui.card class="mb-4" title="Filter & Pencarian">
        <div class="grid gap-4 md:grid-cols-3">
            <div class="md:col-span-2">
                <x-ui.search-box placeholder="Cari nama, NIM, nomor registrasi, institusi, atau nomor surat..." wire:model.live.debounce.400ms="search" />
            </div>
            <x-ui.select label="Institusi / Kampus" wire:model.live="campus_id">
                <option value="">Semua institusi</option>
                @foreach ($campuses as $campus)
                    <option value="{{ $campus->id }}">{{ $campus->name }}</option>
                @endforeach
            </x-ui.select>
        </div>
        @if ($search !== '' || $campus_id !== '')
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
                    <th class="{{ $th }}">Institusi</th>
                    <th class="{{ $th }}">Program Studi</th>
                    <th class="{{ $th }}"><button type="button" wire:click="sortBy('verified_at')">Tanggal Verifikasi {{ $sortIcon('verified_at') }}</button></th>
                    <th class="{{ $th }}">Status Tarif</th>
                    <th class="{{ $th }}">Tagihan</th>
                    <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-text-secondary">Aksi</th>
                </tr>
            </x-slot:head>

            @if ($records->count())
                @foreach ($records as $record)
                    @php $tagihan = $record->tagihanAktif; @endphp
                    <tr class="border-t border-border dark:border-slate-800" wire:key="tarif-{{ $record->id }}">
                        <td class="px-5 py-3 text-sm text-text-secondary">{{ $records->firstItem() + $loop->index }}</td>
                        <td class="px-5 py-3 text-sm font-semibold">{{ $record->registration_number }}</td>
                        <td class="px-5 py-3 text-sm">
                            <p class="font-medium">{{ $record->full_name }}</p>
                            <p class="text-xs text-text-secondary">{{ $record->nim ? 'NIM '.$record->nim : ($record->educationLevel?->name ?? '') }}</p>
                        </td>
                        <td class="px-5 py-3 text-sm">{{ $record->suratMasuk?->campus?->name ?? '—' }}</td>
                        <td class="px-5 py-3 text-sm">{{ $record->studyProgram?->name ?? '—' }}</td>
                        <td class="px-5 py-3 text-sm">{{ $record->verified_at?->translatedFormat('d M Y') ?? '—' }}</td>
                        <td class="px-5 py-3">
                            @if ($tagihan)
                                <x-ui.badge variant="success">SUDAH DITETAPKAN</x-ui.badge>
                            @else
                                <x-ui.badge variant="warning">BELUM DITETAPKAN</x-ui.badge>
                            @endif
                        </td>
                        <td class="px-5 py-3 text-sm">
                            @if ($tagihan)
                                <p class="font-medium">{{ $tagihan->invoice_number }}</p>
                                <p class="text-xs text-text-secondary">{{ $tagihan->formattedAmount() }} · <span class="font-medium">{{ $tagihan->status->label() }}</span></p>
                            @else
                                <span class="text-text-secondary">—</span>
                            @endif
                        </td>
                        <td class="px-5 py-3 text-right">
                            @if ($tagihan)
                                <x-ui.button size="sm" variant="outline" icon="heroicon-o-document-text" :href="route('magang.tagihan.show', $tagihan)" wire:navigate>Lihat Tagihan</x-ui.button>
                            @else
                                @can('determine', \App\Models\Magang\MagangTagihan::class)
                                    <x-ui.button size="sm" icon="heroicon-o-banknotes" :href="route('magang.tarif.create', $record)" wire:navigate>Tetapkan Tarif</x-ui.button>
                                @else
                                    <span class="text-xs text-text-secondary">Menunggu penetapan</span>
                                @endcan
                            @endif
                        </td>
                    </tr>
                @endforeach
            @else
                <x-slot:empty>
                    <x-ui.empty-state
                        title="Tidak ada peserta"
                        :description="$tariffStatus === $pending ? 'Seluruh peserta yang lolos verifikasi sudah memiliki tarif.' : 'Belum ada peserta yang sesuai dengan filter.'"
                        icon="heroicon-o-banknotes"
                    />
                </x-slot:empty>
            @endif
        </x-ui.table>

        <div class="mt-4">
            {{ $records->links() }}
        </div>
    </div>
</div>
