<div>
    <x-layout.page-header
        :title="$title"
        :description="$description"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Pengajuan'],
        ]"
    >
        <x-slot:actions>
            <x-ui.button variant="outline" icon="heroicon-o-arrow-down-tray" wire:click="exportExcel">Excel</x-ui.button>
            <x-ui.button variant="outline" icon="heroicon-o-document-text" wire:click="exportCsv">CSV</x-ui.button>
            <x-ui.button variant="outline" icon="heroicon-o-document" wire:click="exportPdf">PDF</x-ui.button>
            <x-ui.button variant="ghost" icon="heroicon-o-printer" wire:click="printData">Cetak</x-ui.button>
            <x-ui.button icon="heroicon-o-plus" :href="route('applications.create')">Tambah Pengajuan</x-ui.button>
        </x-slot:actions>
    </x-layout.page-header>

    <x-ui.card class="mb-4" title="Filter & Pencarian">
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-5">
            <div class="xl:col-span-2">
                <x-ui.search-box placeholder="Cari nomor, pemohon, atau judul..." wire:model.live.debounce.400ms="search" />
            </div>
            <x-ui.select label="Jenis Layanan" wire:model.live="type">
                <option value="">Semua layanan</option>
                @foreach ($types as $item)
                    <option value="{{ $item->value }}">{{ $item->label() }}</option>
                @endforeach
            </x-ui.select>
            <x-ui.select label="Unit Tujuan" wire:model.live="hospital_unit_id">
                <option value="">Semua unit</option>
                @foreach ($hospitalUnits as $unit)
                    <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                @endforeach
            </x-ui.select>
            <x-ui.select label="Status" wire:model.live="status">
                <option value="">Semua status</option>
                @foreach ($statuses as $item)
                    <option value="{{ $item->value }}">{{ $item->label() }}</option>
                @endforeach
            </x-ui.select>
        </div>
    </x-ui.card>

    <div wire:loading.delay class="mb-4">
        <x-ui.skeleton variant="table-row" :lines="5" />
    </div>

    <div wire:loading.remove.delay>
        <x-ui.table>
            <x-slot:head>
                <tr>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">
                        <button type="button" wire:click="sortBy('registration_number')">Nomor Registrasi</button>
                    </th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Nama Pemohon</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">
                        <button type="button" wire:click="sortBy('type')">Jenis Layanan</button>
                    </th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">
                        <button type="button" wire:click="sortBy('title')">Judul</button>
                    </th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Unit Tujuan</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">
                        <button type="button" wire:click="sortBy('submitted_at')">Tanggal</button>
                    </th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">
                        <button type="button" wire:click="sortBy('status')">Status</button>
                    </th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">SLA</th>
                    <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-text-secondary">Aksi</th>
                </tr>
            </x-slot:head>

            @if ($records->count())
                @foreach ($records as $record)
                    <tr class="border-t border-border dark:border-slate-800" wire:key="application-{{ $record->id }}">
                        <td class="px-5 py-3">
                            <a href="{{ route('applications.show', $record) }}" class="text-sm font-semibold text-primary hover:underline" wire:navigate>
                                {{ $record->displayNumber() }}
                            </a>
                        </td>
                        <td class="px-5 py-3 text-sm">
                            <p class="font-medium">{{ $record->applicant?->full_name }}</p>
                            <p class="text-xs text-text-secondary">{{ $record->applicant?->email }}</p>
                        </td>
                        <td class="px-5 py-3 text-sm">{{ $record->service?->name ?? $record->type?->label() }}</td>
                        <td class="px-5 py-3 text-sm">
                            <p class="line-clamp-2 max-w-xs">{{ $record->title }}</p>
                        </td>
                        <td class="px-5 py-3 text-sm">
                            <p class="line-clamp-2 max-w-[12rem]">{{ $record->hospitalUnits->pluck('name')->implode(', ') ?: '—' }}</p>
                        </td>
                        <td class="px-5 py-3 text-sm text-text-secondary">
                            {{ ($record->submitted_at ?? $record->created_at)?->format('d/m/Y') }}
                        </td>
                        <td class="px-5 py-3">
                            <x-ui.badge :variant="$record->status?->color() ?? 'gray'">{{ $record->status?->label() }}</x-ui.badge>
                        </td>
                        <td class="px-5 py-3">
                            <x-ui.badge :variant="$record->slaTone()">{{ $record->slaLabel() }}</x-ui.badge>
                        </td>
                        <td class="px-5 py-3">
                            <div class="flex items-center justify-end gap-1">
                                <x-ui.icon-button icon="heroicon-o-eye" label="Detail" variant="ghost" size="sm" :href="route('applications.show', $record)" />
                                @if ($record->status === \App\Support\Enums\ApplicationStatus::RevisionRequired)
                                    <x-ui.icon-button icon="heroicon-o-arrow-path" label="Revisi Dokumen" variant="secondary" size="sm" :href="route('applications.show', $record)" />
                                @endif
                                @if ($record->isDraft())
                                    <x-ui.icon-button icon="heroicon-o-pencil-square" label="Ubah" variant="ghost" size="sm" :href="route('applications.edit', $record)" />
                                    <x-ui.icon-button icon="heroicon-o-trash" label="Hapus" variant="danger" size="sm" wire:click="confirmDelete('{{ $record->id }}')" />
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            @else
                <x-slot:empty>
                    <x-ui.empty-state
                        title="Belum ada pengajuan"
                        description="Buat pengajuan baru untuk izin penelitian atau pengambilan data."
                        icon="heroicon-o-document-text"
                    >
                        <x-slot:actions>
                            <x-ui.button :href="route('applications.create')" icon="heroicon-o-plus">Tambah Pengajuan</x-ui.button>
                        </x-slot:actions>
                    </x-ui.empty-state>
                </x-slot:empty>
            @endif
        </x-ui.table>

        <div class="mt-4">
            {{ $records->links() }}
        </div>
    </div>

    @include('livewire.master-data.partials.delete-modal', [
        'title' => 'Hapus Draft Pengajuan',
        'message' => 'Draft pengajuan akan dihapus secara soft delete. Lanjutkan?',
    ])
</div>
