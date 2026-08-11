<div>
    <x-layout.page-header :title="$title" :description="$description" :breadcrumbs="[['label' => 'Master Data', 'url' => route('master-data.index')], ['label' => 'Tarif']]" />
    <x-ui.card :padding="false">
        @include('livewire.master-data.partials.table-toolbar', [
            'searchPlaceholder' => 'Cari tarif...',
            'addLabel' => 'Tambah Tarif',
            'filterView' => 'livewire.master-data.partials.filters.service-select',
            'filterData' => ['services' => $services],
        ])
        <div wire:loading.flex wire:target="search,status,filterServiceId,sortBy,delete,save,toggleActive" class="flex-col">@include('livewire.master-data.partials.table-skeleton')</div>
        <div wire:loading.remove wire:target="search,status,filterServiceId,sortBy,delete,save,toggleActive">
            @if ($records->total() === 0)
                <x-ui.empty-state title="Belum ada tarif" description="Tambahkan tarif layanan DIKLAT." icon="heroicon-o-banknotes"><x-slot:actions><x-ui.button size="sm" icon="heroicon-o-plus" wire:click="openCreate">Tambah Tarif</x-ui.button></x-slot:actions></x-ui.empty-state>
            @else
                <x-ui.table>
                    <x-slot:head><tr>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Layanan</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Nominal</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Berlaku</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Status</th>
                        <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-text-secondary">Aksi</th>
                    </tr></x-slot:head>
                    <x-slot:body>@foreach ($records as $record)<tr wire:key="tariff-{{ $record->id }}" class="border-t border-border dark:border-slate-800">
                        <td class="px-5 py-3 text-sm">{{ $record->service?->name ?? '—' }}</td>
                        <td class="px-5 py-3 text-sm font-medium">Rp {{ number_format($record->amount, 0, ',', '.') }}</td>
                        <td class="px-5 py-3 text-sm">{{ $record->effective_date?->format('d M Y') }}</td>
                        <td class="px-5 py-3">@include('livewire.master-data.partials.status-badge', ['active' => $record->is_active])</td>
                        <td class="px-5 py-3 text-right">@include('livewire.master-data.partials.row-actions', ['id' => $record->id])</td>
                    </tr>@endforeach</x-slot:body>
                </x-ui.table>
                @if ($records->hasPages())<div class="border-t border-border px-5 py-4 dark:border-slate-800">{{ $records->links() }}</div>@endif
            @endif
        </div>
    </x-ui.card>
    <x-master-data.form-drawer :title="$editingId ? 'Edit Tarif' : 'Tambah Tarif'">
        <div class="space-y-4">
            <x-ui.select label="Layanan" wire:model="service_id" required :error="$errors->first('service_id')">
                <option value="">Pilih layanan</option>@foreach($services as $service)<option value="{{ $service->id }}">{{ $service->name }}</option>@endforeach
            </x-ui.select>
            <x-ui.input label="Nominal (Rp)" type="number" step="0.01" wire:model="amount" required :error="$errors->first('amount')" />
            <x-ui.date-picker label="Tanggal Berlaku" wire:model="effective_date" required :error="$errors->first('effective_date')" />
            <x-ui.textarea label="Catatan" wire:model="notes" rows="2" :error="$errors->first('notes')" />
            <x-ui.toggle label="Status Aktif" wire:model="is_active" :checked="$is_active" />
        </div>
    </x-master-data.form-drawer>
    <x-master-data.detail-drawer title="Detail Tarif" width="36rem">
        @if ($detail)
            <dl class="mb-6 space-y-4 text-sm">
                <div><dt class="text-text-secondary">Layanan</dt><dd class="mt-1 font-medium">{{ $detail->service?->name }}</dd></div>
                <div><dt class="text-text-secondary">Nominal</dt><dd class="mt-1 font-medium">Rp {{ number_format($detail->amount, 0, ',', '.') }}</dd></div>
                <div><dt class="text-text-secondary">Berlaku</dt><dd class="mt-1">{{ $detail->effective_date?->format('d M Y') }}</dd></div>
                @if($detail->notes)<div><dt class="text-text-secondary">Catatan</dt><dd class="mt-1">{{ $detail->notes }}</dd></div>@endif
            </dl>
            <h3 class="mb-3 text-sm font-semibold text-text-primary">Riwayat Perubahan</h3>
            @if ($detail->histories->isEmpty())
                <p class="text-sm text-text-secondary">Belum ada riwayat perubahan.</p>
            @else
                <x-ui.timeline :items="$detail->histories->map(fn ($h) => [
                    'title' => 'Rp ' . number_format($h->previous_amount, 0, ',', '.') . ' → Rp ' . number_format($h->new_amount, 0, ',', '.'),
                    'description' => ($h->notes ?? 'Perubahan tarif') . ' · Berlaku: ' . $h->new_effective_date?->format('d M Y'),
                    'time' => $h->changed_at?->format('d M Y H:i'),
                    'status' => 'completed',
                ])->all()" />
            @endif
        @endif
    </x-master-data.detail-drawer>
    @include('livewire.master-data.partials.delete-modal', ['title' => 'Hapus Tarif'])
</div>
