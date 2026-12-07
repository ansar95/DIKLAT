<div>
    <x-layout.page-header
        :title="$title"
        :description="$description"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Laporan', 'url' => route('reports.index')],
            ['label' => $title],
        ]"
    />

    @include('livewire.reports.partials.filter-panel', ['options' => $options, 'showType' => false])

    <div class="mb-4 max-w-xs">
        <x-ui.select name="letter_type" label="Jenis Surat" wire:model.live="letter_type">
            <option value="">Semua jenis surat</option>
            @foreach ($letterTypes as $letterType)
                <option value="{{ $letterType->value }}">{{ $letterType->label() }}</option>
            @endforeach
        </x-ui.select>
    </div>

    <div wire:loading.delay class="mb-4">
        <x-ui.skeleton variant="table-row" :lines="5" />
    </div>

    <div wire:loading.remove.delay>
        <x-ui.table>
            <x-slot:head>
                <tr>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">
                        <button type="button" wire:click="sortBy('letter_number')">Nomor Surat</button>
                    </th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Jenis Surat</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Registrasi / Pemohon</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Penandatangan</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">
                        <button type="button" wire:click="sortBy('issued_at')">Tanggal Terbit</button>
                    </th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Status</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Riwayat Email</th>
                    <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-text-secondary">Aksi</th>
                </tr>
            </x-slot:head>

            @if ($records->count())
                @foreach ($records as $record)
                    <tr class="border-t border-border dark:border-slate-800" wire:key="archive-letter-{{ $record->id }}">
                        <td class="px-5 py-3 text-sm font-semibold">{{ $record->letter_number }}</td>
                        <td class="px-5 py-3">
                            <x-ui.badge :variant="$record->typeColor()">{{ $record->typeLabel() }}</x-ui.badge>
                        </td>
                        <td class="px-5 py-3 text-sm">
                            <p class="font-medium">{{ $record->application?->displayNumber() }}</p>
                            <p class="text-xs text-text-secondary">{{ $record->application?->applicant?->full_name }}</p>
                        </td>
                        <td class="px-5 py-3 text-sm">{{ $record->signatory?->name }}</td>
                        <td class="px-5 py-3 text-sm text-text-secondary">{{ $record->issued_at?->format('d/m/Y H:i') }}</td>
                        <td class="px-5 py-3">
                            <x-ui.badge :variant="$record->status?->color() ?? 'gray'">{{ $record->status?->label() }}</x-ui.badge>
                        </td>
                        <td class="px-5 py-3 text-sm text-text-secondary">
                            @if ($record->emailed_at)
                                <span title="Email terakhir dikirim">{{ $record->emailed_at->format('d/m/Y H:i') }}</span>
                            @else
                                <span class="text-text-secondary">Belum pernah dikirim</span>
                            @endif
                        </td>
                        <td class="px-5 py-3">
                            <div class="flex flex-wrap justify-end gap-1">
                                <x-ui.icon-button icon="heroicon-o-eye" label="Preview" variant="ghost" size="sm" :href="$record->pdfUrl()" target="_blank" />
                                <x-ui.icon-button icon="heroicon-o-arrow-down-tray" label="Download" variant="ghost" size="sm" wire:click="download('{{ $record->id }}')" />
                                <x-ui.icon-button icon="heroicon-o-printer" label="Cetak" variant="ghost" size="sm" :href="$record->pdfUrl()" target="_blank" />
                                <x-ui.icon-button icon="heroicon-o-envelope" label="Kirim ulang" variant="ghost" size="sm" wire:click="resend('{{ $record->id }}')" wire:confirm="Kirim ulang email surat ke pemohon?" />
                                <x-ui.icon-button icon="heroicon-o-qr-code" label="Verifikasi QR" variant="ghost" size="sm" :href="route('letters.verify', $record->verification_uuid)" target="_blank" />
                            </div>
                        </td>
                    </tr>
                @endforeach
            @else
                <tr>
                    <td colspan="8" class="px-5 py-10">
                        <x-ui.empty-state title="Belum ada arsip surat" description="Surat yang diterbitkan akan tersimpan di sini." icon="heroicon-o-archive-box" />
                    </td>
                </tr>
            @endif
        </x-ui.table>

        <div class="mt-4">{{ $records->links() }}</div>
    </div>
</div>
