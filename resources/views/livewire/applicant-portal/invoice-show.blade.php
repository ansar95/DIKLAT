<div>
    <x-layout.page-header
        :title="$title"
        :description="$description"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Pemohon', 'url' => route('applicants.show', $applicant)],
            ['label' => 'Invoice'],
        ]"
    >
        <x-slot:actions>
            <x-ui.button variant="outline" :href="route('applicants.show', $applicant)" wire:navigate>Kembali ke Pemohon</x-ui.button>
        </x-slot:actions>
    </x-layout.page-header>

    <div class="mb-6 flex flex-wrap items-center gap-3">
        <x-ui.badge :variant="$application->status?->color() ?? 'gray'" size="lg">{{ $application->status?->label() }}</x-ui.badge>
        <x-ui.badge :variant="$invoice->status?->color() ?? 'gray'">{{ $invoice->status?->label() }}</x-ui.badge>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <x-ui.card title="Invoice" subtitle="{{ $invoice->invoice_number }}">
                <div class="ds-grid-2 text-sm">
                    <div>
                        <p class="text-xs text-text-secondary">Nomor Registrasi</p>
                        <p class="font-medium">{{ $application->displayNumber() }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-text-secondary">Jenis Layanan</p>
                        <p class="font-medium">{{ $application->service?->name }}</p>
                    </div>
                    <div class="md:col-span-2">
                        <p class="text-xs text-text-secondary">Judul / Tujuan</p>
                        <p class="font-medium">{{ $application->title }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-text-secondary">Tanggal Penetapan</p>
                        <p class="font-medium">{{ $invoice->issued_at?->format('d/m/Y H:i') }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-text-secondary">Batas Waktu Pembayaran</p>
                        <p class="font-semibold text-warning">{{ $invoice->due_at?->format('d/m/Y H:i') }}</p>
                    </div>
                </div>

                <div class="mt-6">
                    <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-text-secondary">Rincian Biaya</p>
                    <ul class="space-y-2 text-sm">
                        <li class="flex justify-between gap-3 border-b border-border pb-2">
                            <span>Biaya administrasi</span>
                            <span>{{ $invoice->formattedBase() }}</span>
                        </li>
                        @foreach ($invoice->additionalFeeRows() as $fee)
                            <li class="flex justify-between gap-3 border-b border-border pb-2">
                                <span>{{ $fee['name'] }}</span>
                                <span>{{ $fee['formatted'] }}</span>
                            </li>
                        @endforeach
                        <li class="flex justify-between gap-3 pt-2 text-base font-semibold">
                            <span>Total Pembayaran</span>
                            <span class="text-primary">{{ $invoice->formattedTotal() }}</span>
                        </li>
                    </ul>
                </div>

                @if ($invoice->payment_notes)
                    <div class="mt-6 rounded-[var(--radius-lg)] bg-slate-50 p-4 text-sm dark:bg-slate-900">
                        <p class="text-xs text-text-secondary">Catatan Pembayaran</p>
                        <p class="mt-1 whitespace-pre-line">{{ $invoice->payment_notes }}</p>
                    </div>
                @endif
            </x-ui.card>
        </div>

        <div class="space-y-6">
            <x-ui.card title="Rekening Tujuan">
                <div class="space-y-3 text-sm">
                    <div>
                        <p class="text-xs text-text-secondary">Nama Bank</p>
                        <p class="font-medium">{{ $invoice->bankAccount?->bank_name }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-text-secondary">Nomor Rekening</p>
                        <p class="font-semibold tracking-wide">{{ $invoice->bankAccount?->account_number }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-text-secondary">Atas Nama</p>
                        <p class="font-medium">{{ $invoice->bankAccount?->account_holder }}</p>
                    </div>
                </div>
            </x-ui.card>

            <x-ui.card title="Status Permohonan">
                <div class="space-y-3 text-sm">
                    <div class="flex justify-between gap-3">
                        <span class="text-text-secondary">Status</span>
                        <x-ui.badge :variant="$application->status?->color()">{{ $application->status?->label() }}</x-ui.badge>
                    </div>
                    <div class="flex justify-between gap-3">
                        <span class="text-text-secondary">Invoice</span>
                        <x-ui.badge :variant="$invoice->status?->color()">{{ $invoice->status?->label() }}</x-ui.badge>
                    </div>
                    <div class="flex justify-between gap-3">
                        <span class="text-text-secondary">Nominal</span>
                        <span class="font-semibold">{{ $invoice->formattedTotal() }}</span>
                    </div>
                </div>
            </x-ui.card>

            <x-ui.card title="Upload Bukti Bayar">
                <x-ui.button disabled class="w-full" icon="heroicon-o-cloud-arrow-up">
                    Upload Bukti Bayar
                </x-ui.button>
                <p class="mt-2 text-xs text-text-secondary">
                    Fitur unggah bukti pembayaran akan tersedia pada modul berikutnya.
                </p>
            </x-ui.card>
        </div>
    </div>
</div>
