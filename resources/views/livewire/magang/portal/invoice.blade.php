<div>
    @php
        $preview = fn (string $url, ?string $name, ?string $mime) => json_encode([
            'url' => $url,
            'name' => (string) $name,
            'kind' => $mime === 'application/pdf' ? 'pdf' : (str_starts_with((string) $mime, 'image/') ? 'image' : 'other'),
        ]);
        $statuses = \App\Support\Enums\MagangTagihanStatus::class;
        $status = $record->status;
        $surat = $record->peserta->suratMasuk;
        $transferValue = is_numeric($transfer_amount) ? (float) $transfer_amount : null;
    @endphp

    <x-layout.page-header
        :title="'Invoice '.$record->invoice_number"
        :description="$record->peserta->full_name.' · '.$record->peserta->registration_number"
        :breadcrumbs="[
            ['label' => 'Permohonan Magang', 'url' => route('magang.portal.index')],
            ['label' => $surat?->letter_number ?? '-', 'url' => $surat ? route('magang.portal.show', $surat) : null],
            ['label' => $record->invoice_number],
        ]"
    >
        <x-slot:actions>
            @if ($surat)
                <x-ui.button variant="outline" icon="heroicon-o-arrow-left" :href="route('magang.portal.show', $surat)" wire:navigate>Kembali</x-ui.button>
            @endif
            @if ($canUpload)
                <x-ui.button icon="heroicon-o-arrow-up-tray" wire:click="openUpload">Upload Bukti Pembayaran</x-ui.button>
            @endif
        </x-slot:actions>
    </x-layout.page-header>

    @if ($status === $statuses::Unpaid)
        <x-ui.alert type="info" title="Menunggu pembayaran" class="mb-6">Lakukan transfer sesuai total tagihan sebelum {{ $record->due_date?->translatedFormat('d F Y') }}, lalu unggah bukti pembayaran.</x-ui.alert>
    @elseif ($status === $statuses::AwaitingVerification)
        <x-ui.alert type="info" title="Bukti pembayaran sedang diverifikasi" class="mb-6">Terima kasih. Petugas DIKLAT sedang memeriksa bukti pembayaran Anda.</x-ui.alert>
    @elseif ($status === $statuses::RevisionRequired)
        <x-ui.alert type="warning" title="Bukti pembayaran perlu diperbaiki" class="mb-6">
            <p class="whitespace-pre-line">{{ $latest?->verification_notes }}</p>
            <p class="mt-1">Silakan unggah ulang bukti pembayaran yang benar.</p>
        </x-ui.alert>
    @elseif ($status === $statuses::Rejected)
        <x-ui.alert type="danger" title="Pembayaran ditolak" class="mb-6">
            <p class="whitespace-pre-line">{{ $latest?->verification_notes }}</p>
            <p class="mt-1">Periksa kembali pembayaran Anda lalu unggah bukti yang sah, atau hubungi bagian DIKLAT.</p>
        </x-ui.alert>
    @elseif ($status === $statuses::Paid)
        <x-ui.alert type="success" title="Pembayaran lunas" class="mb-6">Peserta siap dijadwalkan orientasi. Informasi jadwal akan disampaikan oleh bagian DIKLAT.</x-ui.alert>
    @elseif ($status === $statuses::Cancelled)
        <x-ui.alert type="warning" title="Invoice dibatalkan" class="mb-6">Invoice ini tidak berlaku lagi. {{ $record->cancel_reason }}</x-ui.alert>
    @endif

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="min-w-0 space-y-6 xl:col-span-2">
            @include('livewire.magang.partials.invoice-card', ['tagihan' => $record, 'showInternal' => false])

            <x-ui.card title="Riwayat Bukti Pembayaran">
                @include('livewire.magang.partials.payment-versions', ['payments' => $record->pembayaran, 'invoiceAmount' => $record->amount, 'showInternal' => false])
            </x-ui.card>
        </div>

        <div class="min-w-0 space-y-6">
            <x-ui.card title="Status Peserta">
                @include('livewire.magang.partials.progress-summary', ['summary' => $summary])
            </x-ui.card>

            <x-ui.card title="Timeline Pembayaran">
                @if ($timeline !== [])
                    <x-ui.timeline :items="$timeline" />
                @else
                    <p class="text-sm text-text-secondary">Belum ada aktivitas.</p>
                @endif
            </x-ui.card>
        </div>
    </div>

    @include('livewire.magang.partials.preview-modal')

    {{-- Drawer upload bukti pembayaran --}}
    <div x-data="{ open: @entangle('showUpload') }" x-cloak>
        <template x-teleport="body">
            <div x-show="open" class="fixed inset-0 z-[var(--ds-z-modal)] flex justify-end" role="dialog" aria-modal="true">
                <div class="ds-overlay" @click="$wire.closeUpload()"></div>
                <div
                    x-show="open"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="translate-x-full"
                    x-transition:enter-end="translate-x-0"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="translate-x-0"
                    x-transition:leave-end="translate-x-full"
                    class="relative z-10 flex h-full w-full max-w-lg flex-col bg-white shadow-elevated dark:bg-slate-900"
                    @click.stop
                >
                    <div class="border-b border-border px-5 py-4 dark:border-slate-800">
                        <h2 class="text-lg font-semibold">Upload Bukti Pembayaran</h2>
                        <p class="text-sm text-text-secondary">{{ $record->invoice_number }} · Total {{ $record->formattedAmount() }}</p>
                    </div>
                    <div class="flex-1 space-y-4 overflow-y-auto px-5 py-4">
                        <x-ui.file-upload
                            label="Bukti Pembayaran"
                            required
                            accept="{{ collect(explode(', ', $proofMimes))->map(fn ($m) => '.'.$m)->implode(',') }}"
                            :max-size-mb="max(1, round($proofMaxKb / 1024, 1))"
                            wire:model="file"
                            :error="$errors->first('file')"
                            :hint="'Format: '.$proofMimes.'. Maksimal '.number_format($proofMaxKb).' KB.'"
                        />
                        <div wire:loading wire:target="file" class="text-xs text-text-secondary">Mengunggah file...</div>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <x-ui.input type="date" label="Tanggal Transfer" wire:model="transfer_date" required :error="$errors->first('transfer_date')" />
                            <x-ui.input type="number" min="0" step="1" label="Nominal Transfer (Rp)" wire:model.live.debounce.400ms="transfer_amount" required :error="$errors->first('transfer_amount')" />
                            <x-ui.input label="Bank Pengirim" wire:model="sender_bank" required placeholder="Contoh: BRI" :error="$errors->first('sender_bank')" />
                            <x-ui.input label="Nama Pengirim" wire:model="sender_name" required :error="$errors->first('sender_name')" />
                        </div>
                        @if ($transferValue !== null)
                            @if ($transferValue >= (float) $record->amount)
                                <p class="flex items-center gap-2 rounded-lg border border-green-200 bg-green-50 px-3 py-2 text-sm font-medium text-green-800 dark:border-green-900 dark:bg-green-950/30 dark:text-green-200">
                                    <x-heroicon-o-check-circle class="h-5 w-5" /> Sesuai
                                </p>
                            @else
                                <p class="flex items-center gap-2 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-sm font-medium text-amber-800 dark:border-amber-900 dark:bg-amber-950/30 dark:text-amber-200">
                                    <x-heroicon-o-exclamation-triangle class="h-5 w-5" /> Nominal transfer lebih kecil dari tagihan
                                </p>
                            @endif
                        @endif
                        <x-ui.textarea label="Catatan (opsional)" wire:model="notes" :rows="3" :error="$errors->first('notes')" />
                        @if ($latest)
                            <p class="text-xs text-text-secondary">Unggahan ini akan disimpan sebagai versi {{ $latest->version + 1 }}. Bukti sebelumnya tetap tersimpan.</p>
                        @endif
                    </div>
                    <div class="flex justify-end gap-2 border-t border-border px-5 py-4 dark:border-slate-800">
                        <x-ui.button variant="ghost" wire:click="closeUpload">Batal</x-ui.button>
                        <x-ui.button icon="heroicon-o-paper-airplane" wire:click="submit" wireTarget="submit,file">Kirim Bukti Pembayaran</x-ui.button>
                    </div>
                </div>
            </div>
        </template>
    </div>
</div>
