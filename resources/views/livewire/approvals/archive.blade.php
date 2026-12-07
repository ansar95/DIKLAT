<div>
    <x-layout.page-header
        :title="$title"
        :description="$description"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Persetujuan', 'url' => route('approvals.index')],
            ['label' => 'Arsip Surat'],
        ]"
    >
        <x-slot:actions>
            <x-ui.button variant="outline" :href="route('approvals.issued')" wire:navigate>Surat Terbit</x-ui.button>
        </x-slot:actions>
    </x-layout.page-header>

    <x-ui.card class="mb-4" title="Filter & Pencarian">
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
            <div class="xl:col-span-2">
                <x-ui.search-box placeholder="Cari nomor surat, registrasi, atau pemohon..." wire:model.live.debounce.400ms="search" />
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
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Pemohon</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Penandatangan</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">
                        <button type="button" wire:click="sortBy('issued_at')">Tanggal Terbit</button>
                    </th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Status</th>
                    <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-text-secondary">Aksi</th>
                </tr>
            </x-slot:head>

            @if ($records->count())
                @foreach ($records as $record)
                    <tr class="border-t border-border dark:border-slate-800" wire:key="letter-{{ $record->id }}">
                        <td class="px-5 py-3 text-sm font-semibold">{{ $record->letter_number }}</td>
                        <td class="px-5 py-3">
                            <x-ui.badge :variant="$record->typeColor()">{{ $record->typeLabel() }}</x-ui.badge>
                        </td>
                        <td class="px-5 py-3 text-sm">
                            <a href="{{ $record->isCompletion() && auth()->user()?->can('viewAny', \App\Models\ActivityCompletion::class) ? route('completion.show', $record->application_id) : route('approvals.show', $record->application_id) }}" class="text-primary hover:underline" wire:navigate>
                                {{ $record->application?->displayNumber() }}
                            </a>
                        </td>
                        <td class="px-5 py-3 text-sm">{{ $record->application?->applicant?->full_name }}</td>
                        <td class="px-5 py-3 text-sm">{{ $record->signatory?->name }}</td>
                        <td class="px-5 py-3 text-sm text-text-secondary">{{ $record->issued_at?->format('d/m/Y H:i') }}</td>
                        <td class="px-5 py-3">
                            <x-ui.badge :variant="$record->status?->color() ?? 'gray'">{{ $record->status?->label() }}</x-ui.badge>
                        </td>
                        <td class="px-5 py-3">
                            <div class="flex flex-wrap justify-end gap-1">
                                <x-ui.icon-button icon="heroicon-o-eye" label="Preview" variant="ghost" size="sm" :href="$record->pdfUrl()" target="_blank" />
                                <x-ui.icon-button icon="heroicon-o-arrow-down-tray" label="Download" variant="ghost" size="sm" wire:click="download('{{ $record->id }}')" />
                                <x-ui.icon-button icon="heroicon-o-printer" label="Cetak" variant="ghost" size="sm" :href="$record->pdfUrl()" target="_blank" />
                                <x-ui.icon-button icon="heroicon-o-envelope" label="Kirim ulang" variant="ghost" size="sm" wire:click="resend('{{ $record->id }}')" wire:confirm="Kirim ulang email surat ke pemohon?" />
                                <x-ui.icon-button icon="heroicon-o-qr-code" label="Verifikasi" variant="ghost" size="sm" :href="$record->verificationUrl()" target="_blank" />
                            </div>
                        </td>
                    </tr>
                @endforeach
            @else
                <tr>
                    <td colspan="8" class="px-5 py-10">
                        <x-ui.empty-state
                            title="Belum ada arsip surat"
                            description="Surat yang diterbitkan akan tersimpan di sini."
                            icon="heroicon-o-archive-box"
                        />
                    </td>
                </tr>
            @endif
        </x-ui.table>

        <div class="mt-4">{{ $records->links() }}</div>
    </div>
</div>
