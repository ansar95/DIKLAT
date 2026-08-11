<div>
    <x-layout.page-header
        :title="$title"
        :description="$description"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Pembayaran'],
        ]"
    >
        <x-slot:actions>
            <x-ui.button variant="outline" :href="route('payments.history')" wire:navigate>Riwayat Pembayaran</x-ui.button>
        </x-slot:actions>
    </x-layout.page-header>

    <x-ui.card class="mb-4" title="Filter & Pencarian">
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            <div class="xl:col-span-2">
                <x-ui.search-box placeholder="Cari nomor invoice, registrasi, atau pemohon..." wire:model.live.debounce.400ms="search" />
            </div>
            <x-ui.select label="Status Invoice" wire:model.live="status">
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
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">
                        <button type="button" wire:click="sortBy('invoice_number')">Nomor Invoice</button>
                    </th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Nomor Registrasi</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Nama Pemohon</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Jenis Layanan</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">
                        <button type="button" wire:click="sortBy('total_amount')">Total Tagihan</button>
                    </th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">
                        <button type="button" wire:click="sortBy('due_at')">Batas Bayar</button>
                    </th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Status</th>
                    <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-text-secondary">Aksi</th>
                </tr>
            </x-slot:head>

            @if ($records->count())
                @foreach ($records as $record)
                    <tr class="border-t border-border dark:border-slate-800" wire:key="pay-{{ $record->id }}">
                        <td class="px-5 py-3">
                            <a href="{{ route('payments.show', $record) }}" class="text-sm font-semibold text-primary hover:underline" wire:navigate>
                                {{ $record->invoice_number }}
                            </a>
                        </td>
                        <td class="px-5 py-3 text-sm">{{ $record->application?->displayNumber() }}</td>
                        <td class="px-5 py-3 text-sm">
                            <p class="font-medium">{{ $record->application?->applicant?->full_name }}</p>
                            <p class="text-xs text-text-secondary">{{ $record->application?->applicant?->email }}</p>
                        </td>
                        <td class="px-5 py-3 text-sm">{{ $record->application?->service?->name }}</td>
                        <td class="px-5 py-3 text-sm font-semibold">{{ $record->formattedTotal() }}</td>
                        <td class="px-5 py-3 text-sm text-warning">{{ $record->due_at?->format('d/m/Y H:i') }}</td>
                        <td class="px-5 py-3">
                            <x-ui.badge :variant="$record->status?->color() ?? 'gray'">{{ $record->status?->label() }}</x-ui.badge>
                        </td>
                        <td class="px-5 py-3 text-right">
                            <x-ui.icon-button
                                icon="heroicon-o-credit-card"
                                label="Bayar"
                                variant="ghost"
                                size="sm"
                                :href="route('payments.show', $record)"
                            />
                        </td>
                    </tr>
                @endforeach
            @else
                <tr>
                    <td colspan="8" class="px-5 py-10">
                        <x-ui.empty-state
                            title="Tidak ada tagihan menunggu pembayaran"
                            description="Invoice yang belum dibayar akan muncul di sini."
                            icon="heroicon-o-banknotes"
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
