<div>
    <x-layout.page-header
        :title="$title"
        :description="$description"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Magang'],
            ['label' => 'Peserta Magang'],
        ]"
    />

    @php
        $th = 'px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary';
        $sortIcon = fn (string $column) => $sort === $column ? ($direction === 'asc' ? '↑' : '↓') : '';
    @endphp

    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($cardStatuses as $item)
            <x-ui.statistic-card
                :label="$item->label()"
                :value="number_format((int) ($counts[$item->value] ?? 0))"
                :icon="$item->icon()"
                :tone="$item->tone()"
            />
        @endforeach
    </div>

    <x-ui.card class="mb-4" title="Filter & Pencarian">
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-5">
            <div class="md:col-span-2">
                <x-ui.search-box placeholder="Cari nama, NIM, nomor registrasi, atau nomor surat..." wire:model.live.debounce.400ms="search" />
            </div>
            <x-ui.select label="Institusi / Kampus" wire:model.live="campus_id">
                <option value="">Semua institusi</option>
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
            <x-ui.select label="Status" wire:model.live="status">
                <option value="">Semua status</option>
                @foreach ($statuses as $item)
                    <option value="{{ $item->value }}">{{ $item->label() }}</option>
                @endforeach
            </x-ui.select>
        </div>
    </x-ui.card>

    <div wire:loading.delay class="mb-4 w-full">
        <x-ui.skeleton variant="table-row" :lines="5" />
    </div>

    <div wire:loading.remove.delay>
        <x-ui.table>
            <x-slot:head>
                <tr>
                    <th class="{{ $th }}"><button type="button" wire:click="sortBy('registration_number')">No. Registrasi {{ $sortIcon('registration_number') }}</button></th>
                    <th class="{{ $th }}"><button type="button" wire:click="sortBy('full_name')">Nama {{ $sortIcon('full_name') }}</button></th>
                    <th class="{{ $th }}"><button type="button" wire:click="sortBy('nim')">NIM {{ $sortIcon('nim') }}</button></th>
                    <th class="{{ $th }}">Institusi / Prodi</th>
                    <th class="{{ $th }}">Jenjang</th>
                    <th class="{{ $th }}">Surat Masuk</th>
                    <th class="{{ $th }}">Dokumen</th>
                    <th class="{{ $th }}"><button type="button" wire:click="sortBy('status')">Status {{ $sortIcon('status') }}</button></th>
                    <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-text-secondary">Aksi</th>
                </tr>
            </x-slot:head>

            @if ($records->count())
                @foreach ($records as $record)
                    <tr class="border-t border-border dark:border-slate-800" wire:key="peserta-{{ $record->id }}">
                        <td class="px-5 py-3 text-sm font-semibold">
                            <a href="{{ route('magang.peserta.show', $record) }}" class="text-primary hover:underline" wire:navigate>{{ $record->registration_number }}</a>
                        </td>
                        <td class="px-5 py-3 text-sm">
                            <p class="font-medium">{{ $record->full_name }}</p>
                            <p class="text-xs text-text-secondary">{{ $record->phone ?: $record->email }}</p>
                        </td>
                        <td class="px-5 py-3 text-sm">{{ $record->nim ?: '—' }}</td>
                        <td class="px-5 py-3 text-sm">
                            <p>{{ $record->suratMasuk?->campus?->name ?? '—' }}</p>
                            <p class="text-xs text-text-secondary">{{ $record->studyProgram?->name }}</p>
                        </td>
                        <td class="px-5 py-3 text-sm">{{ $record->educationLevel?->name ?? '—' }}</td>
                        <td class="px-5 py-3 text-sm">
                            @if ($record->suratMasuk)
                                <a href="{{ route('magang.surat-masuk.show', $record->suratMasuk) }}" class="hover:text-primary hover:underline" wire:navigate>{{ $record->suratMasuk->letter_number }}</a>
                            @else
                                —
                            @endif
                        </td>
                        <td class="px-5 py-3 text-sm">
                            @if ($record->dokumenAktif->count() >= $requiredCount && $requiredCount > 0)
                                <x-ui.badge variant="success" size="sm">Lengkap</x-ui.badge>
                            @else
                                <x-ui.badge variant="gray" size="sm">{{ $record->dokumenAktif->count() }} file</x-ui.badge>
                            @endif
                        </td>
                        <td class="px-5 py-3"><x-ui.badge :variant="$record->status?->color() ?? 'gray'">{{ $record->status?->label() }}</x-ui.badge></td>
                        <td class="px-5 py-3 text-right">
                            <div class="flex justify-end gap-1">
                                <x-ui.icon-button icon="heroicon-o-eye" label="Lihat" variant="ghost" size="sm" :href="route('magang.peserta.show', $record)" wire:navigate title="Lihat" />
                                @can('viewVerification', \App\Models\Magang\MagangPeserta::class)
                                    <x-ui.icon-button icon="heroicon-o-clipboard-document-check" label="Verifikasi" variant="ghost" size="sm" :href="route('magang.verifikasi.show', $record)" wire:navigate title="Verifikasi" />
                                @endcan
                                @if ($record->suratMasuk && ! $record->isLockedForRegistrationEdit())
                                    @can('update', $record)
                                        <x-ui.icon-button icon="heroicon-o-pencil-square" label="Edit Peserta" variant="ghost" size="sm" :href="route('magang.surat-masuk.edit', $record->suratMasuk).'?peserta='.$record->id" wire:navigate title="Edit Peserta" />
                                    @endcan
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            @else
                <x-slot:empty>
                    <x-ui.empty-state
                        title="Belum ada peserta magang"
                        description="Peserta ditambahkan melalui menu Surat Masuk."
                        icon="heroicon-o-academic-cap"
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
</div>
