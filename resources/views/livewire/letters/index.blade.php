<div>
    <x-layout.page-header
        :title="$title"
        :description="$description"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Surat Saya'],
        ]"
    />

    <x-ui.card class="mb-4" title="Filter & Pencarian">
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
            <div class="xl:col-span-2">
                <x-ui.search-box placeholder="Cari nomor surat atau nomor registrasi..." wire:model.live.debounce.400ms="search" />
            </div>
            <x-ui.select label="Jenis Surat" wire:model.live="letter_type">
                <option value="">Semua jenis surat</option>
                @foreach ($letterTypes as $letterType)
                    <option value="{{ $letterType->value }}">{{ $letterType->label() }}</option>
                @endforeach
            </x-ui.select>
            <x-ui.select label="Status Surat" wire:model.live="status">
                <option value="">Semua status</option>
                @foreach ($statusOptions as $option)
                    <option value="{{ $option['value'] }}">{{ $option['label'] }}</option>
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
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Nomor Surat</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Jenis Surat</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Nomor Registrasi</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Jenis Layanan</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">
                        <button type="button" wire:click="sortBy('issued_at')">Tanggal Terbit</button>
                    </th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Status</th>
                    <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-text-secondary">Aksi</th>
                </tr>
            </x-slot:head>

            @if ($records->count())
                @foreach ($records as $record)
                    <tr class="border-t border-border dark:border-slate-800" wire:key="my-letter-{{ $record->id }}">
                        <td class="px-5 py-3 text-sm font-semibold">
                            <a href="{{ route('letters.show', $record) }}" class="text-primary hover:underline" wire:navigate>
                                {{ $record->letter_number }}
                            </a>
                        </td>
                        <td class="px-5 py-3">
                            <x-ui.badge :variant="$record->typeColor()">{{ $record->typeLabel() }}</x-ui.badge>
                        </td>
                        <td class="px-5 py-3 text-sm">
                            <a href="{{ route('applications.show', $record->application_id) }}" class="text-primary hover:underline" wire:navigate>
                                {{ $record->application?->displayNumber() }}
                            </a>
                        </td>
                        <td class="px-5 py-3 text-sm">{{ $record->application?->service?->name }}</td>
                        <td class="px-5 py-3 text-sm text-text-secondary">{{ $record->issued_at?->format('d/m/Y H:i') }}</td>
                        <td class="px-5 py-3">
                            <x-ui.badge :variant="$record->status?->color() ?? 'gray'">{{ $record->status?->label() }}</x-ui.badge>
                        </td>
                        <td class="px-5 py-3">
                            <div class="flex flex-wrap justify-end gap-1">
                                <x-ui.icon-button icon="heroicon-o-eye" label="Lihat Surat" variant="ghost" size="sm" :href="route('letters.show', $record)" wire:navigate />
                                <x-ui.icon-button icon="heroicon-o-arrow-down-tray" label="Unduh PDF" variant="ghost" size="sm" :href="$record->downloadUrl()" />
                                <x-ui.icon-button icon="heroicon-o-qr-code" label="Verifikasi" variant="ghost" size="sm" :href="$record->verificationUrl()" target="_blank" />
                            </div>
                        </td>
                    </tr>
                @endforeach
            @else
                <tr>
                    <td colspan="7" class="px-5 py-10">
                        <x-ui.empty-state
                            title="Belum ada surat"
                            description="Surat akan muncul di sini setelah pengajuan Anda disetujui dan surat diterbitkan."
                            icon="heroicon-o-document-arrow-down"
                        />
                    </td>
                </tr>
            @endif
        </x-ui.table>

        <div class="mt-4">{{ $records->links() }}</div>
    </div>
</div>
