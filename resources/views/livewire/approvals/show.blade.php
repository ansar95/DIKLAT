<div>
    <x-layout.page-header
        :title="$title"
        :description="$description"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Persetujuan', 'url' => route('approvals.index')],
            ['label' => $application->displayNumber()],
        ]"
    >
        <x-slot:actions>
            <x-ui.button variant="outline" :href="route('approvals.index')" wire:navigate>Kembali</x-ui.button>
            @if ($letter)
                <x-ui.button variant="secondary" :href="$letter->pdfUrl()" target="_blank">Preview Surat</x-ui.button>
            @endif
        </x-slot:actions>
    </x-layout.page-header>

    <div class="mb-6 flex flex-wrap items-center gap-3">
        <x-ui.badge :variant="$application->status?->color() ?? 'gray'" size="lg">{{ $application->status?->label() }}</x-ui.badge>
        @if ($application->latestApproval)
            <x-ui.badge :variant="$application->latestApproval->decision?->color() ?? 'gray'">
                {{ $application->latestApproval->decision?->label() }}
            </x-ui.badge>
        @endif
        @if ($letter)
            <x-ui.badge variant="success">{{ $letter->letter_number }}</x-ui.badge>
        @endif
    </div>

    @if ($canDecide)
        <div class="mb-6 flex flex-wrap gap-3">
            <x-ui.button icon="heroicon-o-check-circle" wire:click="openDecide('approve')">Setujui</x-ui.button>
            <x-ui.button variant="danger" icon="heroicon-o-x-circle" wire:click="openDecide('reject')">Tolak</x-ui.button>
            <x-ui.button variant="outline" wire:click="openDecide('return_verification')">Kembalikan ke Verifikasi Berkas</x-ui.button>
            <x-ui.button variant="outline" wire:click="openDecide('return_tariff')">Kembalikan ke Penetapan Tarif</x-ui.button>
            <x-ui.button variant="outline" wire:click="openDecide('return_payment')">Kembalikan ke Verifikasi Pembayaran</x-ui.button>
        </div>
    @endif

    <div class="grid gap-6 xl:grid-cols-12">
        <div class="space-y-6 xl:col-span-7">
            <x-ui.card title="Data Pemohon">
                <div class="ds-grid-2 text-sm">
                    <div>
                        <p class="text-xs text-text-secondary">Nama</p>
                        <p class="font-medium">{{ $application->applicant?->full_name }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-text-secondary">Kontak</p>
                        <p class="font-medium">{{ $application->applicant?->email }} · {{ $application->applicant?->phone }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-text-secondary">Kampus</p>
                        <p class="font-medium">{{ $application->applicant?->campus?->name }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-text-secondary">Program Studi</p>
                        <p class="font-medium">{{ $application->applicant?->studyProgram?->name }}</p>
                    </div>
                </div>
            </x-ui.card>

            <x-ui.card title="Data Pengajuan">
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
                        <p class="text-xs text-text-secondary">Periode</p>
                        <p class="font-medium">
                            {{ $application->start_date?->format('d/m/Y') }} — {{ $application->end_date?->format('d/m/Y') }}
                        </p>
                    </div>
                    <div>
                        <p class="text-xs text-text-secondary">Tanggal Pengajuan</p>
                        <p class="font-medium">{{ $application->submitted_at?->format('d/m/Y H:i') }}</p>
                    </div>
                </div>
            </x-ui.card>

            <x-ui.card title="Ringkasan Verifikasi Berkas">
                <ul class="space-y-3">
                    @forelse ($verificationSummary as $item)
                        <li class="flex items-start justify-between gap-3 border-b border-border pb-3 last:border-0 last:pb-0">
                            <div>
                                <p class="text-sm font-medium">{{ $item['name'] }}</p>
                                @if ($item['notes'])
                                    <p class="text-xs text-text-secondary">{{ $item['notes'] }}</p>
                                @endif
                            </div>
                            <x-ui.badge :variant="$item['color']">{{ $item['status'] }}</x-ui.badge>
                        </li>
                    @empty
                        <li class="text-sm text-text-secondary">Tidak ada ringkasan verifikasi.</li>
                    @endforelse
                </ul>
            </x-ui.card>

            <x-ui.card title="Ringkasan Pembayaran">
                @if ($payment)
                    <div class="ds-grid-2 text-sm">
                        <div>
                            <p class="text-xs text-text-secondary">Status Pembayaran</p>
                            <x-ui.badge :variant="$payment->status?->color()">{{ $payment->status?->label() }}</x-ui.badge>
                        </div>
                        <div>
                            <p class="text-xs text-text-secondary">Nominal Transfer</p>
                            <p class="font-semibold">{{ $payment->formattedAmount() }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-text-secondary">Tanggal Transfer</p>
                            <p class="font-medium">{{ $payment->transfer_date?->format('d/m/Y') }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-text-secondary">Disetujui</p>
                            <p class="font-medium">{{ $payment->verified_at?->format('d/m/Y H:i') ?? '—' }}</p>
                        </div>
                    </div>
                @else
                    <x-ui.empty-state title="Belum ada data pembayaran" icon="heroicon-o-banknotes" />
                @endif
            </x-ui.card>

            <x-ui.card title="Invoice">
                @if ($invoice)
                    <div class="ds-grid-2 text-sm">
                        <div>
                            <p class="text-xs text-text-secondary">Nomor Invoice</p>
                            <p class="font-medium">{{ $invoice->invoice_number }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-text-secondary">Total</p>
                            <p class="font-semibold text-primary">{{ $invoice->formattedTotal() }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-text-secondary">Status Invoice</p>
                            <x-ui.badge :variant="$invoice->status?->color()">{{ $invoice->status?->label() }}</x-ui.badge>
                        </div>
                        <div>
                            <p class="text-xs text-text-secondary">Rekening</p>
                            <p class="font-medium">{{ $invoice->bankAccount?->bank_name }} · {{ $invoice->bankAccount?->account_number }}</p>
                        </div>
                    </div>
                @else
                    <x-ui.empty-state title="Invoice tidak tersedia" icon="heroicon-o-document-text" />
                @endif
            </x-ui.card>

            <x-ui.card title="Bukti Pembayaran">
                @if ($payment && filled($payment->proof_path))
                    <div class="space-y-3 text-sm">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <p class="font-medium">{{ $payment->proof_original_name }}</p>
                                <p class="text-xs text-text-secondary">{{ $payment->formattedProofSize() }} · {{ $payment->submitted_at?->format('d/m/Y H:i') }}</p>
                            </div>
                            <x-ui.button size="sm" variant="outline" :href="$payment->proofUrl()" target="_blank">Buka</x-ui.button>
                        </div>
                        @if ($payment->isImage())
                            <img src="{{ $payment->proofUrl() }}" alt="Bukti pembayaran" class="max-h-72 rounded-[var(--radius-md)] object-contain" />
                        @endif
                    </div>
                @else
                    <x-ui.empty-state title="Bukti tidak tersedia" icon="heroicon-o-photo" />
                @endif
            </x-ui.card>

            <x-ui.card title="Dokumen Persyaratan">
                <ul class="space-y-3">
                    @forelse ($application->documents as $document)
                        <li class="flex items-center justify-between gap-3 border-b border-border pb-3 last:border-0 last:pb-0">
                            <div>
                                <p class="text-sm font-medium">{{ $document->requirement?->name ?? $document->original_name }}</p>
                                <p class="text-xs text-text-secondary">{{ $document->original_name }}</p>
                            </div>
                            <x-ui.badge :variant="$document->verification_status?->color() ?? 'gray'">
                                {{ $document->verification_status?->label() ?? '—' }}
                            </x-ui.badge>
                        </li>
                    @empty
                        <li class="text-sm text-text-secondary">Belum ada dokumen.</li>
                    @endforelse
                </ul>
            </x-ui.card>

            @if ($letter)
                <x-ui.card title="Surat Terbit" :subtitle="$letter->letter_number">
                    <div class="ds-grid-2 text-sm">
                        <div>
                            <p class="text-xs text-text-secondary">Tanggal Terbit</p>
                            <p class="font-medium">{{ $letter->issued_at?->format('d/m/Y H:i') }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-text-secondary">Penandatangan</p>
                            <p class="font-medium">{{ $letter->signatory?->name }}</p>
                        </div>
                        <div class="md:col-span-2">
                            <p class="text-xs text-text-secondary">Verifikasi Publik</p>
                            <a href="{{ $letter->verificationUrl() }}" class="text-primary hover:underline" target="_blank">{{ $letter->verificationUrl() }}</a>
                        </div>
                    </div>
                    <div class="mt-4 flex flex-wrap gap-2">
                        <x-ui.button size="sm" variant="outline" :href="$letter->pdfUrl()" target="_blank">Preview PDF</x-ui.button>
                        <x-ui.button size="sm" variant="secondary" icon="heroicon-o-arrow-path" wire:click="regenerateLetter" wire:loading.attr="disabled" wire:confirm="Generate ulang PDF surat dengan format template terbaru? Nomor surat dan QR tetap sama.">
                            <span wire:loading.remove wire:target="regenerateLetter">Generate Ulang Format Baru</span>
                            <span wire:loading wire:target="regenerateLetter">Memproses...</span>
                        </x-ui.button>
                        <x-ui.button size="sm" variant="outline" :href="route('approvals.archive')" wire:navigate>Buka Arsip</x-ui.button>
                    </div>
                    <iframe src="{{ $letter->pdfUrl() }}" class="mt-4 h-[32rem] w-full rounded-[var(--radius-md)] border border-border" title="Preview surat"></iframe>
                </x-ui.card>
            @endif
        </div>

        <div class="space-y-6 xl:col-span-5">
            <x-ui.card title="Timeline">
                @if (count($timeline))
                    <x-ui.timeline :items="$timeline" />
                @else
                    <x-ui.empty-state title="Belum ada timeline" icon="heroicon-o-clock" />
                @endif
            </x-ui.card>

            <x-ui.card title="Audit Trail">
                <ul class="max-h-96 space-y-3 overflow-y-auto">
                    @forelse ($application->activities as $activity)
                        <li class="border-b border-border pb-3 last:border-0 last:pb-0">
                            <p class="text-sm font-medium">{{ $activity->type?->label() ?? 'Aktivitas' }}</p>
                            <p class="text-xs text-text-secondary">{{ $activity->description }}</p>
                            <p class="mt-1 text-xs text-text-secondary">
                                {{ $activity->occurred_at?->format('d/m/Y H:i') }}
                                @if ($activity->performer) · {{ $activity->performer->name }} @endif
                            </p>
                        </li>
                    @empty
                        <li class="text-sm text-text-secondary">Belum ada audit trail.</li>
                    @endforelse
                </ul>
            </x-ui.card>
        </div>
    </div>

    <div x-data="{ open: @entangle('showDrawer') }" x-cloak>
        <template x-teleport="body">
            <div x-show="open" class="fixed inset-0 z-[var(--ds-z-modal)] flex justify-end" role="dialog" aria-modal="true">
                <div class="ds-overlay" @click="$wire.closeDrawer()"></div>
                <div
                    x-show="open"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="translate-x-full"
                    x-transition:enter-end="translate-x-0"
                    class="relative z-10 flex h-full w-full max-w-lg flex-col bg-white shadow-elevated dark:bg-slate-900"
                    @click.stop
                >
                    <div class="border-b border-border px-5 py-4 dark:border-slate-800">
                        <h2 class="text-lg font-semibold">{{ $decisionLabel ?? 'Persetujuan' }}</h2>
                        <p class="text-xs text-text-secondary">
                            @if ($decision === 'approve')
                                Surat izin akan dibuat otomatis setelah disetujui.
                            @else
                                Alasan wajib diisi untuk keputusan ini.
                            @endif
                        </p>
                    </div>

                    <div class="flex-1 space-y-4 overflow-y-auto px-5 py-4">
                        @if (! $confirming)
                            @if ($decision !== 'approve')
                                <x-ui.alert type="warning" title="Alasan wajib">
                                    Jelaskan alasan penolakan atau pengembalian ke tahap sebelumnya.
                                </x-ui.alert>
                            @endif
                            <x-ui.textarea
                                label="Alasan / Catatan"
                                wire:model="notes"
                                :rows="5"
                                :required="$decision !== 'approve'"
                                :error="$errors->first('notes')"
                            />
                        @else
                            <x-ui.alert type="info" title="Konfirmasi keputusan">
                                Anda akan menetapkan: <strong>{{ $decisionLabel }}</strong>.
                            </x-ui.alert>
                            @if ($notes)
                                <div class="rounded-[var(--radius-lg)] bg-slate-50 p-4 text-sm dark:bg-slate-900">
                                    <p class="text-xs text-text-secondary">Catatan</p>
                                    <p class="mt-1 whitespace-pre-line">{{ $notes }}</p>
                                </div>
                            @endif
                        @endif
                    </div>

                    <div class="flex justify-end gap-2 border-t border-border px-5 py-4 dark:border-slate-800">
                        <x-ui.button variant="ghost" wire:click="closeDrawer">Batal</x-ui.button>
                        @if (! $confirming)
                            <x-ui.button wire:click="prepareConfirm">Lanjut</x-ui.button>
                        @else
                            <x-ui.button variant="outline" wire:click="$set('confirming', false)">Kembali</x-ui.button>
                            <x-ui.button
                                :variant="$decision === 'reject' ? 'danger' : 'primary'"
                                wire:click="submit"
                                wire:loading.attr="disabled"
                            >
                                Konfirmasi
                            </x-ui.button>
                        @endif
                    </div>
                </div>
            </div>
        </template>
    </div>
</div>
