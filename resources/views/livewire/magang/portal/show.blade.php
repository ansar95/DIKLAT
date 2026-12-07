<div>
    @php
        $th = 'px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary';
        $summaries = $record->peserta->mapWithKeys(fn ($peserta) => [$peserta->id => $peserta->progressSummary()]);
        $awaitingPayment = $record->peserta->filter(fn ($p) => $p->tagihanAktif?->allowsUpload())->count();
        $ready = $record->peserta->filter(fn ($p) => $p->canBeScheduledForOrientation())->count();
    @endphp

    <x-layout.page-header
        :title="$record->letter_number"
        :description="($record->campus?->name ?? '-').' · '.$record->subject"
        :breadcrumbs="array_values(array_filter([
            $multiple ? ['label' => 'Permohonan Magang', 'url' => route('magang.portal.index')] : null,
            ['label' => $record->letter_number],
        ]))"
    >
        @if ($multiple)
            <x-slot:actions>
                <x-ui.button variant="outline" icon="heroicon-o-arrow-left" :href="route('magang.portal.index')" wire:navigate>Semua Permohonan</x-ui.button>
            </x-slot:actions>
        @endif
    </x-layout.page-header>

    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <x-ui.statistic-card label="Jumlah Peserta" :value="number_format($record->peserta->count())" icon="heroicon-o-users" tone="primary" />
        <x-ui.statistic-card label="Menunggu Pembayaran" :value="number_format($awaitingPayment)" icon="heroicon-o-banknotes" tone="warning" />
        <x-ui.statistic-card label="Siap Orientasi" :value="number_format($ready)" icon="heroicon-o-check-badge" tone="success" />
    </div>

    @if ($awaitingPayment > 0)
        <x-ui.alert type="warning" title="Terdapat tagihan yang perlu dibayar" class="mb-6">
            Buka invoice peserta, lakukan transfer sesuai nominal, lalu unggah bukti pembayaran.
        </x-ui.alert>
    @endif

    <x-ui.card title="Daftar Peserta" :subtitle="'Posisi setiap peserta dalam proses magang.'" :padding="false">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 dark:bg-slate-900">
                    <tr>
                        <th class="{{ $th }}">No</th>
                        <th class="{{ $th }}">Peserta</th>
                        <th class="{{ $th }}">Program Studi</th>
                        <th class="{{ $th }}">Pendaftaran</th>
                        <th class="{{ $th }}">Tagihan</th>
                        <th class="{{ $th }}">Pembayaran</th>
                        <th class="{{ $th }}">Posisi Saat Ini</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-text-secondary">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($record->peserta as $peserta)
                        @php
                            $summary = $summaries[$peserta->id];
                            $tagihan = $summary['invoice'];
                        @endphp
                        <tr class="border-t border-border align-top dark:border-slate-800" wire:key="portal-peserta-{{ $peserta->id }}">
                            <td class="px-4 py-3 text-text-secondary">{{ $loop->iteration }}</td>
                            <td class="px-4 py-3">
                                <p class="font-medium">{{ $peserta->full_name }}</p>
                                <p class="text-xs text-text-secondary">{{ $peserta->registration_number }}{{ $peserta->nim ? ' · NIM '.$peserta->nim : '' }}</p>
                            </td>
                            <td class="px-4 py-3">
                                {{ $peserta->studyProgram?->name ?? '—' }}
                                @if ($peserta->educationLevel)<p class="text-xs text-text-secondary">{{ $peserta->educationLevel->name }}</p>@endif
                            </td>
                            <td class="px-4 py-3"><x-ui.badge size="sm" :variant="$summary['registration']['color']">{{ $summary['registration']['label'] }}</x-ui.badge></td>
                            <td class="px-4 py-3">
                                @if ($tagihan)
                                    <p class="font-medium">{{ $tagihan->invoice_number }}</p>
                                    <p class="text-xs text-text-secondary">{{ $tagihan->formattedAmount() }}</p>
                                @else
                                    <span class="text-text-secondary">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3"><x-ui.badge size="sm" :variant="$summary['payment']['color']">{{ $summary['payment']['label'] }}</x-ui.badge></td>
                            <td class="px-4 py-3">
                                @if ($summary['next']['placement_ready'])
                                    <x-ui.badge size="sm" variant="success">SIAP DITEMPATKAN</x-ui.badge>
                                @elseif ($summary['next']['ready'])
                                    <x-ui.badge size="sm" variant="success">SIAP DIJADWALKAN ORIENTASI</x-ui.badge>
                                @else
                                    <x-ui.badge size="sm" :variant="$summary['next']['color']">{{ $summary['next']['label'] }}</x-ui.badge>
                                @endif
                                @if ($peserta->hasCompletedFinalAssessment())
                                    <p class="mt-1 text-xs text-text-secondary">
                                        Seminar:
                                        <x-ui.badge size="sm" :variant="$peserta->seminarAktif?->status->color() ?? 'warning'">{{ $peserta->seminarAktif?->status->label() ?? 'Belum Memilih' }}</x-ui.badge>
                                    </p>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex flex-wrap justify-end gap-2">
                                    @if ($tagihan)
                                        <x-ui.button size="sm" :variant="$tagihan->allowsUpload() ? 'primary' : 'outline'" icon="heroicon-o-document-text" :href="route('magang.portal.invoice', $tagihan)" wire:navigate>
                                            {{ $tagihan->allowsUpload() ? 'Bayar' : 'Invoice' }}
                                        </x-ui.button>
                                    @endif
                                    @if ($canSeminar && $peserta->hasCompletedFinalAssessment())
                                        <x-ui.button size="sm" :variant="$peserta->seminarAktif === null || $peserta->seminarAktif->status === \App\Support\Enums\MagangSeminarStatus::RevisionRequired ? 'primary' : 'outline'" icon="heroicon-o-presentation-chart-bar" :href="route('magang.portal.seminar', $peserta)" wire:navigate>
                                            Seminar
                                        </x-ui.button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-8">
                                <x-ui.empty-state title="Belum ada peserta" description="Peserta permohonan ini belum didaftarkan." icon="heroicon-o-users" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-ui.card>
</div>
