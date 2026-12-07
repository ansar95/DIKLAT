<div>
    <x-layout.page-header
        :title="$title"
        :description="$description"
        :breadcrumbs="[
            ['label' => 'Master Data', 'url' => route('master-data.index')],
            ['label' => 'Persyaratan Layanan'],
        ]"
    />

    <x-ui.card :padding="false">
        @include('livewire.master-data.partials.table-toolbar', [
            'searchPlaceholder' => 'Cari persyaratan...',
            'addLabel' => 'Tambah Persyaratan',
            'filterView' => 'livewire.master-data.partials.filters.requirement-filters',
            'filterData' => ['services' => $services, 'categories' => $categories],
        ])

        <div wire:loading.flex wire:target="search,status,filterServiceId,filterCategory,sortBy,delete,save,toggleActive" class="flex-col">
            @include('livewire.master-data.partials.table-skeleton')
        </div>

        <div wire:loading.remove wire:target="search,status,filterServiceId,filterCategory,sortBy,delete,save,toggleActive">
            @if ($records->total() === 0)
                <x-ui.empty-state title="Belum ada persyaratan" description="Tambahkan dokumen wajib untuk setiap layanan." icon="heroicon-o-document-check">
                    <x-slot:actions><x-ui.button size="sm" icon="heroicon-o-plus" wire:click="openCreate">Tambah Persyaratan</x-ui.button></x-slot:actions>
                </x-ui.empty-state>
            @else
                <x-ui.table>
                    <x-slot:head>
                        <tr>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Layanan</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Nama</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Kategori</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Kode</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Wajib</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Status</th>
                            <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-text-secondary">Aksi</th>
                        </tr>
                    </x-slot:head>
                    <x-slot:body>
                        @foreach ($records as $record)
                            <tr wire:key="req-{{ $record->id }}" class="border-t border-border dark:border-slate-800">
                                <td class="px-5 py-3 text-sm">{{ $record->service?->name ?? ($record->category === \App\Support\Enums\RequirementCategory::Internship ? 'Magang' : '—') }}</td>
                                <td class="px-5 py-3 text-sm font-medium">{{ $record->name }}</td>
                                <td class="px-5 py-3"><x-ui.badge :variant="$record->category?->color() ?? 'gray'" soft>{{ $record->category?->label() ?? '—' }}</x-ui.badge></td>
                                <td class="px-5 py-3 text-sm">{{ $record->code }}</td>
                                <td class="px-5 py-3">@if($record->is_required)<x-ui.badge variant="primary" soft>Wajib</x-ui.badge>@else<x-ui.badge variant="secondary" soft>Opsional</x-ui.badge>@endif</td>
                                <td class="px-5 py-3">@include('livewire.master-data.partials.status-badge', ['active' => $record->is_active])</td>
                                <td class="px-5 py-3 text-right">@include('livewire.master-data.partials.row-actions', ['id' => $record->id])</td>
                            </tr>
                        @endforeach
                    </x-slot:body>
                </x-ui.table>
                @if ($records->hasPages())<div class="border-t border-border px-5 py-4 dark:border-slate-800">{{ $records->links() }}</div>@endif
            @endif
        </div>
    </x-ui.card>

    <x-master-data.form-drawer :title="$editingId ? 'Edit Persyaratan' : 'Tambah Persyaratan'" width="36rem">
        <div class="space-y-4">
            <x-ui.select label="Kategori" name="category" wire:model.live="category" required :error="$errors->first('category')" hint="Pasca Kegiatan = dokumen saat konfirmasi selesai kegiatan. Magang = dokumen per peserta magang.">
                @foreach ($categories as $categoryOption)
                    <option value="{{ $categoryOption->value }}">{{ $categoryOption->label() }}</option>
                @endforeach
            </x-ui.select>
            @if (\App\Support\Enums\RequirementCategory::tryFrom($category)?->requiresService() ?? true)
                <x-ui.select label="Layanan" name="service_id" wire:model="service_id" required placeholder="Pilih layanan" :error="$errors->first('service_id')">
                    <option value="">Pilih layanan</option>
                    @foreach ($services as $service)
                        <option value="{{ $service->id }}">{{ $service->name }}</option>
                    @endforeach
                </x-ui.select>
            @else
                <x-ui.alert type="info">Persyaratan Magang berlaku untuk setiap peserta magang dan tidak terikat layanan.</x-ui.alert>
            @endif
            <x-ui.input label="Nama" name="name" wire:model="name" required :error="$errors->first('name')" />
            <x-ui.input label="Kode" name="code" wire:model="code" required :error="$errors->first('code')" />
            <x-ui.input label="Tipe File Diizinkan" name="allowed_mimes" wire:model="allowed_mimes" required hint="Contoh: pdf,jpg,png" :error="$errors->first('allowed_mimes')" />
            <x-ui.input label="Ukuran Maksimum (KB)" name="max_size_kb" type="number" wire:model="max_size_kb" required :error="$errors->first('max_size_kb')" />
            <x-ui.textarea label="Catatan" name="notes" wire:model="notes" rows="2" :error="$errors->first('notes')" />
            <x-ui.input label="Urutan" name="sort_order" type="number" wire:model="sort_order" :error="$errors->first('sort_order')" />
            <x-ui.toggle label="Wajib Diunggah" name="is_required" wire:model="is_required" :checked="$is_required" />
            <x-ui.toggle label="Status Aktif" name="is_active" wire:model="is_active" :checked="$is_active" />
        </div>
    </x-master-data.form-drawer>

    <x-master-data.detail-drawer title="Detail Persyaratan">
        @if ($detail)
            <dl class="space-y-4 text-sm">
                <div><dt class="text-text-secondary">Layanan</dt><dd class="mt-1 font-medium">{{ $detail->service?->name ?? ($detail->category === \App\Support\Enums\RequirementCategory::Internship ? 'Magang (umum)' : '—') }}</dd></div>
                <div><dt class="text-text-secondary">Nama</dt><dd class="mt-1 font-medium">{{ $detail->name }}</dd></div>
                <div><dt class="text-text-secondary">Kategori</dt><dd class="mt-1">{{ $detail->category?->label() ?? '—' }}</dd></div>
                <div><dt class="text-text-secondary">Sifat</dt><dd class="mt-1">{{ $detail->is_required ? 'Wajib' : 'Opsional' }}</dd></div>
                <div><dt class="text-text-secondary">Kode</dt><dd class="mt-1">{{ $detail->code }}</dd></div>
                <div><dt class="text-text-secondary">Tipe File</dt><dd class="mt-1">{{ $detail->allowed_mimes }}</dd></div>
                <div><dt class="text-text-secondary">Ukuran Maks.</dt><dd class="mt-1">{{ number_format($detail->max_size_kb) }} KB</dd></div>
                @if($detail->notes)<div><dt class="text-text-secondary">Catatan</dt><dd class="mt-1">{{ $detail->notes }}</dd></div>@endif
            </dl>
        @endif
    </x-master-data.detail-drawer>

    @include('livewire.master-data.partials.delete-modal', ['title' => 'Hapus Persyaratan'])
</div>
