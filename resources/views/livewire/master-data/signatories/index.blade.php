<div>
    <x-layout.page-header :title="$title" :description="$description" :breadcrumbs="[['label' => 'Master Data', 'url' => route('master-data.index')], ['label' => 'Penandatangan']]" />
    <x-ui.card :padding="false">
        @include('livewire.master-data.partials.table-toolbar', ['searchPlaceholder' => 'Cari penandatangan...', 'addLabel' => 'Tambah Penandatangan'])
        <div wire:loading.flex wire:target="search,status,sortBy,delete,save,toggleActive" class="flex-col">@include('livewire.master-data.partials.table-skeleton')</div>
        <div wire:loading.remove wire:target="search,status,sortBy,delete,save,toggleActive">
            @if ($records->total() === 0)
                <x-ui.empty-state title="Belum ada penandatangan" description="Tambahkan pejabat penandatangan surat izin." icon="heroicon-o-pencil-square"><x-slot:actions><x-ui.button size="sm" icon="heroicon-o-plus" wire:click="openCreate">Tambah Penandatangan</x-ui.button></x-slot:actions></x-ui.empty-state>
            @else
                <x-ui.table>
                    <x-slot:head><tr>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Nama</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">NIP</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Jabatan</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Masa Berlaku</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Status</th>
                        <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-text-secondary">Aksi</th>
                    </tr></x-slot:head>
                    <x-slot:body>@foreach ($records as $record)<tr wire:key="sig-{{ $record->id }}" class="border-t border-border dark:border-slate-800">
                        <td class="px-5 py-3 text-sm font-medium">{{ $record->name }}</td>
                        <td class="px-5 py-3 text-sm">{{ $record->nip ?? '—' }}</td>
                        <td class="px-5 py-3 text-sm">{{ $record->position }}</td>
                        <td class="px-5 py-3 text-sm">{{ $record->valid_from?->format('d/m/Y') ?? '—' }} — {{ $record->valid_until?->format('d/m/Y') ?? '—' }}</td>
                        <td class="px-5 py-3">@include('livewire.master-data.partials.status-badge', ['active' => $record->is_active])</td>
                        <td class="px-5 py-3 text-right">@include('livewire.master-data.partials.row-actions', ['id' => $record->id])</td>
                    </tr>@endforeach</x-slot:body>
                </x-ui.table>
                @if ($records->hasPages())<div class="border-t border-border px-5 py-4 dark:border-slate-800">{{ $records->links() }}</div>@endif
            @endif
        </div>
    </x-ui.card>
    <x-master-data.form-drawer :title="$editingId ? 'Edit Penandatangan' : 'Tambah Penandatangan'" width="36rem">
        <div class="space-y-4">
            <x-ui.input label="Nama" wire:model="name" required :error="$errors->first('name')" />
            <x-ui.input label="NIP" wire:model="nip" :error="$errors->first('nip')" />
            <x-ui.input label="Jabatan" wire:model="position" required :error="$errors->first('position')" />
            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.date-picker label="Berlaku Dari" wire:model="valid_from" :error="$errors->first('valid_from')" />
                <x-ui.date-picker label="Berlaku Sampai" wire:model="valid_until" :error="$errors->first('valid_until')" />
            </div>
            <div>
                <x-ui.file-upload label="File Tanda Tangan" wire:model="signatureFile" accept=".png,.jpg,.jpeg" :error="$errors->first('signatureFile')" />
                @if ($signature_path && ! $signatureFile)
                    <p class="mt-2 text-xs text-text-secondary">File saat ini: {{ basename($signature_path) }}</p>
                @endif
            </div>
            <div>
                <x-ui.file-upload label="File Stempel" wire:model="stampFile" accept=".png,.jpg,.jpeg" :error="$errors->first('stampFile')" hint="Opsional. Tampil di samping tanda tangan pada surat izin." />
                @if ($stamp_path && ! $stampFile)
                    <p class="mt-2 text-xs text-text-secondary">File saat ini: {{ basename($stamp_path) }}</p>
                @endif
            </div>
            <x-ui.toggle label="Status Aktif" wire:model="is_active" :checked="$is_active" />
        </div>
    </x-master-data.form-drawer>
    <x-master-data.detail-drawer title="Detail Penandatangan">
        @if ($detail)
            <dl class="space-y-4 text-sm">
                <div><dt class="text-text-secondary">Nama</dt><dd class="mt-1 font-medium">{{ $detail->name }}</dd></div>
                <div><dt class="text-text-secondary">NIP</dt><dd class="mt-1">{{ $detail->nip ?? '—' }}</dd></div>
                <div><dt class="text-text-secondary">Jabatan</dt><dd class="mt-1">{{ $detail->position }}</dd></div>
                @if($detail->signature_path)
                    <div>
                        <dt class="text-text-secondary">Tanda Tangan</dt>
                        <dd class="mt-2"><img src="{{ Storage::url($detail->signature_path) }}" alt="Tanda tangan" class="max-h-24 rounded-lg border border-border" /></dd>
                    </div>
                @endif
                @if($detail->stamp_path)
                    <div>
                        <dt class="text-text-secondary">Stempel</dt>
                        <dd class="mt-2"><img src="{{ Storage::url($detail->stamp_path) }}" alt="Stempel" class="max-h-24 rounded-lg border border-border" /></dd>
                    </div>
                @endif
            </dl>
        @endif
    </x-master-data.detail-drawer>
    @include('livewire.master-data.partials.delete-modal', ['title' => 'Hapus Penandatangan'])
</div>
