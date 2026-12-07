<div>
    <x-layout.page-header
        :title="$title"
        :description="$description"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Magang'],
            ['label' => 'Surat Masuk'],
        ]"
    >
        <x-slot:actions>
            @can('create', \App\Models\Magang\MagangSuratMasuk::class)
                <x-ui.button icon="heroicon-o-plus" :href="route('magang.surat-masuk.create')" wire:navigate>
                    Tambah Surat Masuk
                </x-ui.button>
            @endcan
        </x-slot:actions>
    </x-layout.page-header>

    <x-ui.card class="mb-4" title="Filter & Pencarian">
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-6">
            <div class="md:col-span-2">
                <x-ui.search-box placeholder="Cari nomor surat, perihal, institusi, atau nama peserta..." wire:model.live.debounce.400ms="search" />
            </div>
            <x-ui.select label="Institusi / Kampus" wire:model.live="campus_id">
                <option value="">Semua institusi</option>
                @foreach ($campuses as $campus)
                    <option value="{{ $campus->id }}">{{ $campus->name }}</option>
                @endforeach
            </x-ui.select>
            <x-ui.select label="Status" wire:model.live="status">
                <option value="">Semua status</option>
                @foreach ($statuses as $item)
                    <option value="{{ $item->value }}">{{ $item->label() }}</option>
                @endforeach
            </x-ui.select>
            <x-ui.input type="date" label="Diterima Dari" wire:model.live="date_from" />
            <x-ui.input type="date" label="Diterima Sampai" wire:model.live="date_to" />
        </div>
        @if ($search !== '' || $status !== '' || $campus_id !== '' || $date_from !== '' || $date_to !== '')
            <div class="mt-3 flex justify-end">
                <x-ui.button variant="ghost" size="sm" icon="heroicon-o-x-mark" wire:click="resetFilters">Reset filter</x-ui.button>
            </div>
        @endif
    </x-ui.card>

    <div wire:loading.delay class="mb-4 w-full">
        <x-ui.skeleton variant="table-row" :lines="5" />
    </div>

    @php
        $sortIcon = fn (string $column) => $sort === $column ? ($direction === 'asc' ? '↑' : '↓') : '';
        $th = 'px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary';
    @endphp

    <div wire:loading.remove.delay>
        <x-ui.table>
            <x-slot:head>
                <tr>
                    <th class="{{ $th }} w-12">No</th>
                    <th class="{{ $th }}"><button type="button" wire:click="sortBy('letter_number')">Nomor Surat {{ $sortIcon('letter_number') }}</button></th>
                    <th class="{{ $th }}"><button type="button" wire:click="sortBy('letter_date')">Tanggal Surat {{ $sortIcon('letter_date') }}</button></th>
                    <th class="{{ $th }}">Institusi / Kampus</th>
                    <th class="{{ $th }}"><button type="button" wire:click="sortBy('subject')">Perihal {{ $sortIcon('subject') }}</button></th>
                    <th class="{{ $th }} text-center"><button type="button" wire:click="sortBy('peserta_count')">Jumlah Peserta {{ $sortIcon('peserta_count') }}</button></th>
                    <th class="{{ $th }}"><button type="button" wire:click="sortBy('received_date')">Tanggal Diterima {{ $sortIcon('received_date') }}</button></th>
                    <th class="{{ $th }}"><button type="button" wire:click="sortBy('status')">Status {{ $sortIcon('status') }}</button></th>
                    <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-text-secondary">Aksi</th>
                </tr>
            </x-slot:head>

            @if ($records->count())
                @foreach ($records as $record)
                    <tr class="border-t border-border dark:border-slate-800" wire:key="surat-{{ $record->id }}">
                        <td class="px-5 py-3 text-sm text-text-secondary">{{ $records->firstItem() + $loop->index }}</td>
                        <td class="px-5 py-3">
                            <a href="{{ route('magang.surat-masuk.show', $record) }}" class="text-sm font-semibold text-primary hover:underline" wire:navigate>
                                {{ $record->letter_number }}
                            </a>
                        </td>
                        <td class="px-5 py-3 text-sm">{{ $record->letter_date?->translatedFormat('d M Y') }}</td>
                        <td class="px-5 py-3 text-sm">{{ $record->campus?->name ?? '—' }}</td>
                        <td class="px-5 py-3 text-sm"><p class="line-clamp-2 max-w-xs">{{ $record->subject }}</p></td>
                        <td class="px-5 py-3 text-center text-sm">
                            <x-ui.badge variant="secondary">{{ $record->peserta_count }} orang</x-ui.badge>
                            @if ($record->peserta_count > 0)
                                <p class="mt-1 text-xs text-text-secondary">
                                    {{ collect($record->pesertaStatusSummary())->map(fn ($item) => $item['count'].' '.$item['status']->shortLabel())->implode(', ') }}
                                </p>
                            @endif
                        </td>
                        <td class="px-5 py-3 text-sm">{{ $record->received_date?->translatedFormat('d M Y') }}</td>
                        <td class="px-5 py-3">
                            <x-ui.badge :variant="$record->status?->color() ?? 'gray'">{{ $record->status?->label() }}</x-ui.badge>
                        </td>
                        <td class="px-5 py-3 text-right">
                            <div class="flex justify-end gap-1">
                                <x-ui.icon-button icon="heroicon-o-eye" label="Lihat" variant="ghost" size="sm" :href="route('magang.surat-masuk.show', $record)" wire:navigate title="Lihat" />
                                @can('update', $record)
                                    <x-ui.icon-button icon="heroicon-o-pencil-square" label="Edit" variant="ghost" size="sm" :href="route('magang.surat-masuk.edit', $record)" wire:navigate title="Edit" />
                                    <x-ui.icon-button icon="heroicon-o-user-plus" label="Tambah Peserta" variant="ghost" size="sm" :href="route('magang.surat-masuk.edit', $record).'?tambah-peserta=1'" wire:navigate title="Tambah Peserta" />
                                @endcan
                                @can('delete', $record)
                                    <x-ui.icon-button icon="heroicon-o-trash" label="Hapus" variant="ghost" size="sm" class="text-danger" wire:click="confirmDelete('{{ $record->id }}')" title="Hapus" />
                                @endcan
                            </div>
                        </td>
                    </tr>
                @endforeach
            @else
                <x-slot:empty>
                    <x-ui.empty-state
                        title="Belum ada surat masuk"
                        description="Surat masuk dari institusi beserta peserta magang akan tampil di sini."
                        icon="heroicon-o-envelope"
                    >
                        @can('create', \App\Models\Magang\MagangSuratMasuk::class)
                            <x-slot:actions>
                                <x-ui.button size="sm" icon="heroicon-o-plus" :href="route('magang.surat-masuk.create')" wire:navigate>Tambah Surat Masuk</x-ui.button>
                            </x-slot:actions>
                        @endcan
                    </x-ui.empty-state>
                </x-slot:empty>
            @endif
        </x-ui.table>

        <div class="mt-4">
            {{ $records->links() }}
        </div>
    </div>

    @include('livewire.master-data.partials.delete-modal', [
        'title' => 'Hapus Surat Masuk',
        'message' => 'Surat masuk beserta seluruh peserta dan dokumennya akan dihapus. Lanjutkan?',
    ])
</div>
