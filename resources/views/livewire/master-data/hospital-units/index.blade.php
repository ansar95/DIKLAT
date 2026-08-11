<div>
    <x-layout.page-header :title="$title" :description="$description" :breadcrumbs="[['label' => 'Master Data', 'url' => route('master-data.index')], ['label' => 'Unit Instalasi']]" />
    <x-ui.card :padding="false">
        @include('livewire.master-data.partials.table-toolbar', ['searchPlaceholder' => 'Cari unit instalasi...', 'addLabel' => 'Tambah Unit'])
        <div wire:loading.flex wire:target="search,status,sortBy,delete,save,toggleActive" class="flex-col">@include('livewire.master-data.partials.table-skeleton')</div>
        <div wire:loading.remove wire:target="search,status,sortBy,delete,save,toggleActive">
            @if ($records->total() === 0)
                <x-ui.empty-state title="Belum ada unit instalasi" description="Tambahkan unit tujuan penelitian di RSUD Daya." icon="heroicon-o-building-library"><x-slot:actions><x-ui.button size="sm" icon="heroicon-o-plus" wire:click="openCreate">Tambah Unit</x-ui.button></x-slot:actions></x-ui.empty-state>
            @else
                <x-ui.table>
                    <x-slot:head><tr>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Nama</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Kode</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Urutan</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Status</th>
                        <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-text-secondary">Aksi</th>
                    </tr></x-slot:head>
                    <x-slot:body>@foreach ($records as $record)<tr wire:key="unit-{{ $record->id }}" class="border-t border-border dark:border-slate-800">
                        <td class="px-5 py-3 text-sm font-medium">{{ $record->name }}</td>
                        <td class="px-5 py-3 text-sm">{{ $record->code }}</td>
                        <td class="px-5 py-3 text-sm">{{ $record->sort_order }}</td>
                        <td class="px-5 py-3">@include('livewire.master-data.partials.status-badge', ['active' => $record->is_active])</td>
                        <td class="px-5 py-3 text-right">@include('livewire.master-data.partials.row-actions', ['id' => $record->id, 'showDetail' => false])</td>
                    </tr>@endforeach</x-slot:body>
                </x-ui.table>
                @if ($records->hasPages())<div class="border-t border-border px-5 py-4 dark:border-slate-800">{{ $records->links() }}</div>@endif
            @endif
        </div>
    </x-ui.card>
    <x-master-data.form-drawer :title="$editingId ? 'Edit Unit Instalasi' : 'Tambah Unit Instalasi'" width="36rem">
        <div class="space-y-4">
            <x-ui.input label="Nama" wire:model="name" required :error="$errors->first('name')" />
            <x-ui.input label="Kode" wire:model="code" required :error="$errors->first('code')" />
            <x-ui.textarea label="Deskripsi" wire:model="description_field" rows="3" :error="$errors->first('description')" />
            <x-ui.input label="Urutan" type="number" wire:model="sort_order" :error="$errors->first('sort_order')" />
            <x-ui.toggle label="Status Aktif" wire:model="is_active" :checked="$is_active" />
        </div>
    </x-master-data.form-drawer>
    @include('livewire.master-data.partials.delete-modal', ['title' => 'Hapus Unit Instalasi'])
</div>
