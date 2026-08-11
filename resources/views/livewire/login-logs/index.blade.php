<div>
    <x-layout.page-header :title="$title" :description="$description" :breadcrumbs="[['label' => 'Manajemen Pengguna'], ['label' => 'Log Login']]" />

    <x-ui.card :padding="false">
        <div class="space-y-4 p-5">
            <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                <div class="flex flex-1 flex-col gap-3 sm:flex-row sm:flex-wrap">
                    <x-ui.search-box class="min-w-[200px] flex-1" placeholder="Cari log login..." wire:model.live.debounce.300ms="search" />
                    <x-ui.select name="status_filter" class="sm:w-44" wire:model.live="status">
                        <option value="">Semua Status</option>
                        @foreach ($statusOptions as $option)
                            <option value="{{ $option->value }}">{{ $option->label() }}</option>
                        @endforeach
                    </x-ui.select>
                    <x-ui.input type="date" label="" wire:model.live="date_from" class="sm:w-40" />
                    <x-ui.input type="date" label="" wire:model.live="date_to" class="sm:w-40" />
                </div>
                @can('export', App\Models\LoginLog::class)
                    <x-ui.button variant="outline" icon="heroicon-o-arrow-down-tray" wire:click="exportExcel">Export Excel</x-ui.button>
                @endcan
            </div>
        </div>

        <div wire:loading.flex wire:target="search,status,date_from,date_to" class="flex-col">@include('livewire.master-data.partials.table-skeleton')</div>
        <div wire:loading.remove wire:target="search,status,date_from,date_to">
            @if ($records->total() === 0)
                <x-ui.empty-state title="Belum ada log login" description="Log akan tercatat saat petugas masuk." icon="heroicon-o-clock" />
            @else
                <x-ui.table>
                    <x-slot:head><tr>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Nama</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Username</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Login</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Logout</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">IP</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Browser</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Status</th>
                        <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-text-secondary">Aksi</th>
                    </tr></x-slot:head>
                    <x-slot:body>
                        @foreach ($records as $record)
                            <tr wire:key="log-{{ $record->id }}" class="border-t border-border dark:border-slate-800">
                                <td class="px-5 py-3 text-sm">{{ $record->name ?? '—' }}</td>
                                <td class="px-5 py-3 text-sm">{{ $record->username ?? '—' }}</td>
                                <td class="px-5 py-3 text-sm">{{ $record->logged_in_at?->format('d/m/Y H:i') ?? '—' }}</td>
                                <td class="px-5 py-3 text-sm">{{ $record->logged_out_at?->format('d/m/Y H:i') ?? '—' }}</td>
                                <td class="px-5 py-3 text-sm font-mono text-xs">{{ $record->ip_address ?? '—' }}</td>
                                <td class="px-5 py-3 text-sm">{{ $record->browser ?? '—' }}</td>
                                <td class="px-5 py-3">
                                    @php
                                        $badgeVariant = match ($record->status?->value) {
                                            'success' => 'success',
                                            'failed' => 'danger',
                                            default => 'secondary',
                                        };
                                    @endphp
                                    <x-ui.badge :variant="$badgeVariant">{{ $record->status?->label() ?? '—' }}</x-ui.badge>
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <x-ui.icon-button icon="heroicon-o-eye" label="Detail" variant="ghost" size="sm" wire:click="openDetail('{{ $record->id }}')" />
                                </td>
                            </tr>
                        @endforeach
                    </x-slot:body>
                </x-ui.table>
                @if ($records->hasPages())<div class="border-t border-border px-5 py-4 dark:border-slate-800">{{ $records->links() }}</div>@endif
            @endif
        </div>
    </x-ui.card>

    <x-master-data.detail-drawer title="Detail Log Login">
        @if ($detail)
            <dl class="space-y-4 text-sm">
                <div><dt class="text-text-secondary">Nama</dt><dd class="mt-1 font-medium">{{ $detail->name ?? '—' }}</dd></div>
                <div><dt class="text-text-secondary">Username</dt><dd class="mt-1">{{ $detail->username ?? '—' }}</dd></div>
                <div><dt class="text-text-secondary">Email</dt><dd class="mt-1">{{ $detail->email ?? '—' }}</dd></div>
                <div><dt class="text-text-secondary">Waktu Login</dt><dd class="mt-1">{{ $detail->logged_in_at?->format('d/m/Y H:i:s') ?? '—' }}</dd></div>
                <div><dt class="text-text-secondary">Waktu Logout</dt><dd class="mt-1">{{ $detail->logged_out_at?->format('d/m/Y H:i:s') ?? '—' }}</dd></div>
                <div><dt class="text-text-secondary">IP Address</dt><dd class="mt-1 font-mono">{{ $detail->ip_address ?? '—' }}</dd></div>
                <div><dt class="text-text-secondary">Browser</dt><dd class="mt-1">{{ $detail->browser ?? '—' }}</dd></div>
                <div><dt class="text-text-secondary">Platform</dt><dd class="mt-1">{{ $detail->platform ?? '—' }}</dd></div>
                <div><dt class="text-text-secondary">Device</dt><dd class="mt-1">{{ $detail->device ?? '—' }}</dd></div>
                <div><dt class="text-text-secondary">Status</dt><dd class="mt-1">{{ $detail->status?->label() ?? '—' }}</dd></div>
                @if ($detail->notes)
                    <div><dt class="text-text-secondary">Catatan</dt><dd class="mt-1">{{ $detail->notes }}</dd></div>
                @endif
            </dl>
        @endif
    </x-master-data.detail-drawer>
</div>
