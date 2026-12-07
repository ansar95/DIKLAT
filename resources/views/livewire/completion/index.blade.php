<div>
    <x-layout.page-header
        :title="$title"
        :description="$description"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Penyelesaian Kegiatan', 'url' => route('completion.index')],
            ['label' => $title],
        ]"
    />

    @php
        $cards = [
            ['label' => 'Menunggu Konfirmasi', 'status' => \App\Support\Enums\ApplicationStatus::AwaitingCompletionConfirmation, 'route' => 'completion.awaiting-confirmation', 'icon' => 'heroicon-o-clock', 'tone' => 'secondary'],
            ['label' => 'Menunggu Verifikasi', 'status' => \App\Support\Enums\ApplicationStatus::AwaitingCompletionVerification, 'route' => 'completion.awaiting-verification', 'icon' => 'heroicon-o-clipboard-document-check', 'tone' => 'primary'],
            ['label' => 'Perlu Revisi', 'status' => \App\Support\Enums\ApplicationStatus::CompletionRevisionRequired, 'route' => 'completion.revision', 'icon' => 'heroicon-o-arrow-path', 'tone' => 'warning'],
            ['label' => 'Selesai', 'status' => \App\Support\Enums\ApplicationStatus::Completed, 'route' => 'completion.completed', 'icon' => 'heroicon-o-check-badge', 'tone' => 'success'],
            ['label' => 'Ditolak', 'status' => \App\Support\Enums\ApplicationStatus::CompletionRejected, 'route' => 'completion.rejected', 'icon' => 'heroicon-o-x-circle', 'tone' => 'danger'],
        ];
    @endphp

    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
        @foreach ($cards as $card)
            <x-ui.statistic-card
                :label="$card['label']"
                :value="number_format((int) ($counts[$card['status']->value] ?? 0))"
                :icon="$card['icon']"
                :tone="$card['tone']"
                :href="route($card['route'])"
            />
        @endforeach
    </div>

    <x-ui.card class="mb-4" title="Filter & Pencarian">
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
            <div class="xl:col-span-2">
                <x-ui.search-box placeholder="Cari nomor registrasi, pemohon, atau judul..." wire:model.live.debounce.400ms="search" />
            </div>
            <x-ui.select label="Jenis Kegiatan" wire:model.live="type">
                <option value="">Semua jenis</option>
                @foreach ($types as $item)
                    <option value="{{ $item->value }}">{{ $item->label() }}</option>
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
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Pemohon</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Jenis Kegiatan</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Surat Izin</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Konfirmasi Dikirim</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">
                        <button type="button" wire:click="sortBy('status')">Status</button>
                    </th>
                    <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-text-secondary">Aksi</th>
                </tr>
            </x-slot:head>

            @if ($records->count())
                @foreach ($records as $record)
                    <tr class="border-t border-border dark:border-slate-800" wire:key="completion-{{ $record->id }}">
                        <td class="px-5 py-3">
                            <a href="{{ route('completion.show', $record) }}" class="text-sm font-semibold text-primary hover:underline" wire:navigate>
                                {{ $record->displayNumber() }}
                            </a>
                            <p class="line-clamp-1 max-w-xs text-xs text-text-secondary">{{ $record->title }}</p>
                        </td>
                        <td class="px-5 py-3 text-sm">
                            <p class="font-medium">{{ $record->applicant?->full_name }}</p>
                            <p class="text-xs text-text-secondary">{{ $record->applicant?->email }}</p>
                        </td>
                        <td class="px-5 py-3 text-sm">{{ $record->activityTypeLabel() }}</td>
                        <td class="px-5 py-3 text-sm">
                            <p class="font-medium">{{ $record->issuedLetter?->letter_number ?? '—' }}</p>
                            <p class="text-xs text-text-secondary">{{ $record->issuedLetter?->issued_at?->format('d/m/Y') }}</p>
                        </td>
                        <td class="px-5 py-3 text-sm text-text-secondary">
                            {{ $record->activityCompletion?->submitted_at?->format('d/m/Y H:i') ?? '—' }}
                            @if (($record->activityCompletion?->version ?? 0) > 1)
                                <span class="block text-xs">Versi {{ $record->activityCompletion->version }}</span>
                            @endif
                        </td>
                        <td class="px-5 py-3">
                            <x-ui.badge :variant="$record->status?->color() ?? 'gray'">{{ $record->status?->label() }}</x-ui.badge>
                        </td>
                        <td class="px-5 py-3 text-right">
                            <div class="flex justify-end gap-1">
                                <x-ui.icon-button
                                    icon="heroicon-o-clipboard-document-check"
                                    label="Detail & Verifikasi"
                                    variant="ghost"
                                    size="sm"
                                    :href="route('completion.show', $record)"
                                />
                                @if ($record->completionLetter)
                                    <x-ui.icon-button
                                        icon="heroicon-o-document-check"
                                        label="Surat Keterangan Selesai"
                                        variant="ghost"
                                        size="sm"
                                        :href="$record->completionLetter->pdfUrl()"
                                        target="_blank"
                                    />
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            @else
                <x-slot:empty>
                    <x-ui.empty-state
                        title="Belum ada data penyelesaian"
                        description="Permohonan yang surat izinnya telah terbit akan tampil di sini."
                        icon="heroicon-o-flag"
                    />
                </x-slot:empty>
            @endif
        </x-ui.table>

        <div class="mt-4">
            {{ $records->links() }}
        </div>
    </div>
</div>
