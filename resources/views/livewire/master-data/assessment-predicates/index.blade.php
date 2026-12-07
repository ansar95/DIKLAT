<div>
    <x-layout.page-header :title="$title" :description="$description" :breadcrumbs="[['label' => 'Master Data', 'url' => route('master-data.index')], ['label' => 'Predikat Penilaian']]" />
    @if ($rangesConfigured)
        <x-ui.alert type="info" class="mb-4">Rentang nilai sudah dikonfigurasi: predikat ditentukan otomatis dari nilai akhir pada metode Nilai Angka. Penilaian yang sudah final tetap memakai predikat saat difinalisasi.</x-ui.alert>
    @else
        <x-ui.alert type="warning" class="mb-4">Rentang nilai belum dikonfigurasi. Predikat dipilih manual oleh petugas berwenang. Isi Nilai Minimum dan Maksimum bila DIKLAT telah menetapkan rentang resmi agar predikat dapat dihitung otomatis.</x-ui.alert>
    @endif
    <x-ui.card :padding="false">
        @include('livewire.master-data.partials.table-toolbar', [
            'searchPlaceholder' => 'Cari kode atau nama predikat...',
            'addLabel' => 'Tambah Predikat',
        ])
        <div wire:loading.flex wire:target="search,status,sortBy,delete,save,toggleActive" class="flex-col">@include('livewire.master-data.partials.table-skeleton')</div>
        <div wire:loading.remove wire:target="search,status,sortBy,delete,save,toggleActive">
            @if ($records->total() === 0)
                <x-ui.empty-state title="Belum ada predikat" description="Tambahkan predikat yang digunakan pada Penilaian Akhir Magang." icon="heroicon-o-trophy"><x-slot:actions><x-ui.button size="sm" icon="heroicon-o-plus" wire:click="openCreate">Tambah Predikat</x-ui.button></x-slot:actions></x-ui.empty-state>
            @else
                <x-ui.table>
                    <x-slot:head><tr>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Urutan</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Kode</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Nama</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Rentang Nilai</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Status</th>
                        <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-text-secondary">Aksi</th>
                    </tr></x-slot:head>
                    <x-slot:body>@foreach ($records as $record)<tr wire:key="predikat-{{ $record->id }}" class="border-t border-border dark:border-slate-800">
                        <td class="px-5 py-3 text-sm tabular-nums">{{ $record->sort_order }}</td>
                        <td class="px-5 py-3 font-mono text-sm font-semibold">{{ $record->code }}</td>
                        <td class="px-5 py-3 text-sm">
                            <span class="font-medium">{{ $record->name }}</span>
                            @if ($record->description)<span class="block text-xs text-text-secondary">{{ \Illuminate\Support\Str::limit($record->description, 80) }}</span>@endif
                        </td>
                        <td class="px-5 py-3 text-sm">
                            @if ($record->hasRange())
                                <span class="tabular-nums">{{ $record->rangeLabel() }}</span>
                            @else
                                <span class="text-text-secondary">Belum dikonfigurasi</span>
                            @endif
                        </td>
                        <td class="px-5 py-3">@include('livewire.master-data.partials.status-badge', ['active' => $record->is_active])</td>
                        <td class="px-5 py-3 text-right">@include('livewire.master-data.partials.row-actions', ['id' => $record->id])</td>
                    </tr>@endforeach</x-slot:body>
                </x-ui.table>
                @if ($records->hasPages())<div class="border-t border-border px-5 py-4 dark:border-slate-800">{{ $records->links() }}</div>@endif
            @endif
        </div>
    </x-ui.card>
    <x-master-data.form-drawer :title="$editingId ? 'Edit Predikat' : 'Tambah Predikat'" width="34rem">
        <div class="space-y-4">
            <div class="grid gap-4 sm:grid-cols-3">
                <div class="sm:col-span-2"><x-ui.input label="Kode" wire:model="code" required placeholder="Contoh: B+" hint="Huruf kapital, angka, tanda + atau -." :error="$errors->first('code')" class="uppercase" /></div>
                <x-ui.input label="Urutan" type="number" min="0" wire:model="sort_order" :error="$errors->first('sort_order')" />
            </div>
            <x-ui.input label="Nama" wire:model="name" required placeholder="Contoh: B+" :error="$errors->first('name')" />
            <div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.input label="Nilai Minimum" type="number" step="0.01" wire:model="min_score" :error="$errors->first('min_score')" />
                    <x-ui.input label="Nilai Maksimum" type="number" step="0.01" wire:model="max_score" :error="$errors->first('max_score')" />
                </div>
                <p class="mt-1 text-xs text-text-secondary">Opsional. Kosongkan bila rentang resmi belum ditetapkan DIKLAT. Rentang predikat aktif tidak boleh tumpang tindih.</p>
            </div>
            <x-ui.textarea label="Keterangan" wire:model="description_text" rows="3" :error="$errors->first('description')" />
            <x-ui.toggle label="Status Aktif" wire:model="is_active" :checked="$is_active" />
        </div>
    </x-master-data.form-drawer>
    <x-master-data.detail-drawer title="Detail Predikat">@if ($detail)<dl class="space-y-4 text-sm">
        <div><dt class="text-text-secondary">Kode</dt><dd class="mt-1 font-mono font-semibold">{{ $detail->code }}</dd></div>
        <div><dt class="text-text-secondary">Nama</dt><dd class="mt-1 font-medium">{{ $detail->name }}</dd></div>
        <div><dt class="text-text-secondary">Rentang Nilai</dt><dd class="mt-1">{{ $detail->rangeLabel() }}</dd></div>
        <div><dt class="text-text-secondary">Urutan</dt><dd class="mt-1">{{ $detail->sort_order }}</dd></div>
        <div><dt class="text-text-secondary">Keterangan</dt><dd class="mt-1 whitespace-pre-line">{{ $detail->description ?? '—' }}</dd></div>
        <div><dt class="text-text-secondary">Status</dt><dd class="mt-1">@include('livewire.master-data.partials.status-badge', ['active' => $detail->is_active])</dd></div>
    </dl>@endif</x-master-data.detail-drawer>
    @include('livewire.master-data.partials.delete-modal', ['title' => 'Hapus Predikat'])
</div>
