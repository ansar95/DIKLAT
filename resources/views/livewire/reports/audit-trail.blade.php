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

    @include('livewire.reports.partials.filter-panel', ['options' => $options, 'showType' => false, 'showAudit' => true, 'users' => $users])

    <div wire:loading.delay class="mb-4">
        <x-ui.skeleton variant="table-row" :lines="5" />
    </div>

    <div wire:loading.remove.delay>
        <x-ui.table>
            <x-slot:head>
                <tr>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Waktu</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Pengguna</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Modul</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Aktivitas</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Registrasi</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">IP / Browser</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Hasil</th>
                </tr>
            </x-slot:head>

            @if ($records->count())
                @foreach ($records as $record)
                    <tr class="border-t border-border dark:border-slate-800" wire:key="audit-{{ md5(json_encode([$record->occurred_at ?? '', $record->user_name ?? '', $record->activity ?? '', $record->module ?? ''])) }}">
                        <td class="px-5 py-3 text-sm text-text-secondary">
                            {{ $record->occurred_at instanceof \DateTimeInterface ? $record->occurred_at->format('d/m/Y H:i') : ($record->occurred_at ?? '—') }}
                        </td>
                        <td class="px-5 py-3 text-sm font-medium">{{ $record->user_name ?? '—' }}</td>
                        <td class="px-5 py-3 text-sm">{{ $record->module ?? '—' }}</td>
                        <td class="px-5 py-3 text-sm">{{ $record->activity ?? '—' }}</td>
                        <td class="px-5 py-3 text-sm">{{ $record->registration_number ?? '—' }}</td>
                        <td class="px-5 py-3 text-sm text-text-secondary">
                            <p>{{ $record->ip_address ?? '—' }}</p>
                            <p class="text-xs">{{ $record->browser ?? '—' }}</p>
                        </td>
                        <td class="px-5 py-3 text-sm">{{ $record->result ?? '—' }}</td>
                    </tr>
                @endforeach
            @else
                <tr>
                    <td colspan="7" class="px-5 py-10">
                        <x-ui.empty-state title="Tidak ada aktivitas" description="Riwayat audit akan muncul sesuai filter." icon="heroicon-o-shield-check" />
                    </td>
                </tr>
            @endif
        </x-ui.table>

        <div class="mt-4">{{ $records->links() }}</div>
    </div>
</div>
