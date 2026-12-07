<div>
    <x-layout.page-header :title="$title" :description="$description" :breadcrumbs="[['label' => 'Master Data', 'url' => route('master-data.index')], ['label' => 'Tarif']]" />
    @php
        $isInternshipForm = $category === \App\Support\Enums\TariffCategory::Internship->value;
    @endphp
    <x-ui.card :padding="false">
        @include('livewire.master-data.partials.table-toolbar', [
            'searchPlaceholder' => 'Cari kode, nama, atau layanan...',
            'addLabel' => 'Tambah Tarif',
            'filterView' => 'livewire.master-data.partials.filters.tariff-filters',
            'filterData' => ['services' => $services, 'categories' => $categories],
        ])
        <div wire:loading.flex wire:target="search,status,filterServiceId,filterCategory,sortBy,delete,save,toggleActive" class="flex-col">@include('livewire.master-data.partials.table-skeleton')</div>
        <div wire:loading.remove wire:target="search,status,filterServiceId,filterCategory,sortBy,delete,save,toggleActive">
            @if ($records->total() === 0)
                <x-ui.empty-state title="Belum ada tarif" description="Tambahkan tarif layanan DIKLAT." icon="heroicon-o-banknotes"><x-slot:actions><x-ui.button size="sm" icon="heroicon-o-plus" wire:click="openCreate">Tambah Tarif</x-ui.button></x-slot:actions></x-ui.empty-state>
            @else
                <x-ui.table>
                    <x-slot:head><tr>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Tarif</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Kategori</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Nominal</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Berlaku</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Status</th>
                        <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-text-secondary">Aksi</th>
                    </tr></x-slot:head>
                    <x-slot:body>@foreach ($records as $record)<tr wire:key="tariff-{{ $record->id }}" class="border-t border-border dark:border-slate-800">
                        <td class="px-5 py-3 text-sm">
                            <p class="font-medium">{{ $record->name ?: ($record->service?->name ?? '—') }}</p>
                            @if ($record->code || ($record->name && $record->service))
                                <p class="text-xs text-text-secondary">{{ collect([$record->code, $record->name ? $record->service?->name : null])->filter()->implode(' · ') }}</p>
                            @endif
                        </td>
                        <td class="px-5 py-3 text-sm"><x-ui.badge size="sm" :variant="$record->category?->color() ?? 'gray'">{{ $record->category?->label() ?? '—' }}</x-ui.badge></td>
                        <td class="px-5 py-3 text-sm font-medium">Rp {{ number_format($record->amount, 0, ',', '.') }}</td>
                        <td class="px-5 py-3 text-sm">
                            {{ $record->effective_date?->format('d M Y') }}
                            @if ($record->end_date)<span class="text-text-secondary"> – {{ $record->end_date->format('d M Y') }}</span>@endif
                        </td>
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
            <x-ui.select label="Kategori" wire:model.live="category" required :error="$errors->first('category')">
                @foreach ($categories as $item)<option value="{{ $item->value }}">{{ $item->label() }}</option>@endforeach
            </x-ui.select>
            @if ($isInternshipForm)
                <div class="grid gap-4 sm:grid-cols-3">
                    <x-ui.input label="Kode Tarif" wire:model="code" required placeholder="TRF-MAG-01" :error="$errors->first('code')" />
                    <div class="sm:col-span-2"><x-ui.input label="Nama Tarif" wire:model="name" required placeholder="Biaya Magang Mahasiswa" :error="$errors->first('name')" /></div>
                </div>
            @else
                <x-ui.select label="Layanan" wire:model="service_id" required :error="$errors->first('service_id')">
                    <option value="">Pilih layanan</option>@foreach($services as $service)<option value="{{ $service->id }}">{{ $service->name }}</option>@endforeach
                </x-ui.select>
            @endif
            <x-ui.input label="Nominal (Rp)" type="number" step="0.01" min="0" wire:model="amount" required :error="$errors->first('amount')" />
            @if ($isInternshipForm)
                <x-ui.select label="Rekening Pembayaran" wire:model="bank_account_id" required :error="$errors->first('bank_account_id')" hint="Dari Master Rekening. Disalin ke invoice saat tarif ditetapkan.">
                    <option value="">Pilih rekening</option>
                    @foreach ($bankAccounts as $account)<option value="{{ $account->id }}">{{ $account->bank_name }} · {{ $account->account_number }} a.n. {{ $account->account_holder }}</option>@endforeach
                </x-ui.select>
            @endif
            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.date-picker label="Tanggal Mulai Berlaku" wire:model="effective_date" required :error="$errors->first('effective_date')" />
                @if ($isInternshipForm)
                    <x-ui.date-picker label="Tanggal Berakhir (opsional)" wire:model="end_date" :error="$errors->first('end_date')" />
                @endif
            </div>
            <x-ui.textarea :label="$isInternshipForm ? 'Keterangan' : 'Catatan'" wire:model="notes" rows="2" :error="$errors->first('notes')" />
            <x-ui.toggle label="Status Aktif" wire:model="is_active" :checked="$is_active" />
            @if ($isInternshipForm && $editingId)
                <x-ui.alert type="info" title="Invoice lama tidak berubah">Perubahan nominal hanya berlaku untuk penetapan tarif berikutnya. Invoice yang sudah terbit menyimpan snapshot tarif.</x-ui.alert>
            @endif
        </div>
    </x-master-data.form-drawer>
    <x-master-data.detail-drawer title="Detail Tarif" width="36rem">
        @if ($detail)
            <dl class="mb-6 space-y-4 text-sm">
                <div><dt class="text-text-secondary">Kategori</dt><dd class="mt-1"><x-ui.badge size="sm" :variant="$detail->category?->color() ?? 'gray'">{{ $detail->category?->label() }}</x-ui.badge></dd></div>
                @if ($detail->code)<div><dt class="text-text-secondary">Kode</dt><dd class="mt-1 font-medium">{{ $detail->code }}</dd></div>@endif
                @if ($detail->name)<div><dt class="text-text-secondary">Nama</dt><dd class="mt-1 font-medium">{{ $detail->name }}</dd></div>@endif
                @if ($detail->service)<div><dt class="text-text-secondary">Layanan</dt><dd class="mt-1 font-medium">{{ $detail->service->name }}</dd></div>@endif
                <div><dt class="text-text-secondary">Nominal</dt><dd class="mt-1 font-medium">Rp {{ number_format($detail->amount, 0, ',', '.') }}</dd></div>
                @if ($detail->bankAccount)<div><dt class="text-text-secondary">Rekening</dt><dd class="mt-1">{{ $detail->bankAccount->bank_name }} · {{ $detail->bankAccount->account_number }} a.n. {{ $detail->bankAccount->account_holder }}</dd></div>@endif
                <div><dt class="text-text-secondary">Berlaku</dt><dd class="mt-1">{{ $detail->effective_date?->format('d M Y') }}{{ $detail->end_date ? ' – '.$detail->end_date->format('d M Y') : '' }}</dd></div>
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
