<div>
    <x-layout.page-header :title="$title" :description="$description" :breadcrumbs="[['label' => 'Manajemen Pengguna'], ['label' => 'Role']]" />

    <x-ui.card :padding="false">
        @include('livewire.master-data.partials.table-toolbar', ['searchPlaceholder' => 'Cari role...', 'addLabel' => 'Tambah Role'])
        <div wire:loading.flex wire:target="search,status,sortBy,delete,save" class="flex-col">@include('livewire.master-data.partials.table-skeleton')</div>
        <div wire:loading.remove wire:target="search,status,sortBy,delete,save">
            @if ($records->total() === 0)
                <x-ui.empty-state title="Belum ada role" description="Tambahkan peran pengguna." icon="heroicon-o-shield-check">
                    <x-slot:actions><x-ui.button size="sm" icon="heroicon-o-plus" wire:click="openCreate">Tambah Role</x-ui.button></x-slot:actions>
                </x-ui.empty-state>
            @else
                <x-ui.table>
                    <x-slot:head><tr>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Nama</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Label</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Badge</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Status</th>
                        <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-text-secondary">Aksi</th>
                    </tr></x-slot:head>
                    <x-slot:body>
                        @foreach ($records as $record)
                            <tr wire:key="role-{{ $record->id }}" class="border-t border-border dark:border-slate-800">
                                <td class="px-5 py-3 text-sm font-medium">{{ $record->name }}</td>
                                <td class="px-5 py-3 text-sm">{{ $record->label ?? '—' }}</td>
                                <td class="px-5 py-3">
                                    <x-ui.badge :style="'background-color: '.($record->color ?? '#6E0323').'20; color: '.($record->color ?? '#6E0323')">
                                        {{ $record->label ?? $record->name }}
                                    </x-ui.badge>
                                </td>
                                <td class="px-5 py-3">@include('livewire.master-data.partials.status-badge', ['active' => $record->is_active])</td>
                                <td class="px-5 py-3 text-right">
                                    <div class="flex items-center justify-end gap-1">
                                        <x-ui.icon-button icon="heroicon-o-eye" label="Detail" variant="ghost" size="sm" wire:click="openDetail('{{ $record->id }}')" />
                                        <x-ui.icon-button icon="heroicon-o-pencil-square" label="Edit" variant="ghost" size="sm" wire:click="openEdit('{{ $record->id }}')" />
                                        <x-ui.icon-button icon="heroicon-o-trash" label="Hapus" variant="ghost" size="sm" wire:click="confirmDelete('{{ $record->id }}')" />
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </x-slot:body>
                </x-ui.table>
                @if ($records->hasPages())<div class="border-t border-border px-5 py-4 dark:border-slate-800">{{ $records->links() }}</div>@endif
            @endif
        </div>
    </x-ui.card>

    <x-master-data.form-drawer :title="$editingId ? 'Edit Role' : 'Tambah Role'">
        <div class="space-y-4">
            <x-ui.input label="Nama" wire:model="name" required :error="$errors->first('name')" />
            <x-ui.input label="Label" wire:model="label" :error="$errors->first('label')" />
            <x-ui.textarea label="Deskripsi" wire:model="description_field" :error="$errors->first('description')" rows="3" />
            <div>
                <label class="mb-2 block text-sm font-medium text-text-primary dark:text-white">Warna</label>
                <div class="flex items-center gap-3">
                    <input type="color" wire:model.live="color" class="h-10 w-14 cursor-pointer rounded-lg border border-border dark:border-slate-800" />
                    <x-ui.badge :style="'background-color: '.$color.'20; color: '.$color">{{ $label ?: $name ?: 'Preview' }}</x-ui.badge>
                </div>
            </div>
            <x-ui.toggle label="Status Aktif" wire:model="is_active" :checked="$is_active" />
        </div>
    </x-master-data.form-drawer>

    <x-master-data.detail-drawer title="Detail Role">
        @if ($detail)
            <dl class="space-y-4 text-sm">
                <div><dt class="text-text-secondary">Nama</dt><dd class="mt-1 font-medium">{{ $detail->name }}</dd></div>
                <div><dt class="text-text-secondary">Label</dt><dd class="mt-1">{{ $detail->label ?? '—' }}</dd></div>
                <div><dt class="text-text-secondary">Deskripsi</dt><dd class="mt-1">{{ $detail->description ?? '—' }}</dd></div>
                <div><dt class="text-text-secondary">Izin</dt><dd class="mt-1">{{ $detail->permissions->count() }} permission</dd></div>
            </dl>
        @endif
    </x-master-data.detail-drawer>

    @include('livewire.master-data.partials.delete-modal', ['title' => 'Hapus Role'])
</div>
