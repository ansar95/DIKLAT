<div>
    @php
        $preview = fn (string $url, ?string $name, ?string $mime) => json_encode([
            'url' => $url,
            'name' => (string) $name,
            'kind' => $mime === 'application/pdf' ? 'pdf' : (str_starts_with((string) $mime, 'image/') ? 'image' : 'other'),
        ]);
        $peserta = $record->peserta;
        $status = $record->status;
        $statuses = \App\Support\Enums\MagangTagihanStatus::class;
        $back = $fromPayments ? route('magang.pembayaran.index') : route('magang.tarif.index');
    @endphp

    <x-layout.page-header
        :title="'Tagihan '.$record->invoice_number"
        :description="$peserta->full_name.' · '.$peserta->registration_number.' · '.($peserta->suratMasuk?->campus?->name ?? '-')"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => $fromPayments ? 'Verifikasi Pembayaran' : 'Penetapan Tarif', 'url' => $back],
            ['label' => $record->invoice_number],
        ]"
    >
        <x-slot:actions>
            <x-ui.button variant="outline" icon="heroicon-o-arrow-left" :href="$back" wire:navigate>Kembali</x-ui.button>
            @can('viewAny', \App\Models\Magang\MagangPeserta::class)
                <x-ui.button variant="outline" icon="heroicon-o-user" :href="route('magang.peserta.show', $peserta)" wire:navigate>Detail Peserta</x-ui.button>
            @endcan
        </x-slot:actions>
    </x-layout.page-header>

    @if ($status === $statuses::AwaitingVerification)
        <x-ui.alert type="info" title="Menunggu verifikasi pembayaran" class="mb-6">Bukti pembayaran versi {{ $latest?->version }} telah diunggah dan menunggu diverifikasi.</x-ui.alert>
    @elseif ($status === $statuses::RevisionRequired)
        <x-ui.alert type="warning" title="Menunggu perbaikan bukti pembayaran" class="mb-6">{{ $latest?->verification_notes }}</x-ui.alert>
    @elseif ($status === $statuses::Rejected)
        <x-ui.alert type="danger" title="Pembayaran ditolak" class="mb-6">{{ $latest?->verification_notes }}</x-ui.alert>
    @elseif ($status === $statuses::Paid)
        <x-ui.alert type="success" title="Pembayaran lunas — peserta siap dijadwalkan orientasi" class="mb-6">
            Diverifikasi oleh {{ $record->verifier?->name ?? '-' }} pada {{ $record->verified_at?->translatedFormat('d F Y H:i') }}. Status LUNAS bersifat final.
        </x-ui.alert>
    @elseif ($status === $statuses::Cancelled)
        <x-ui.alert type="warning" title="Invoice dibatalkan" class="mb-6">
            Dibatalkan oleh {{ $record->canceller?->name ?? '-' }} pada {{ $record->cancelled_at?->translatedFormat('d F Y H:i') }}. Alasan: {{ $record->cancel_reason }}
        </x-ui.alert>
    @endif

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="min-w-0 space-y-6 xl:col-span-2">
            @include('livewire.magang.partials.invoice-card', ['tagihan' => $record, 'showInternal' => true])

            {{-- Pembayaran terbaru + perbandingan --}}
            <x-ui.card title="Informasi Pembayaran" subtitle="Bukti pembayaran versi terbaru.">
                @if ($latest)
                    <x-slot:actions>
                        <x-ui.badge :variant="$latest->status->color()">v{{ $latest->version }} · {{ $latest->status->label() }}</x-ui.badge>
                    </x-slot:actions>

                    <div class="space-y-5">
                        @include('livewire.magang.partials.payment-comparison', ['invoiceAmount' => $record->amount, 'transferAmount' => $latest->transfer_amount])

                        <dl class="grid gap-4 sm:grid-cols-2">
                            <div><dt class="text-xs text-text-secondary">Tanggal Transfer</dt><dd class="mt-0.5 text-sm font-medium">{{ $latest->transfer_date?->translatedFormat('d F Y') }}</dd></div>
                            <div><dt class="text-xs text-text-secondary">Bank Pengirim</dt><dd class="mt-0.5 text-sm font-medium">{{ $latest->sender_bank }}</dd></div>
                            <div><dt class="text-xs text-text-secondary">Nama Pengirim</dt><dd class="mt-0.5 text-sm font-medium">{{ $latest->sender_name }}</dd></div>
                            <div><dt class="text-xs text-text-secondary">Diunggah</dt><dd class="mt-0.5 text-sm">{{ $latest->submitted_at?->translatedFormat('d M Y H:i') }} · {{ $latest->submitter?->name ?? 'Sistem' }}</dd></div>
                            @if (filled($latest->notes))
                                <div class="sm:col-span-2"><dt class="text-xs text-text-secondary">Catatan Pengirim</dt><dd class="mt-0.5 whitespace-pre-line text-sm">{{ $latest->notes }}</dd></div>
                            @endif
                        </dl>

                        <div>
                            <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                                <p class="text-sm font-semibold">Preview Bukti Pembayaran</p>
                                <div class="flex gap-2">
                                    <x-ui.button size="sm" variant="ghost" icon="heroicon-o-arrows-pointing-out"
                                        x-on:click="$dispatch('magang-preview', {{ $preview(route('magang.pembayaran.bukti', $latest), $latest->original_name, $latest->mime_type) }})">Perbesar</x-ui.button>
                                    <x-ui.button size="sm" variant="ghost" icon="heroicon-o-arrow-top-right-on-square" :href="route('magang.pembayaran.bukti', $latest)" target="_blank">Buka</x-ui.button>
                                </div>
                            </div>
                            <div class="overflow-hidden rounded-xl border border-border bg-slate-50 dark:border-slate-700 dark:bg-slate-800/40">
                                @if ($latest->isImage())
                                    <img src="{{ route('magang.pembayaran.bukti', $latest) }}" alt="Bukti pembayaran versi {{ $latest->version }}" class="mx-auto max-h-[28rem] object-contain" loading="lazy">
                                @elseif ($latest->isPdf())
                                    <iframe src="{{ route('magang.pembayaran.bukti', $latest) }}" title="Bukti pembayaran" class="h-[28rem] w-full"></iframe>
                                @else
                                    <p class="p-6 text-center text-sm text-text-secondary">Pratinjau tidak tersedia. Gunakan tombol Buka.</p>
                                @endif
                            </div>
                        </div>

                        @if ($canVerify)
                            @error('decision')<p class="whitespace-pre-line text-sm text-danger">{{ $message }}</p>@enderror
                            <div class="flex flex-wrap gap-2 border-t border-border pt-4 dark:border-slate-800">
                                <x-ui.button variant="success" icon="heroicon-o-check-badge" wire:click="openDecision('approved')">Setujui</x-ui.button>
                                <x-ui.button variant="outline" icon="heroicon-o-arrow-path" wire:click="openDecision('revision_required')">Minta Perbaikan</x-ui.button>
                                <x-ui.button variant="danger" icon="heroicon-o-x-circle" wire:click="openDecision('rejected')">Tolak</x-ui.button>
                            </div>
                        @endif
                    </div>
                @else
                    <x-ui.empty-state title="Belum ada pembayaran" description="Pemohon belum mengunggah bukti pembayaran untuk invoice ini." icon="heroicon-o-receipt-percent" />
                @endif
            </x-ui.card>

            <x-ui.card title="Riwayat Bukti Pembayaran" subtitle="Setiap unggahan disimpan sebagai versi baru; file lama tidak dihapus.">
                @include('livewire.magang.partials.payment-versions', ['payments' => $record->pembayaran, 'invoiceAmount' => $record->amount, 'showInternal' => true])
            </x-ui.card>
        </div>

        <div class="min-w-0 space-y-6">
            <x-ui.card title="Ringkasan Peserta">
                @include('livewire.magang.partials.progress-summary', ['summary' => $summary])
                @if ($summary['next']['ready'])
                    <div class="mt-4">
                        @can('schedule', \App\Models\Magang\MagangOrientasi::class)
                            <x-ui.button class="w-full" variant="outline" icon="heroicon-o-calendar-days" :href="route('magang.orientasi.index', ['tampilan' => 'siap', 'q' => $peserta->registration_number])" wire:navigate>Jadwalkan Orientasi</x-ui.button>
                        @else
                            <x-ui.button class="w-full" variant="outline" icon="heroicon-o-calendar-days" disabled>Jadwalkan Orientasi</x-ui.button>
                            <p class="mt-2 text-xs text-text-secondary">Jadwal orientasi ditentukan oleh DIKLAT.</p>
                        @endcan
                    </div>
                @endif
            </x-ui.card>

            <x-ui.card title="Detail Penetapan">
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between gap-2"><dt class="text-text-secondary">Ditetapkan oleh</dt><dd class="text-right">{{ $record->determiner?->name ?? '-' }}</dd></div>
                    <div class="flex justify-between gap-2"><dt class="text-text-secondary">Tanggal terbit</dt><dd class="text-right">{{ $record->issued_at?->translatedFormat('d M Y H:i') }}</dd></div>
                    <div class="flex justify-between gap-2"><dt class="text-text-secondary">Tarif master</dt><dd class="text-right">{{ $record->tariff_code }} · {{ \App\Models\Magang\MagangTagihan::rupiah($record->master_amount) }}</dd></div>
                    <div class="flex justify-between gap-2"><dt class="text-text-secondary">Override</dt><dd class="text-right">{{ $record->amount_overridden ? 'Ya' : 'Tidak' }}</dd></div>
                    @if ($record->paid_amount !== null)
                        <div class="flex justify-between gap-2"><dt class="text-text-secondary">Nominal dibayar</dt><dd class="text-right font-semibold">{{ \App\Models\Magang\MagangTagihan::rupiah($record->paid_amount) }}</dd></div>
                    @endif
                </dl>
                @if ($canCancel)
                    <div class="mt-4 border-t border-border pt-4 dark:border-slate-800">
                        <x-ui.button class="w-full" variant="outline" icon="heroicon-o-no-symbol" wire:click="openCancel">Batalkan & Tetapkan Ulang</x-ui.button>
                        <p class="mt-2 text-xs text-text-secondary">Gunakan bila tarif berubah sebelum pembayaran lunas. Invoice lama tetap tersimpan sebagai riwayat.</p>
                    </div>
                @endif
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

    {{-- Drawer keputusan verifikasi pembayaran --}}
    <div x-data="{ open: @entangle('showDecision') }" x-cloak>
        <template x-teleport="body">
            <div x-show="open" class="fixed inset-0 z-[var(--ds-z-modal)] flex justify-end" role="dialog" aria-modal="true">
                <div class="ds-overlay" @click="$wire.closeDecision()"></div>
                <div
                    x-show="open"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="translate-x-full"
                    x-transition:enter-end="translate-x-0"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="translate-x-0"
                    x-transition:leave-end="translate-x-full"
                    class="relative z-10 flex h-full w-full max-w-md flex-col bg-white shadow-elevated dark:bg-slate-900"
                    @click.stop
                >
                    <div class="border-b border-border px-5 py-4 dark:border-slate-800">
                        <h2 class="text-lg font-semibold">
                            {{ match ($decision) { 'approved' => 'Setujui Pembayaran', 'revision_required' => 'Minta Perbaikan Bukti', 'rejected' => 'Tolak Pembayaran', default => 'Verifikasi Pembayaran' } }}
                        </h2>
                        <p class="text-sm text-text-secondary">{{ $record->invoice_number }} · {{ $peserta->full_name }}</p>
                    </div>
                    <div class="flex-1 space-y-4 overflow-y-auto px-5 py-4">
                        @if ($latest)
                            @include('livewire.magang.partials.payment-comparison', ['invoiceAmount' => $record->amount, 'transferAmount' => $latest->transfer_amount])
                        @endif
                        @if ($decision === 'approved')
                            <x-ui.alert type="success" title="Tagihan akan dinyatakan LUNAS">Status lunas bersifat final. Email konfirmasi dikirim ke peserta dan akun portal.</x-ui.alert>
                            <x-ui.textarea label="Catatan (opsional)" wire:model="decisionNotes" :rows="3" :error="$errors->first('notes')" />
                        @else
                            <x-ui.alert :type="$decision === 'rejected' ? 'danger' : 'warning'" title="Alasan wajib diisi">Alasan akan dikirim kepada pemohon sebagai panduan.</x-ui.alert>
                            <x-ui.textarea :label="$decision === 'rejected' ? 'Alasan Penolakan' : 'Alasan Perbaikan'" wire:model="decisionNotes" required :rows="5" :error="$errors->first('notes')" hint="Contoh: Bukti transfer tidak terbaca / nominal tidak sesuai." />
                        @endif
                        @error('decision')<p class="whitespace-pre-line text-sm text-danger">{{ $message }}</p>@enderror
                    </div>
                    <div class="flex justify-end gap-2 border-t border-border px-5 py-4 dark:border-slate-800">
                        <x-ui.button variant="ghost" wire:click="closeDecision">Batal</x-ui.button>
                        <x-ui.button :variant="$decision === 'rejected' ? 'danger' : ($decision === 'approved' ? 'success' : 'primary')" wire:click="submitDecision" wireTarget="submitDecision">
                            {{ match ($decision) { 'approved' => 'Setujui & Tandai Lunas', 'revision_required' => 'Kirim Permintaan Perbaikan', 'rejected' => 'Tolak Pembayaran', default => 'Simpan' } }}
                        </x-ui.button>
                    </div>
                </div>
            </div>
        </template>
    </div>

    {{-- Drawer pembatalan invoice --}}
    <div x-data="{ open: @entangle('showCancel') }" x-cloak>
        <template x-teleport="body">
            <div x-show="open" class="fixed inset-0 z-[var(--ds-z-modal)] flex justify-end" role="dialog" aria-modal="true">
                <div class="ds-overlay" @click="$wire.closeCancel()"></div>
                <div
                    x-show="open"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="translate-x-full"
                    x-transition:enter-end="translate-x-0"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="translate-x-0"
                    x-transition:leave-end="translate-x-full"
                    class="relative z-10 flex h-full w-full max-w-md flex-col bg-white shadow-elevated dark:bg-slate-900"
                    @click.stop
                >
                    <div class="border-b border-border px-5 py-4 dark:border-slate-800">
                        <h2 class="text-lg font-semibold">Batalkan Invoice</h2>
                        <p class="text-sm text-text-secondary">{{ $record->invoice_number }} · {{ $record->formattedAmount() }}</p>
                    </div>
                    <div class="flex-1 space-y-4 overflow-y-auto px-5 py-4">
                        <x-ui.alert type="warning" title="Invoice akan dibatalkan">Nominal invoice ini tidak diubah. Setelah dibatalkan, tetapkan tarif kembali untuk menerbitkan invoice baru dengan nomor baru.</x-ui.alert>
                        <x-ui.textarea label="Alasan Pembatalan" wire:model="cancelReason" required :rows="4" :error="$errors->first('reason')" />
                    </div>
                    <div class="flex justify-end gap-2 border-t border-border px-5 py-4 dark:border-slate-800">
                        <x-ui.button variant="ghost" wire:click="closeCancel">Batal</x-ui.button>
                        <x-ui.button variant="danger" wire:click="submitCancel" wireTarget="submitCancel">Batalkan Invoice</x-ui.button>
                    </div>
                </div>
            </div>
        </template>
    </div>
</div>
