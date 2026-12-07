<div>
    <x-layout.page-header
        :title="$title"
        description="Pantau posisi peserta magang dan tagihan pembayaran untuk setiap permohonan."
        :breadcrumbs="[['label' => 'Permohonan Magang']]"
    />

    @if ($permohonan->isEmpty())
        <x-ui.card>
            <x-ui.empty-state title="Belum ada permohonan" description="Akun Anda belum terhubung dengan permohonan magang. Hubungi bagian DIKLAT RSUD Daya." icon="heroicon-o-academic-cap" />
        </x-ui.card>
    @else
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($permohonan as $surat)
                @php
                    $total = $surat->peserta->count();
                    $paid = $surat->peserta->filter(fn ($p) => $p->isReadyForOrientation())->count();
                    $needPayment = $surat->peserta->filter(fn ($p) => $p->tagihanAktif?->allowsUpload())->count();
                @endphp
                <a href="{{ route('magang.portal.show', $surat) }}" wire:navigate wire:key="permohonan-{{ $surat->id }}" class="ds-focus block rounded-[var(--radius-lg)]">
                    <x-ui.card class="h-full transition hover:border-primary/40 hover:shadow-elevated">
                        <p class="text-xs font-semibold uppercase tracking-wide text-text-secondary">{{ $surat->campus?->name ?? '-' }}</p>
                        <p class="mt-1 text-base font-semibold text-primary">{{ $surat->letter_number }}</p>
                        <p class="mt-1 line-clamp-2 text-sm text-text-secondary">{{ $surat->subject }}</p>
                        <div class="mt-4 flex flex-wrap gap-2">
                            <x-ui.badge variant="gray">{{ $total }} peserta</x-ui.badge>
                            @if ($needPayment > 0)<x-ui.badge variant="warning">{{ $needPayment }} perlu dibayar</x-ui.badge>@endif
                            @if ($paid > 0)<x-ui.badge variant="success">{{ $paid }} lunas</x-ui.badge>@endif
                        </div>
                        <p class="mt-3 text-xs text-text-secondary">Diterima {{ $surat->received_date?->translatedFormat('d M Y') }}</p>
                    </x-ui.card>
                </a>
            @endforeach
        </div>
    @endif
</div>
