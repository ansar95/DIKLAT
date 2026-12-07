{{-- Riwayat versi bukti pembayaran. Variabel: $payments (Collection<MagangPembayaran>), $preview (closure), $invoiceAmount, $showInternal (bool) --}}
@php
    $showInternal = $showInternal ?? false;
@endphp
@if ($payments->isEmpty())
    <x-ui.empty-state title="Belum ada bukti pembayaran" description="Bukti pembayaran yang diunggah akan tampil di sini beserta riwayat versinya." icon="heroicon-o-receipt-percent" />
@else
    <ul class="space-y-3">
        @foreach ($payments as $payment)
            @php $difference = $payment->differenceFrom($invoiceAmount); @endphp
            <li class="rounded-xl border border-border p-4 dark:border-slate-700" wire:key="payment-{{ $payment->id }}">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-sm font-semibold">Versi {{ $payment->version }} · {{ $payment->formattedAmount() }}</p>
                        <p class="text-xs text-text-secondary">
                            {{ $payment->sender_bank }} a.n. {{ $payment->sender_name }} · transfer {{ $payment->transfer_date?->translatedFormat('d M Y') }}
                        </p>
                        <p class="text-xs text-text-secondary">
                            Diunggah {{ $payment->submitted_at?->translatedFormat('d M Y H:i') }}@if ($showInternal) oleh {{ $payment->submitter?->name ?? 'Sistem' }}@endif
                        </p>
                    </div>
                    <x-ui.badge :variant="$payment->status->color()">{{ $payment->status->label() }}</x-ui.badge>
                </div>

                <p @class(['mt-2 text-xs font-medium', 'text-success' => $difference >= 0, 'text-danger' => $difference < 0])>
                    {{ $difference >= 0 ? 'Nominal sesuai tagihan' : 'Nominal transfer lebih kecil dari tagihan' }}
                </p>

                @if (filled($payment->notes))
                    <p class="mt-1 whitespace-pre-line text-xs"><span class="font-medium">Catatan pengirim:</span> {{ $payment->notes }}</p>
                @endif

                @if (filled($payment->verification_notes))
                    <div @class([
                        'mt-2 rounded-lg border px-3 py-2 text-xs',
                        'border-amber-200 bg-amber-50 dark:border-amber-900 dark:bg-amber-950/30' => $payment->status === \App\Support\Enums\MagangPembayaranStatus::RevisionRequired,
                        'border-red-200 bg-red-50 dark:border-red-900 dark:bg-red-950/30' => $payment->status === \App\Support\Enums\MagangPembayaranStatus::Rejected,
                        'border-green-200 bg-green-50 dark:border-green-900 dark:bg-green-950/30' => $payment->status === \App\Support\Enums\MagangPembayaranStatus::Approved,
                    ])>
                        <p class="whitespace-pre-line"><span class="font-medium">Catatan verifikasi:</span> {{ $payment->verification_notes }}</p>
                    </div>
                @endif
                @if ($payment->verified_at)
                    <p class="mt-1 text-xs text-text-secondary">Diverifikasi {{ $payment->verified_at->translatedFormat('d M Y H:i') }}@if ($showInternal) oleh {{ $payment->verifier?->name ?? '-' }}@endif</p>
                @endif

                <div class="mt-3 flex flex-wrap items-center gap-2 rounded-lg bg-slate-50 px-3 py-2 text-xs text-text-secondary dark:bg-slate-800/50">
                    <span class="min-w-0 flex-1 truncate"><span class="font-medium text-text-primary dark:text-slate-100">{{ $payment->original_name }}</span> · {{ $payment->formattedFileSize() }}</span>
                    <x-ui.button size="sm" variant="ghost" icon="heroicon-o-eye"
                        x-on:click="$dispatch('magang-preview', {{ $preview(route('magang.pembayaran.bukti', $payment), 'v'.$payment->version.' · '.$payment->original_name, $payment->mime_type) }})">Lihat</x-ui.button>
                    <x-ui.button size="sm" variant="ghost" icon="heroicon-o-arrow-top-right-on-square" :href="route('magang.pembayaran.bukti', $payment)" target="_blank">Buka</x-ui.button>
                </div>
            </li>
        @endforeach
    </ul>
@endif
