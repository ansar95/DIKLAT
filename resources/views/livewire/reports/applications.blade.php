<div>
    <x-layout.page-header
        :title="$title"
        :description="$description"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Laporan', 'url' => route('reports.index')],
            ['label' => $title],
        ]"
    >
        <x-slot:actions>
            @include('livewire.reports.partials.export-actions')
        </x-slot:actions>
    </x-layout.page-header>

    @include('livewire.reports.partials.filter-panel', ['options' => $options])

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
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Jenis Layanan</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">
                        <button type="button" wire:click="sortBy('title')">Judul / Tujuan</button>
                    </th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Kampus / Prodi</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">
                        <button type="button" wire:click="sortBy('status')">Status</button>
                    </th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">
                        <button type="button" wire:click="sortBy('submitted_at')">Tanggal Pengajuan</button>
                    </th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">SLA (hari)</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Petugas Terakhir</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">No. Surat</th>
                </tr>
            </x-slot:head>

            @if ($records->count())
                @foreach ($records as $record)
                    <tr class="border-t border-border dark:border-slate-800" wire:key="app-{{ $record->id }}">
                        <td class="px-5 py-3 text-sm font-semibold">{{ $record->displayNumber() }}</td>
                        <td class="px-5 py-3 text-sm">
                            <p class="font-medium">{{ $record->applicant?->full_name }}</p>
                            <p class="text-xs text-text-secondary">{{ $record->applicant?->email }}</p>
                        </td>
                        <td class="px-5 py-3 text-sm">{{ $record->type?->label() }}</td>
                        <td class="px-5 py-3 text-sm"><p class="line-clamp-2 max-w-xs">{{ $record->title }}</p></td>
                        <td class="px-5 py-3 text-sm text-text-secondary">
                            <p>{{ $record->applicant?->campus?->name ?? '—' }}</p>
                            <p class="text-xs">{{ $record->applicant?->studyProgram?->name ?? '—' }}</p>
                        </td>
                        <td class="px-5 py-3">
                            <x-ui.badge :variant="$record->status?->color() ?? 'gray'">{{ $record->status?->label() }}</x-ui.badge>
                        </td>
                        <td class="px-5 py-3 text-sm text-text-secondary">{{ $record->submitted_at?->format('d/m/Y H:i') ?? '—' }}</td>
                        <td class="px-5 py-3 text-sm text-text-secondary">{{ $record->completion_days ?? '—' }}</td>
                        <td class="px-5 py-3 text-sm text-text-secondary">{{ $record->last_petugas ?? '—' }}</td>
                        <td class="px-5 py-3 text-sm">{{ $record->issuedLetter?->letter_number ?? '—' }}</td>
                    </tr>
                @endforeach
            @else
                <tr>
                    <td colspan="10" class="px-5 py-10">
                        <x-ui.empty-state title="Tidak ada data" description="Sesuaikan filter untuk menampilkan permohonan." icon="heroicon-o-clipboard-document-list" />
                    </td>
                </tr>
            @endif
        </x-ui.table>

        <div class="mt-4">{{ $records->links() }}</div>
    </div>
</div>
