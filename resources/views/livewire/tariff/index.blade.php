<div>
    <x-layout.page-header
        :title="$title"
        :description="$description"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Penetapan Tarif'],
        ]"
    >
        <x-slot:actions>
            <x-ui.button variant="outline" icon="heroicon-o-arrow-down-tray" wire:click="exportExcel">Excel</x-ui.button>
            <x-ui.button variant="outline" icon="heroicon-o-document-text" wire:click="exportCsv">CSV</x-ui.button>
            <x-ui.button variant="outline" icon="heroicon-o-document" wire:click="exportPdf">PDF</x-ui.button>
        </x-slot:actions>
    </x-layout.page-header>

    <x-ui.card class="mb-4" title="Filter & Pencarian">
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
            <div class="xl:col-span-2">
                <x-ui.search-box placeholder="Cari nomor, pemohon, judul, atau invoice..." wire:model.live.debounce.400ms="search" />
            </div>
            <x-ui.select label="Jenis Layanan" wire:model.live="type">
                <option value="">Semua layanan</option>
                @foreach ($types as $item)
                    <option value="{{ $item->value }}">{{ $item->label() }}</option>
                @endforeach
            </x-ui.select>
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
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">
                        <button type="button" wire:click="sortBy('registration_number')">Nomor Registrasi</button>
                    </th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Nama Pemohon</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Jenis Layanan</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">
                        <button type="button" wire:click="sortBy('title')">Judul</button>
                    </th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">
                        <button type="button" wire:click="sortBy('verification_completed_at')">Lolos Verifikasi</button>
                    </th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Tarif</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">
                        <button type="button" wire:click="sortBy('status')">Status</button>
                    </th>
                    <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-text-secondary">Aksi</th>
                </tr>
            </x-slot:head>

            @if ($records->count())
                @foreach ($records as $record)
                    <tr class="border-t border-border dark:border-slate-800" wire:key="tariff-{{ $record->id }}">
                        <td class="px-5 py-3">
                            <a href="{{ route('tariff.show', $record) }}" class="text-sm font-semibold text-primary hover:underline" wire:navigate>
                                {{ $record->displayNumber() }}
                            </a>
                            @if ($record->invoice)
                                <p class="text-xs text-text-secondary">{{ $record->invoice->invoice_number }}</p>
                            @endif
                        </td>
                        <td class="px-5 py-3 text-sm">
                            <p class="font-medium">{{ $record->applicant?->full_name }}</p>
                            <p class="text-xs text-text-secondary">{{ $record->applicant?->email }}</p>
                        </td>
                        <td class="px-5 py-3 text-sm">{{ $record->service?->name }}</td>
                        <td class="px-5 py-3 text-sm">
                            <p class="line-clamp-2 max-w-xs">{{ $record->title }}</p>
                        </td>
                        <td class="px-5 py-3 text-sm text-text-secondary">
                            {{ $record->verification_completed_at?->format('d/m/Y H:i') ?? '—' }}
                        </td>
                        <td class="px-5 py-3 text-sm font-medium">
                            {{ $record->invoice?->formattedTotal() ?? '—' }}
                        </td>
                        <td class="px-5 py-3">
                            <x-ui.badge :variant="$record->status?->color() ?? 'gray'">{{ $record->status?->label() }}</x-ui.badge>
                        </td>
                        <td class="px-5 py-3 text-right">
                            <x-ui.icon-button
                                icon="heroicon-o-banknotes"
                                label="Detail"
                                variant="ghost"
                                size="sm"
                                :href="route('tariff.show', $record)"
                            />
                        </td>
                    </tr>
                @endforeach
            @else
                <x-slot:empty>
                    <x-ui.empty-state
                        title="Belum ada permohonan"
                        description="Permohonan yang lolos verifikasi akan muncul di antrean penetapan tarif."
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
