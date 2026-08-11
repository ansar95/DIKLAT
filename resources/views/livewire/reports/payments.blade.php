<div>
    <x-layout.page-header
        :title="$title"
        :description="$description"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Laporan', 'url' => route('reports.index')],
            ['label' => $title],
        ]"
    >
        <x-slot:actions>
            @include('livewire.reports.partials.export-actions')
        </x-slot:actions>
    </x-layout.page-header>

    @include('livewire.reports.partials.filter-panel', ['options' => $options, 'showType' => false])

    <div class="mb-4 grid gap-4 sm:grid-cols-3">
        <x-ui.statistic-card label="Total Tagihan" :value="'Rp '.number_format($totals['total_billed'], 0, ',', '.')" icon="heroicon-o-receipt-percent" tone="primary" />
        <x-ui.statistic-card label="Total Lunas" :value="'Rp '.number_format($totals['total_paid'], 0, ',', '.')" icon="heroicon-o-check-circle" tone="success" />
        <x-ui.statistic-card label="Belum Lunas" :value="'Rp '.number_format($totals['total_unpaid'], 0, ',', '.')" icon="heroicon-o-exclamation-circle" tone="warning" />
    </div>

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
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Registrasi / Pemohon</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Layanan</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">
                        <button type="button" wire:click="sortBy('total_amount')">Total</button>
                    </th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">
                        <button type="button" wire:click="sortBy('status')">Status</button>
                    </th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">
                        <button type="button" wire:click="sortBy('issued_at')">Terbit</button>
                    </th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">
                        <button type="button" wire:click="sortBy('due_at')">Jatuh Tempo</button>
                    </th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Verifikasi Bayar</th>
                </tr>
            </x-slot:head>

            @if ($records->count())
                @foreach ($records as $record)
                    <tr class="border-t border-border dark:border-slate-800" wire:key="inv-{{ $record->id }}">
                        <td class="px-5 py-3 text-sm font-semibold">{{ $record->invoice_number }}</td>
                        <td class="px-5 py-3 text-sm">
                            <p class="font-medium">{{ $record->application?->displayNumber() }}</p>
                            <p class="text-xs text-text-secondary">{{ $record->application?->applicant?->full_name }}</p>
                        </td>
                        <td class="px-5 py-3 text-sm">{{ $record->application?->service?->name }}</td>
                        <td class="px-5 py-3 text-sm font-medium">{{ $record->formattedTotal() }}</td>
                        <td class="px-5 py-3">
                            <x-ui.badge :variant="$record->status?->color() ?? 'gray'">{{ $record->status?->label() }}</x-ui.badge>
                        </td>
                        <td class="px-5 py-3 text-sm text-text-secondary">{{ $record->issued_at?->format('d/m/Y H:i') }}</td>
                        <td class="px-5 py-3 text-sm text-text-secondary">{{ $record->due_at?->format('d/m/Y H:i') }}</td>
                        <td class="px-5 py-3 text-sm text-text-secondary">{{ $record->paymentSubmission?->verified_at?->format('d/m/Y H:i') ?? '—' }}</td>
                    </tr>
                @endforeach
            @else
                <tr>
                    <td colspan="8" class="px-5 py-10">
                        <x-ui.empty-state title="Tidak ada data pembayaran" description="Sesuaikan filter untuk menampilkan tagihan." icon="heroicon-o-credit-card" />
                    </td>
                </tr>
            @endif
        </x-ui.table>

        <div class="mt-4">{{ $records->links() }}</div>
    </div>
</div>
