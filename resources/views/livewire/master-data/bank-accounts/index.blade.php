<div>
    <x-layout.page-header :title="$title" :description="$description" :breadcrumbs="[['label' => 'Master Data', 'url' => route('master-data.index')], ['label' => 'Rekening Bank']]" />
    <x-ui.card :padding="false">
        @include('livewire.master-data.partials.table-toolbar', ['searchPlaceholder' => 'Cari rekening...', 'addLabel' => 'Tambah Rekening'])
        <div wire:loading.flex wire:target="search,status,sortBy,delete,save,toggleActive" class="flex-col">@include('livewire.master-data.partials.table-skeleton')</div>
        <div wire:loading.remove wire:target="search,status,sortBy,delete,save,toggleActive">
            @if ($records->total() === 0)
                <x-ui.empty-state title="Belum ada rekening bank" description="Tambahkan rekening pembayaran DIKLAT." icon="heroicon-o-credit-card"><x-slot:actions><x-ui.button size="sm" icon="heroicon-o-plus" wire:click="openCreate">Tambah Rekening</x-ui.button></x-slot:actions></x-ui.empty-state>
            @else
                <x-ui.table>
                    <x-slot:head><tr>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Bank</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">No. Rekening</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Pemilik</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Utama</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Status</th>
                        <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-text-secondary">Aksi</th>
                    </tr></x-slot:head>
                    <x-slot:body>@foreach ($records as $record)<tr wire:key="bank-{{ $record->id }}" class="border-t border-border dark:border-slate-800">
                        <td class="px-5 py-3 text-sm font-medium">{{ $record->bank_name }}</td>
                        <td class="px-5 py-3 text-sm font-mono">{{ $record->account_number }}</td>
                        <td class="px-5 py-3 text-sm">{{ $record->account_holder }}</td>
                        <td class="px-5 py-3">@if($record->is_default)<x-ui.badge variant="primary" soft>Utama</x-ui.badge>@else—@endif</td>
                        <td class="px-5 py-3">@include('livewire.master-data.partials.status-badge', ['active' => $record->is_active])</td>
                        <td class="px-5 py-3 text-right">@include('livewire.master-data.partials.row-actions', ['id' => $record->id, 'showDetail' => false])</td>
                    </tr>@endforeach</x-slot:body>
                </x-ui.table>
                @if ($records->hasPages())<div class="border-t border-border px-5 py-4 dark:border-slate-800">{{ $records->links() }}</div>@endif
            @endif
        </div>
    </x-ui.card>
    <x-master-data.form-drawer :title="$editingId ? 'Edit Rekening' : 'Tambah Rekening'">
        <div class="space-y-4">
            <x-ui.input label="Nama Bank" wire:model="bank_name" required :error="$errors->first('bank_name')" />
            <x-ui.input label="Nomor Rekening" wire:model="account_number" required :error="$errors->first('account_number')" />
            <x-ui.input label="Pemilik Rekening" wire:model="account_holder" required :error="$errors->first('account_holder')" />
            <x-ui.input label="Cabang" wire:model="branch" :error="$errors->first('branch')" />
            <x-ui.toggle label="Rekening Utama" wire:model="is_default" :checked="$is_default" description="Hanya satu rekening yang ditandai sebagai utama." />
            <x-ui.toggle label="Status Aktif" wire:model="is_active" :checked="$is_active" />
        </div>
    </x-master-data.form-drawer>
    @include('livewire.master-data.partials.delete-modal', ['title' => 'Hapus Rekening Bank'])
</div>
