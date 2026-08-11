<div>
    <x-layout.page-header
        :title="$title"
        :description="$description"
        :breadcrumbs="[
            ['label' => 'Master Data', 'url' => route('master-data.index')],
            ['label' => 'Layanan'],
        ]"
    />

    <x-ui.card :padding="false">
        @include('livewire.master-data.partials.table-toolbar', [
            'searchPlaceholder' => 'Cari layanan...',
            'addLabel' => 'Tambah Layanan',
        ])

        <div wire:loading.flex wire:target="search,status,sortBy,delete,save,toggleActive" class="flex-col">
            @include('livewire.master-data.partials.table-skeleton')
        </div>

        <div wire:loading.remove wire:target="search,status,sortBy,delete,save,toggleActive">
            @if ($records->total() === 0)
                <x-ui.empty-state
                    title="Belum ada layanan"
                    description="Tambahkan jenis layanan izin penelitian atau pengambilan data."
                    icon="heroicon-o-briefcase"
                >
                    <x-slot:actions>
                        <x-ui.button size="sm" icon="heroicon-o-plus" wire:click="openCreate">Tambah Layanan</x-ui.button>
                    </x-slot:actions>
                </x-ui.empty-state>
            @else
                <x-ui.table>
                    <x-slot:head>
                        <tr>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Nama</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Kode</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">SLA</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Urutan</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Status</th>
                            <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-text-secondary">Aksi</th>
                        </tr>
                    </x-slot:head>
                    <x-slot:body>
                        @foreach ($records as $record)
                            <tr wire:key="service-{{ $record->id }}" class="border-t border-border dark:border-slate-800">
                                <td class="px-5 py-3 text-sm font-medium">{{ $record->name }}</td>
                                <td class="px-5 py-3 text-sm"><x-ui.badge variant="secondary" soft>{{ $record->code }}</x-ui.badge></td>
                                <td class="px-5 py-3 text-sm">{{ $record->sla_days }} hari</td>
                                <td class="px-5 py-3 text-sm">{{ $record->sort_order }}</td>
                                <td class="px-5 py-3">@include('livewire.master-data.partials.status-badge', ['active' => $record->is_active])</td>
                                <td class="px-5 py-3 text-right">@include('livewire.master-data.partials.row-actions', ['id' => $record->id, 'showDetail' => false])</td>
                            </tr>
                        @endforeach
                    </x-slot:body>
                </x-ui.table>

                @if ($records->hasPages())
                    <div class="border-t border-border px-5 py-4 dark:border-slate-800">
                        {{ $records->links() }}
                    </div>
                @endif
            @endif
        </div>
    </x-ui.card>

    <x-master-data.form-drawer :title="$editingId ? 'Edit Layanan' : 'Tambah Layanan'" width="36rem">
        <div class="space-y-4">
            <x-ui.input label="Nama" name="name" wire:model="name" required :error="$errors->first('name')" />
            <x-ui.input label="Kode" name="code" wire:model="code" required :error="$errors->first('code')" />
            <x-ui.textarea label="Deskripsi" name="description" wire:model="description_field" rows="3" :error="$errors->first('description')" />
            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.input label="SLA (hari)" name="sla_days" type="number" wire:model="sla_days" required :error="$errors->first('sla_days')" />
                <x-ui.input label="Urutan" name="sort_order" type="number" wire:model="sort_order" :error="$errors->first('sort_order')" />
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.input label="Ikon" name="icon" wire:model="icon" hint="Contoh: heroicon-o-document-text" :error="$errors->first('icon')" />
                <x-ui.input label="Warna Badge" name="badge_color" wire:model="badge_color" :error="$errors->first('badge_color')" />
            </div>
            <x-ui.toggle label="Status Aktif" name="is_active" wire:model="is_active" :checked="$is_active" :error="$errors->first('is_active')" />
        </div>
    </x-master-data.form-drawer>

    @include('livewire.master-data.partials.delete-modal', [
        'title' => 'Hapus Layanan',
        'message' => 'Layanan yang dihapus tidak dapat dikembalikan. Persyaratan dan tarif terkait mungkin terpengaruh.',
    ])
</div>
