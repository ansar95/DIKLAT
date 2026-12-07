<div>
    <x-layout.page-header :title="$title" :description="$description" :breadcrumbs="[['label' => 'Master Data', 'url' => route('master-data.index')], ['label' => 'Clinical Instructor']]" />
    <x-ui.card :padding="false">
        @include('livewire.master-data.partials.table-toolbar', [
            'searchPlaceholder' => 'Cari nama, NIP, jabatan...',
            'addLabel' => 'Tambah CI',
            'filterView' => 'livewire.master-data.partials.filters.unit-select',
            'filterData' => ['units' => $units],
        ])
        <div wire:loading.flex wire:target="search,status,filterUnitId,sortBy,delete,save,toggleActive" class="flex-col">@include('livewire.master-data.partials.table-skeleton')</div>
        <div wire:loading.remove wire:target="search,status,filterUnitId,sortBy,delete,save,toggleActive">
            @if ($records->total() === 0)
                <x-ui.empty-state title="Belum ada Clinical Instructor" description="Tambahkan CI yang dapat dipilih saat menempatkan peserta magang." icon="heroicon-o-user-circle"><x-slot:actions><x-ui.button size="sm" icon="heroicon-o-plus" wire:click="openCreate">Tambah CI</x-ui.button></x-slot:actions></x-ui.empty-state>
            @else
                <x-ui.table>
                    <x-slot:head><tr>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Nama</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">NIP / Identitas</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Jabatan</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Unit / Ruangan</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Kontak</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Status</th>
                        <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-text-secondary">Aksi</th>
                    </tr></x-slot:head>
                    <x-slot:body>@foreach ($records as $record)<tr wire:key="ci-{{ $record->id }}" class="border-t border-border dark:border-slate-800">
                        <td class="px-5 py-3 text-sm font-medium">{{ $record->name }}</td>
                        <td class="px-5 py-3 text-sm">{{ $record->identity_number ?? '—' }}</td>
                        <td class="px-5 py-3 text-sm">{{ $record->position ?? '—' }}</td>
                        <td class="px-5 py-3 text-sm">{{ $record->unit?->name ?? '—' }}</td>
                        <td class="px-5 py-3 text-sm">
                            {{ $record->phone ?? '—' }}
                            @if ($record->email)<span class="block text-xs text-text-secondary">{{ $record->email }}</span>@endif
                        </td>
                        <td class="px-5 py-3">@include('livewire.master-data.partials.status-badge', ['active' => $record->is_active])</td>
                        <td class="px-5 py-3 text-right">@include('livewire.master-data.partials.row-actions', ['id' => $record->id])</td>
                    </tr>@endforeach</x-slot:body>
                </x-ui.table>
                @if ($records->hasPages())<div class="border-t border-border px-5 py-4 dark:border-slate-800">{{ $records->links() }}</div>@endif
            @endif
        </div>
    </x-ui.card>
    <x-master-data.form-drawer :title="$editingId ? 'Edit Clinical Instructor' : 'Tambah Clinical Instructor'" width="36rem">
        <div class="space-y-4">
            <x-ui.input label="Nama" wire:model="name" required :error="$errors->first('name')" />
            <x-ui.input label="NIP / Nomor Identitas" wire:model="identity_number" :error="$errors->first('identity_number')" />
            <x-ui.input label="Jabatan" wire:model="position" placeholder="Contoh: Perawat Ahli Madya" :error="$errors->first('position')" />
            <x-ui.select label="Unit / Ruangan" wire:model="hospital_unit_id" :error="$errors->first('hospital_unit_id')" hint="Informasi pendukung; CI tetap dapat dipilih untuk ruangan mana pun.">
                <option value="">Tidak ditentukan</option>
                @foreach ($units as $unit)
                    <option value="{{ $unit->id }}">{{ $unit->name }}{{ $unit->is_active ? '' : ' (nonaktif)' }}</option>
                @endforeach
            </x-ui.select>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.input label="Nomor HP" wire:model="phone" :error="$errors->first('phone')" />
                <x-ui.input label="Email" type="email" wire:model="email" :error="$errors->first('email')" />
            </div>
            <x-ui.input label="Urutan" type="number" wire:model="sort_order" :error="$errors->first('sort_order')" />
            <x-ui.toggle label="Status Aktif" wire:model="is_active" :checked="$is_active" />
            <p class="text-xs text-text-secondary">CI nonaktif tidak dapat dipilih untuk penempatan baru, tetapi tetap tampil pada penempatan lama.</p>
        </div>
    </x-master-data.form-drawer>
    <x-master-data.detail-drawer title="Detail Clinical Instructor">@if ($detail)<dl class="space-y-4 text-sm">
        <div><dt class="text-text-secondary">Nama</dt><dd class="mt-1 font-medium">{{ $detail->name }}</dd></div>
        <div><dt class="text-text-secondary">NIP / Nomor Identitas</dt><dd class="mt-1">{{ $detail->identity_number ?? '—' }}</dd></div>
        <div><dt class="text-text-secondary">Jabatan</dt><dd class="mt-1">{{ $detail->position ?? '—' }}</dd></div>
        <div><dt class="text-text-secondary">Unit / Ruangan</dt><dd class="mt-1">{{ $detail->unit?->name ?? '—' }}</dd></div>
        <div><dt class="text-text-secondary">Kontak</dt><dd class="mt-1">{{ $detail->phone ?? '—' }} · {{ $detail->email ?? '—' }}</dd></div>
        <div><dt class="text-text-secondary">Jumlah periode penempatan</dt><dd class="mt-1 font-medium">{{ number_format($detail->placement_count) }}</dd></div>
        <div><dt class="text-text-secondary">Status</dt><dd class="mt-1">@include('livewire.master-data.partials.status-badge', ['active' => $detail->is_active])</dd></div>
    </dl>@endif</x-master-data.detail-drawer>
    @include('livewire.master-data.partials.delete-modal', ['title' => 'Hapus Clinical Instructor'])
</div>
