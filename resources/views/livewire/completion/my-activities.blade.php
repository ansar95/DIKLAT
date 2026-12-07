<div>
    <x-layout.page-header
        :title="$title"
        :description="$description"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Kegiatan Saya'],
        ]"
    />

    @php
        $awaitingInput = (int) ($counts[\App\Support\Enums\ApplicationStatus::AwaitingCompletionConfirmation->value] ?? 0)
            + (int) ($counts[\App\Support\Enums\ApplicationStatus::CompletionRevisionRequired->value] ?? 0);
    @endphp

    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.statistic-card label="Perlu Konfirmasi / Revisi" :value="number_format($awaitingInput)" icon="heroicon-o-flag" tone="warning" />
        <x-ui.statistic-card label="Menunggu Verifikasi" :value="number_format((int) ($counts[\App\Support\Enums\ApplicationStatus::AwaitingCompletionVerification->value] ?? 0))" icon="heroicon-o-clock" tone="primary" />
        <x-ui.statistic-card label="Selesai" :value="number_format((int) ($counts[\App\Support\Enums\ApplicationStatus::Completed->value] ?? 0))" icon="heroicon-o-check-badge" tone="success" />
        <x-ui.statistic-card label="Ditolak" :value="number_format((int) ($counts[\App\Support\Enums\ApplicationStatus::CompletionRejected->value] ?? 0))" icon="heroicon-o-x-circle" tone="danger" />
    </div>

    @if ($awaitingInput > 0)
        <x-ui.alert type="info" title="Sudah menyelesaikan kegiatan?" class="mb-4">
            Setelah penelitian atau pengambilan data selesai, klik <strong>Konfirmasi Selesai Kegiatan</strong> dan unggah dokumen pasca kegiatan agar Surat Keterangan Selesai dapat diterbitkan.
        </x-ui.alert>
    @endif

    <x-ui.card class="mb-4" title="Filter & Pencarian">
        <div class="grid gap-4 md:grid-cols-3">
            <div class="md:col-span-2">
                <x-ui.search-box placeholder="Cari nomor registrasi atau judul..." wire:model.live.debounce.400ms="search" />
            </div>
            <x-ui.select label="Status" wire:model.live="status">
                <option value="">Semua status</option>
                @foreach ($statuses as $item)
                    <option value="{{ $item->value }}">{{ $item->label() }}</option>
                @endforeach
            </x-ui.select>
        </div>
    </x-ui.card>

    <div wire:loading.delay class="mb-4">
        <x-ui.skeleton variant="table-row" :lines="4" />
    </div>

    <div wire:loading.remove.delay class="space-y-4">
        @forelse ($records as $record)
            @php
                $completion = $record->activityCompletion;
                $canConfirm = $record->canConfirmCompletion();
            @endphp
            <x-ui.card wire:key="my-activity-{{ $record->id }}">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <a href="{{ route('applications.show', $record) }}" class="text-sm font-semibold text-primary hover:underline" wire:navigate>{{ $record->displayNumber() }}</a>
                            <x-ui.badge variant="secondary">{{ $record->activityTypeLabel() }}</x-ui.badge>
                            <x-ui.badge :variant="$record->status?->color() ?? 'gray'">{{ $record->status?->label() }}</x-ui.badge>
                        </div>
                        <p class="mt-2 text-sm font-medium">{{ $record->title }}</p>
                        <div class="mt-2 grid gap-1 text-xs text-text-secondary sm:grid-cols-2">
                            <span>Surat Izin: {{ $record->issuedLetter?->letter_number ?? '—' }} ({{ $record->issuedLetter?->issued_at?->format('d/m/Y') }})</span>
                            <span>Periode izin: {{ $record->start_date?->format('d/m/Y') ?? '—' }} — {{ $record->end_date?->format('d/m/Y') ?? '—' }}</span>
                            @if ($completion?->submitted_at)
                                <span>Konfirmasi dikirim: {{ $completion->submitted_at->format('d/m/Y H:i') }}</span>
                            @endif
                            @if ($record->completionLetter)
                                <span>Surat Keterangan: {{ $record->completionLetter->letter_number }}</span>
                            @endif
                        </div>
                        @if ($completion?->isRevision() && $completion->revision_notes)
                            <x-ui.alert type="warning" title="Catatan revisi" class="mt-3">{{ $completion->revision_notes }}</x-ui.alert>
                        @elseif ($completion?->status?->value === 'rejected' && $completion->decision_notes)
                            <x-ui.alert type="danger" title="Alasan penolakan" class="mt-3">{{ $completion->decision_notes }}</x-ui.alert>
                        @endif
                    </div>
                    <div class="flex flex-wrap gap-2">
                        @if ($canConfirm)
                            <x-ui.button icon="heroicon-o-flag" :href="route('completion.confirm', $record)" wire:navigate>
                                @if ($completion?->isRevision())
                                    Perbaiki Konfirmasi
                                @elseif ($completion && $completion->status?->value === 'draft')
                                    Lanjutkan Konfirmasi
                                @else
                                    Konfirmasi Selesai Kegiatan
                                @endif
                            </x-ui.button>
                        @elseif ($completion && $completion->status?->value !== 'draft')
                            <x-ui.button variant="outline" icon="heroicon-o-eye" :href="route('completion.confirm', $record)" wire:navigate>Lihat Konfirmasi</x-ui.button>
                        @endif
                        @if ($record->completionLetter)
                            <x-ui.button variant="success" icon="heroicon-o-arrow-down-tray" :href="$record->completionLetter->downloadUrl()">Unduh Surat Keterangan</x-ui.button>
                        @endif
                    </div>
                </div>
            </x-ui.card>
        @empty
            <x-ui.card>
                <x-ui.empty-state
                    title="Belum ada kegiatan"
                    description="Kegiatan akan muncul di sini setelah surat izin penelitian atau pengambilan data Anda diterbitkan."
                    icon="heroicon-o-flag"
                />
            </x-ui.card>
        @endforelse

        <div>{{ $records->links() }}</div>
    </div>
</div>
