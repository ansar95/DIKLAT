<div>
    <x-layout.page-header
        :title="$title"
        :description="$description"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Pemohon'],
        ]"
    >
        <x-slot:actions>
            <x-ui.button variant="outline" icon="heroicon-o-arrow-down-tray" wire:click="exportExcel">Excel</x-ui.button>
            <x-ui.button variant="outline" icon="heroicon-o-document-text" wire:click="exportCsv">CSV</x-ui.button>
            <x-ui.button variant="outline" icon="heroicon-o-document" wire:click="exportPdf">PDF</x-ui.button>
            <x-ui.button variant="ghost" icon="heroicon-o-printer" wire:click="printData">Cetak</x-ui.button>
            <x-ui.button icon="heroicon-o-plus" :href="route('applicants.create')">Tambah Pemohon</x-ui.button>
        </x-slot:actions>
    </x-layout.page-header>

    <x-ui.card class="mb-4" title="Filter & Pencarian">
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-6">
            <div class="xl:col-span-2">
                <x-ui.search-box placeholder="Cari nama, email, atau nomor HP..." wire:model.live.debounce.400ms="search" />
            </div>
            <x-ui.select label="Kampus" wire:model.live="campus_id">
                <option value="">Semua kampus</option>
                @foreach ($campuses as $campus)
                    <option value="{{ $campus->id }}">{{ $campus->name }}</option>
                @endforeach
            </x-ui.select>
            <x-ui.select label="Jenjang" wire:model.live="education_level_id">
                <option value="">Semua jenjang</option>
                @foreach ($educationLevels as $level)
                    <option value="{{ $level->id }}">{{ $level->name }}</option>
                @endforeach
            </x-ui.select>
            <x-ui.select label="Program Studi" wire:model.live="study_program_id">
                <option value="">Semua prodi</option>
                @foreach ($studyPrograms as $program)
                    <option value="{{ $program->id }}">{{ $program->name }}</option>
                @endforeach
            </x-ui.select>
            <x-ui.select label="Jenis Kelamin" wire:model.live="gender">
                <option value="">Semua</option>
                @foreach ($genders as $item)
                    <option value="{{ $item->value }}">{{ $item->label() }}</option>
                @endforeach
            </x-ui.select>
            <x-ui.select label="Status" wire:model.live="status">
                <option value="">Semua status</option>
                <option value="active">Aktif</option>
                <option value="inactive">Tidak Aktif</option>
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
                        <button type="button" wire:click="sortBy('full_name')" class="inline-flex items-center gap-1">Nama</button>
                    </th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Kampus / Prodi</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Kontak</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">
                        <button type="button" wire:click="sortBy('gender')" class="inline-flex items-center gap-1">JK</button>
                    </th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">
                        <button type="button" wire:click="sortBy('is_active')" class="inline-flex items-center gap-1">Status</button>
                    </th>
                    <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-text-secondary">Aksi</th>
                </tr>
            </x-slot:head>

            @if ($records->count())
                @foreach ($records as $record)
                    <tr class="border-t border-border dark:border-slate-800" wire:key="applicant-{{ $record->id }}">
                        <td class="px-5 py-3">
                            <div class="flex items-center gap-3">
                                @if ($record->photoUrl())
                                    <img src="{{ $record->photoUrl() }}" alt="{{ $record->full_name }}" class="h-10 w-10 rounded-xl object-cover">
                                @else
                                    <x-ui.avatar :name="$record->full_name" size="md" />
                                @endif
                                <div>
                                    <a href="{{ route('applicants.show', $record) }}" class="text-sm font-semibold text-primary hover:underline" wire:navigate>
                                        {{ $record->full_name }}
                                    </a>
                                    <p class="text-xs text-text-secondary">{{ $record->educationLevel?->name }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="px-5 py-3 text-sm">
                            <p class="font-medium">{{ $record->campus?->name }}</p>
                            <p class="text-xs text-text-secondary">{{ $record->studyProgram?->name }} · {{ $record->major?->name }}</p>
                        </td>
                        <td class="px-5 py-3 text-sm">
                            <p>{{ $record->email }}</p>
                            <p class="text-xs text-text-secondary">{{ $record->phone }}</p>
                        </td>
                        <td class="px-5 py-3 text-sm">{{ $record->gender?->label() }}</td>
                        <td class="px-5 py-3">
                            <x-ui.badge :variant="$record->is_active ? 'success' : 'gray'" soft>
                                {{ $record->is_active ? 'Aktif' : 'Tidak Aktif' }}
                            </x-ui.badge>
                        </td>
                        <td class="px-5 py-3">
                            <div class="flex items-center justify-end gap-1">
                                <x-ui.icon-button icon="heroicon-o-eye" label="Detail" variant="ghost" size="sm" :href="route('applicants.show', $record)" />
                                <x-ui.icon-button icon="heroicon-o-pencil-square" label="Ubah" variant="ghost" size="sm" :href="route('applicants.edit', $record)" />
                                <x-ui.icon-button
                                    icon="heroicon-o-power"
                                    label="Ubah status"
                                    variant="ghost"
                                    size="sm"
                                    wire:click="toggleActive('{{ $record->id }}')"
                                />
                                <x-ui.icon-button
                                    icon="heroicon-o-trash"
                                    label="Hapus"
                                    variant="danger"
                                    size="sm"
                                    wire:click="confirmDelete('{{ $record->id }}')"
                                />
                            </div>
                        </td>
                    </tr>
                @endforeach
            @else
                <x-slot:empty>
                    <x-ui.empty-state
                        title="Belum ada pemohon"
                        description="Tambahkan pemohon baru untuk memulai proses pengajuan izin."
                        icon="heroicon-o-users"
                    >
                        <x-slot:actions>
                            <x-ui.button size="sm" icon="heroicon-o-plus" :href="route('applicants.create')">Tambah Pemohon</x-ui.button>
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
        'title' => 'Hapus Pemohon',
        'message' => 'Data pemohon akan dihapus secara soft delete. Lanjutkan?',
    ])
</div>
