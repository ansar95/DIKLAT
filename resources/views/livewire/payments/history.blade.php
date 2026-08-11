<div>
    <x-layout.page-header
        :title="$title"
        :description="$description"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Pembayaran', 'url' => route('payments.index')],
            ['label' => 'Riwayat'],
        ]"
    >
        <x-slot:actions>
            <x-ui.button variant="outline" :href="route('payments.awaiting')" wire:navigate>Menunggu Pembayaran</x-ui.button>
        </x-slot:actions>
    </x-layout.page-header>

    <x-ui.card class="mb-4" title="Filter & Pencarian">
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            <div class="xl:col-span-2">
                <x-ui.search-box placeholder="Cari nomor invoice, registrasi, atau pemohon..." wire:model.live.debounce.400ms="search" />
            </div>
            <x-ui.select label="Status" wire:model.live="status">
                <option value="">Semua status</option>
                @foreach ($statusOptions as $option)
                    <option value="{{ $option['value'] }}">{{ $option['label'] }}</option>
                @endforeach
            </x-ui.select>
        </div>
    </x-ui.card>

    <div wire:loading.delay class="mb-4">
        <x-ui.skeleton variant="table-row" :lines="5" />
    </div>

    <div wire:loading.remove.delay>
        <x-ui.table>
            <x-slot:head>
                <tr>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Nomor Invoice</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Nomor Registrasi</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">
                        <button type="button" wire:click="sortBy('transfer_amount')">Nominal</button>
                    </th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">
                        <button type="button" wire:click="sortBy('transfer_date')">Tanggal Transfer</button>
                    </th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Status</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">
                        <button type="button" wire:click="sortBy('submitted_at')">Tanggal Upload</button>
                    </th>
                    <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-text-secondary">Aksi</th>
                </tr>
            </x-slot:head>

            @if ($records->count())
                @foreach ($records as $record)
                    <tr class="border-t border-border dark:border-slate-800" wire:key="history-{{ $record->id }}">
                        <td class="px-5 py-3">
                            <a href="{{ route('payments.show', $record->invoice_id) }}" class="text-sm font-semibold text-primary hover:underline" wire:navigate>
                                {{ $record->invoice?->invoice_number }}
                            </a>
                        </td>
                        <td class="px-5 py-3 text-sm">{{ $record->application?->displayNumber() }}</td>
                        <td class="px-5 py-3 text-sm font-semibold">{{ $record->formattedAmount() }}</td>
                        <td class="px-5 py-3 text-sm">{{ $record->transfer_date?->format('d/m/Y') }}</td>
                        <td class="px-5 py-3">
                            <x-ui.badge :variant="$record->status?->color() ?? 'gray'">{{ $record->status?->label() }}</x-ui.badge>
                        </td>
                        <td class="px-5 py-3 text-sm text-text-secondary">{{ $record->submitted_at?->format('d/m/Y H:i') }}</td>
                        <td class="px-5 py-3 text-right">
                            <x-ui.icon-button
                                icon="heroicon-o-eye"
                                label="Detail"
                                variant="ghost"
                                size="sm"
                                :href="route('payments.show', $record->invoice_id)"
                            />
                        </td>
                    </tr>
                @endforeach
            @else
                <tr>
                    <td colspan="7" class="px-5 py-10">
                        <x-ui.empty-state
                            title="Belum ada riwayat pembayaran"
                            description="Pembayaran yang sudah diunggah akan tampil di sini."
                            icon="heroicon-o-receipt-percent"
                        />
                    </td>
                </tr>
            @endif
        </x-ui.table>

        <div class="mt-4">
            {{ $records->links() }}
        </div>
    </div>
</div>
