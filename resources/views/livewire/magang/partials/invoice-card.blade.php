{{-- Pratinjau invoice magang. Variabel: $tagihan (MagangTagihan dengan peserta.suratMasuk.campus, peserta.studyProgram), $showInternal (bool) --}}
@php
    $showInternal = $showInternal ?? false;
    $invoicePeserta = $tagihan->peserta;
@endphp
<div class="overflow-hidden rounded-[var(--radius-lg)] border border-border bg-white shadow-soft dark:border-slate-800 dark:bg-slate-900">
    <div class="flex flex-wrap items-start justify-between gap-4 bg-primary px-6 py-5 text-white">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-white/70">Invoice Magang</p>
            <p class="mt-1 text-xl font-bold tracking-wide">{{ $tagihan->invoice_number }}</p>
            <p class="mt-1 text-xs text-white/80">DIKLAT RSUD Daya</p>
        </div>
        <span class="rounded-full bg-white px-3 py-1 text-xs font-semibold text-primary">{{ $tagihan->status->label() }}</span>
    </div>

    <div class="grid gap-6 px-6 py-5 sm:grid-cols-2">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wide text-text-secondary">Ditagihkan kepada</p>
            <p class="mt-1 text-sm font-semibold">{{ $invoicePeserta?->full_name }}</p>
            <p class="text-xs text-text-secondary">{{ $invoicePeserta?->registration_number }}</p>
            <p class="mt-1 text-xs text-text-secondary">{{ $invoicePeserta?->suratMasuk?->campus?->name ?? '-' }}</p>
            @if ($invoicePeserta?->studyProgram)
                <p class="text-xs text-text-secondary">{{ $invoicePeserta->studyProgram->name }}</p>
            @endif
        </div>
        <dl class="grid grid-cols-2 gap-3 text-sm sm:text-right">
            <div>
                <dt class="text-xs text-text-secondary">Tanggal Terbit</dt>
                <dd class="mt-0.5 font-medium">{{ $tagihan->issued_at?->translatedFormat('d M Y') }}</dd>
            </div>
            <div>
                <dt class="text-xs text-text-secondary">Jatuh Tempo</dt>
                <dd @class(['mt-0.5 font-medium', 'text-danger' => $tagihan->isOverdue()])>
                    {{ $tagihan->due_date?->translatedFormat('d M Y') ?? '-' }}
                    @if ($tagihan->isOverdue())<span class="block text-xs">Lewat jatuh tempo</span>@endif
                </dd>
            </div>
        </dl>
    </div>

    <div class="px-6">
        <div class="overflow-x-auto rounded-xl border border-border dark:border-slate-800">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-text-secondary dark:bg-slate-800/50">
                    <tr>
                        <th class="px-4 py-2 font-semibold">Kode</th>
                        <th class="px-4 py-2 font-semibold">Uraian</th>
                        <th class="px-4 py-2 text-right font-semibold">Nominal</th>
                    </tr>
                </thead>
                <tbody>
                    <tr class="border-t border-border dark:border-slate-800">
                        <td class="px-4 py-3 text-text-secondary">{{ $tagihan->tariff_code ?? '-' }}</td>
                        <td class="px-4 py-3">{{ $tagihan->tariff_name }}</td>
                        <td class="px-4 py-3 text-right font-medium">{{ $tagihan->formattedAmount() }}</td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr class="border-t border-border bg-slate-50 dark:border-slate-800 dark:bg-slate-800/50">
                        <td colspan="2" class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-text-secondary">Total Tagihan</td>
                        <td class="px-4 py-3 text-right text-lg font-bold text-primary">{{ $tagihan->formattedAmount() }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <div class="grid gap-4 px-6 py-5 sm:grid-cols-2">
        <div class="rounded-xl border border-secondary/30 bg-secondary/5 p-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-secondary-700 dark:text-secondary-300">Rekening Pembayaran</p>
            <p class="mt-2 text-sm font-semibold">{{ $tagihan->bank_name ?? '-' }}</p>
            <p class="font-mono text-base font-bold tracking-wider">{{ $tagihan->account_number ?? '-' }}</p>
            <p class="text-xs text-text-secondary">a.n. {{ $tagihan->account_holder ?? '-' }}</p>
        </div>
        <div class="text-xs text-text-secondary">
            <p class="font-semibold text-text-primary dark:text-slate-100">Petunjuk pembayaran</p>
            <ol class="mt-1 list-decimal space-y-0.5 pl-4">
                <li>Transfer sesuai total tagihan ke rekening di samping.</li>
                <li>Cantumkan nomor invoice pada berita transfer.</li>
                <li>Unggah bukti pembayaran melalui portal permohonan magang.</li>
            </ol>
            @if (filled($tagihan->notes))
                <p class="mt-2 whitespace-pre-line"><span class="font-medium">Catatan:</span> {{ $tagihan->notes }}</p>
            @endif
        </div>
    </div>

    @if ($showInternal && $tagihan->amount_overridden)
        <div class="border-t border-amber-200 bg-amber-50 px-6 py-3 text-xs text-amber-900 dark:border-amber-900 dark:bg-amber-950/30 dark:text-amber-200">
            <p><span class="font-semibold">Nominal diubah (override):</span> master {{ \App\Models\Magang\MagangTagihan::rupiah($tagihan->master_amount) }} → {{ $tagihan->formattedAmount() }}</p>
            <p class="mt-0.5">Alasan: {{ $tagihan->override_reason }} · {{ $tagihan->overrider?->name ?? '-' }}, {{ $tagihan->overridden_at?->translatedFormat('d M Y H:i') }}</p>
        </div>
    @endif

    @if ($tagihan->status === \App\Support\Enums\MagangTagihanStatus::Paid)
        <div class="border-t border-green-200 bg-green-50 px-6 py-3 text-sm text-green-800 dark:border-green-900 dark:bg-green-950/30 dark:text-green-200">
            <span class="font-semibold">LUNAS</span> · diverifikasi {{ $tagihan->verified_at?->translatedFormat('d M Y H:i') }}
            @if ($showInternal) oleh {{ $tagihan->verifier?->name ?? '-' }} @endif
        </div>
    @elseif ($tagihan->status === \App\Support\Enums\MagangTagihanStatus::Cancelled)
        <div class="border-t border-border bg-slate-50 px-6 py-3 text-sm text-text-secondary dark:border-slate-800 dark:bg-slate-800/50">
            <span class="font-semibold">DIBATALKAN</span> {{ $tagihan->cancelled_at?->translatedFormat('d M Y H:i') }} · {{ $tagihan->cancel_reason }}
        </div>
    @endif
</div>
