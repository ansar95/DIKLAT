<div>
    <x-layout.page-header :title="$title" :description="$description" :breadcrumbs="[['label' => 'Master Data', 'url' => route('master-data.index')], ['label' => 'Program Studi']]" />
    <x-ui.card :padding="false">
        @include('livewire.master-data.partials.table-toolbar', [
            'searchPlaceholder' => 'Cari program studi...',
            'addLabel' => 'Tambah Program Studi',
            'filterView' => 'livewire.master-data.partials.filters.campus-select',
            'filterData' => ['campuses' => $campuses],
        ])
        <div wire:loading.flex wire:target="search,status,filterCampusId,sortBy,delete,save,toggleActive" class="flex-col">@include('livewire.master-data.partials.table-skeleton')</div>
        <div wire:loading.remove wire:target="search,status,filterCampusId,sortBy,delete,save,toggleActive">
            @if ($records->total() === 0)
                <x-ui.empty-state title="Belum ada program studi" description="Tambahkan program studi per kampus." icon="heroicon-o-book-open"><x-slot:actions><x-ui.button size="sm" icon="heroicon-o-plus" wire:click="openCreate">Tambah Program Studi</x-ui.button></x-slot:actions></x-ui.empty-state>
            @else
                <x-ui.table>
                    <x-slot:head><tr>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Kampus</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Nama</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Kode</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Status</th>
                        <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-text-secondary">Aksi</th>
                    </tr></x-slot:head>
                    <x-slot:body>@foreach ($records as $record)<tr wire:key="prog-{{ $record->id }}" class="border-t border-border dark:border-slate-800">
                        <td class="px-5 py-3 text-sm">{{ $record->campus?->name ?? '—' }}</td>
                        <td class="px-5 py-3 text-sm font-medium">{{ $record->name }}</td>
                        <td class="px-5 py-3 text-sm">{{ $record->code ?? '—' }}</td>
                        <td class="px-5 py-3">@include('livewire.master-data.partials.status-badge', ['active' => $record->is_active])</td>
                        <td class="px-5 py-3 text-right">@include('livewire.master-data.partials.row-actions', ['id' => $record->id])</td>
                    </tr>@endforeach</x-slot:body>
                </x-ui.table>
                @if ($records->hasPages())<div class="border-t border-border px-5 py-4 dark:border-slate-800">{{ $records->links() }}</div>@endif
            @endif
        </div>
    </x-ui.card>
    <x-master-data.form-drawer :title="$editingId ? 'Edit Program Studi' : 'Tambah Program Studi'">
        <div class="space-y-4">
            <x-ui.select label="Kampus" wire:model="campus_id" required placeholder="Pilih kampus" :error="$errors->first('campus_id')">
                <option value="">Pilih kampus</option>@foreach($campuses as $campus)<option value="{{ $campus->id }}">{{ $campus->name }}</option>@endforeach
            </x-ui.select>
            <x-ui.input label="Nama" wire:model="name" required :error="$errors->first('name')" />
            <x-ui.input label="Kode" wire:model="code" :error="$errors->first('code')" />
            <x-ui.toggle label="Status Aktif" wire:model="is_active" :checked="$is_active" />
        </div>
    </x-master-data.form-drawer>
    <x-master-data.detail-drawer title="Detail Program Studi">@if($detail)<dl class="space-y-4 text-sm">
        <div><dt class="text-text-secondary">Kampus</dt><dd class="mt-1 font-medium">{{ $detail->campus?->name }}</dd></div>
        <div><dt class="text-text-secondary">Nama</dt><dd class="mt-1 font-medium">{{ $detail->name }}</dd></div>
        <div><dt class="text-text-secondary">Kode</dt><dd class="mt-1">{{ $detail->code ?? '—' }}</dd></div>
    </dl>@endif</x-master-data.detail-drawer>
    @include('livewire.master-data.partials.delete-modal', ['title' => 'Hapus Program Studi'])
</div>
