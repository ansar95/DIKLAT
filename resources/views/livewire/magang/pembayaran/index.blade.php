<div>
    <x-layout.page-header
        :title="$title"
        :description="$description"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Magang'],
            ['label' => 'Verifikasi Pembayaran'],
        ]"
    />

    @php
        $th = 'px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary';
        $sortIcon = fn (string $column) => $sort === $column ? ($direction === 'asc' ? '↑' : '↓') : '';
        $tabs = array_merge(
            array_map(fn ($item) => ['key' => $item->value, 'label' => $item->label(), 'count' => (int) ($counts[$item->value] ?? 0)], $statuses),
            [['key' => '', 'label' => 'Semua', 'count' => $totalCount]],
        );
        $hasFilters = $search !== '' || $campus_id !== '' || $date_from !== '' || $date_to !== '' || $amount_min !== '' || $amount_max !== '';
    @endphp

    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach (array_slice($statuses, 0, 4) as $item)
            <button type="button" wire:click="setStatus('{{ $item->value }}')" class="ds-focus block w-full rounded-[var(--radius-lg)] text-left">
                <x-ui.statistic-card :label="$item->label()" :value="number_format((int) ($counts[$item->value] ?? 0))" :icon="$item->icon()" :tone="$item->tone()" />
            </button>
        @endforeach
    </div>

    <div class="mb-4 flex gap-1 overflow-x-auto border-b border-border/80 dark:border-slate-800" role="tablist">
        @foreach ($tabs as $tab)
            <button
                type="button"
                role="tab"
                wire:click="setStatus('{{ $tab['key'] }}')"
                aria-selected="{{ $status === $tab['key'] ? 'true' : 'false' }}"
                @class([
                    'ds-focus inline-flex shrink-0 items-center gap-2 border-b-2 px-4 py-2.5 text-sm font-medium transition',
                    'border-primary text-primary' => $status === $tab['key'],
                    'border-transparent text-text-secondary hover:text-text-primary dark:hover:text-slate-200' => $status !== $tab['key'],
                ])
            >
                {{ $tab['label'] }}
                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold text-text-secondary dark:bg-slate-800">{{ number_format($tab['count']) }}</span>
            </button>
        @endforeach
    </div>

    <x-ui.card class="mb-4" title="Filter & Pencarian">
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-6">
            <div class="md:col-span-2">
                <x-ui.search-box placeholder="Cari invoice, nama, nomor registrasi, institusi..." wire:model.live.debounce.400ms="search" />
            </div>
            <x-ui.select label="Institusi / Kampus" wire:model.live="campus_id">
                <option value="">Semua institusi</option>
                @foreach ($campuses as $campus)
                    <option value="{{ $campus->id }}">{{ $campus->name }}</option>
                @endforeach
            </x-ui.select>
            <x-ui.input type="date" label="Transfer Dari" wire:model.live="date_from" />
            <x-ui.input type="date" label="Transfer Sampai" wire:model.live="date_to" />
            <div class="grid grid-cols-2 gap-2">
                <x-ui.input type="number" min="0" label="Nominal Min" wire:model.live.debounce.500ms="amount_min" />
                <x-ui.input type="number" min="0" label="Maks" wire:model.live.debounce.500ms="amount_max" />
            </div>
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
                    <th class="{{ $th }}"><button type="button" wire:click="sortBy('invoice_number')">Invoice {{ $sortIcon('invoice_number') }}</button></th>
                    <th class="{{ $th }}">Nomor Registrasi</th>
                    <th class="{{ $th }}">Nama</th>
                    <th class="{{ $th }}">Institusi</th>
                    <th class="{{ $th }}"><button type="button" wire:click="sortBy('amount')">Nominal Invoice {{ $sortIcon('amount') }}</button></th>
                    <th class="{{ $th }}">Nominal Transfer</th>
                    <th class="{{ $th }}">Tanggal Transfer</th>
                    <th class="{{ $th }}"><button type="button" wire:click="sortBy('status')">Status {{ $sortIcon('status') }}</button></th>
                    <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-text-secondary">Aksi</th>
                </tr>
            </x-slot:head>

            @if ($records->count())
                @foreach ($records as $record)
                    @php
                        $payment = $record->latestPembayaran;
                        $short = $payment && $payment->differenceFrom($record->amount) < 0;
                        $awaiting = $record->status === \App\Support\Enums\MagangTagihanStatus::AwaitingVerification;
                    @endphp
                    <tr class="border-t border-border dark:border-slate-800" wire:key="pembayaran-{{ $record->id }}">
                        <td class="px-5 py-3 text-sm text-text-secondary">{{ $records->firstItem() + $loop->index }}</td>
                        <td class="px-5 py-3 text-sm font-semibold">
                            <a href="{{ route('magang.tagihan.show', ['tagihan' => $record, 'dari' => 'pembayaran']) }}" class="text-primary hover:underline" wire:navigate>{{ $record->invoice_number }}</a>
                        </td>
                        <td class="px-5 py-3 text-sm">{{ $record->peserta?->registration_number }}</td>
                        <td class="px-5 py-3 text-sm font-medium">{{ $record->peserta?->full_name }}</td>
                        <td class="px-5 py-3 text-sm">{{ $record->peserta?->suratMasuk?->campus?->name ?? '—' }}</td>
                        <td class="px-5 py-3 text-sm font-medium">{{ $record->formattedAmount() }}</td>
                        <td class="px-5 py-3 text-sm">
                            @if ($payment)
                                <span @class(['font-medium', 'text-danger' => $short])>{{ $payment->formattedAmount() }}</span>
                                @if ($short)<span class="block text-xs text-danger">Kurang dari tagihan</span>@endif
                            @else
                                <span class="text-text-secondary">—</span>
                            @endif
                        </td>
                        <td class="px-5 py-3 text-sm">{{ $payment?->transfer_date?->translatedFormat('d M Y') ?? '—' }}</td>
                        <td class="px-5 py-3"><x-ui.badge :variant="$record->status->color()">{{ $record->status->label() }}</x-ui.badge></td>
                        <td class="px-5 py-3 text-right">
                            <x-ui.button size="sm" :variant="$awaiting ? 'primary' : 'outline'" icon="heroicon-o-clipboard-document-check" :href="route('magang.tagihan.show', ['tagihan' => $record, 'dari' => 'pembayaran'])" wire:navigate>
                                {{ $awaiting ? 'Verifikasi' : 'Lihat' }}
                            </x-ui.button>
                        </td>
                    </tr>
                @endforeach
            @else
                <x-slot:empty>
                    <x-ui.empty-state title="Tidak ada tagihan" description="Belum ada tagihan magang yang sesuai dengan filter." icon="heroicon-o-receipt-percent" />
                </x-slot:empty>
            @endif
        </x-ui.table>

        <div class="mt-4">
            {{ $records->links() }}
        </div>
    </div>
</div>
