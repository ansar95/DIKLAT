<div>
    <x-layout.page-header :title="$title" :description="$description" :breadcrumbs="[['label' => 'Manajemen Pengguna'], ['label' => 'Permission']]" />

    <x-ui.card :padding="false">
        @include('livewire.master-data.partials.table-toolbar', ['searchPlaceholder' => 'Cari permission...', 'addLabel' => 'Tambah Permission'])
        <div wire:loading.flex wire:target="search,status,sortBy,delete,save" class="flex-col">@include('livewire.master-data.partials.table-skeleton')</div>
        <div wire:loading.remove wire:target="search,status,sortBy,delete,save">
            @if ($records->total() === 0)
                <x-ui.empty-state title="Belum ada permission" description="Tambahkan izin akses." icon="heroicon-o-key" />
            @else
                @foreach ($grouped as $module => $items)
                    <div class="border-t border-border dark:border-slate-800">
                        <div class="bg-slate-50 px-5 py-2 text-xs font-semibold uppercase tracking-wide text-text-secondary dark:bg-slate-900/50">
                            {{ $moduleLabels[$module] ?? $module }}
                        </div>
                        <x-ui.table>
                            <x-slot:body>
                                @foreach ($items as $record)
                                    <tr wire:key="perm-{{ $record->id }}" class="border-t border-border dark:border-slate-800">
                                        <td class="px-5 py-3 text-sm font-medium">{{ $record->label ?? $record->name }}</td>
                                        <td class="px-5 py-3 font-mono text-xs text-text-secondary">{{ $record->name }}</td>
                                        <td class="px-5 py-3 text-sm">{{ $record->sort_order }}</td>
                                        <td class="px-5 py-3 text-right">
                                            <div class="flex items-center justify-end gap-1">
                                                <x-ui.icon-button icon="heroicon-o-pencil-square" label="Edit" variant="ghost" size="sm" wire:click="openEdit('{{ $record->id }}')" />
                                                <x-ui.icon-button icon="heroicon-o-trash" label="Hapus" variant="ghost" size="sm" wire:click="confirmDelete('{{ $record->id }}')" />
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </x-slot:body>
                        </x-ui.table>
                    </div>
                @endforeach
                @if ($records->hasPages())
                    <div class="border-t border-border px-5 py-4 dark:border-slate-800">{{ $records->links() }}</div>
                @endif
            @endif
        </div>
    </x-ui.card>

    <x-master-data.form-drawer :title="$editingId ? 'Edit Permission' : 'Tambah Permission'">
        <div class="space-y-4">
            <x-ui.input label="Nama (slug)" wire:model="name" required :error="$errors->first('name')" placeholder="users.view" />
            <x-ui.select label="Modul" wire:model="module" required :error="$errors->first('module')">
                <option value="">Pilih modul</option>
                @foreach ($moduleLabels as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </x-ui.select>
            <x-ui.input label="Label" wire:model="label" :error="$errors->first('label')" />
            <x-ui.textarea label="Deskripsi" wire:model="description_field" rows="3" />
            <x-ui.input label="Urutan" type="number" wire:model="sort_order" min="0" />
        </div>
    </x-master-data.form-drawer>

    <x-master-data.detail-drawer title="Detail Permission">
        @if ($detail)
            <dl class="space-y-4 text-sm">
                <div><dt class="text-text-secondary">Nama</dt><dd class="mt-1 font-mono">{{ $detail->name }}</dd></div>
                <div><dt class="text-text-secondary">Modul</dt><dd class="mt-1">{{ $moduleLabels[$detail->module] ?? $detail->module }}</dd></div>
                <div><dt class="text-text-secondary">Label</dt><dd class="mt-1">{{ $detail->label ?? '—' }}</dd></div>
            </dl>
        @endif
    </x-master-data.detail-drawer>

    @include('livewire.master-data.partials.delete-modal', ['title' => 'Hapus Permission'])
</div>
