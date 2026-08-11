<div>
    <x-layout.page-header
        :title="$title"
        :description="$description"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Verifikasi Pembayaran', 'url' => route('payment-verification.index')],
            ['label' => $invoice?->invoice_number ?? 'Detail'],
        ]"
    >
        <x-slot:actions>
            <x-ui.button variant="outline" :href="route('payment-verification.index')" wire:navigate>Kembali</x-ui.button>
            @if ($invoice)
                <x-ui.button variant="secondary" :href="route('payments.show', $invoice)" wire:navigate>Halaman Pemohon</x-ui.button>
            @endif
        </x-slot:actions>
    </x-layout.page-header>

    <div class="mb-6 flex flex-wrap items-center gap-3">
        <x-ui.badge :variant="$submission->status?->color() ?? 'gray'" size="lg">{{ $submission->status?->label() }}</x-ui.badge>
        <x-ui.badge :variant="$application?->status?->color() ?? 'gray'">{{ $application?->status?->label() }}</x-ui.badge>
        <x-ui.badge :variant="$invoice?->status?->color() ?? 'gray'">Invoice: {{ $invoice?->status?->label() }}</x-ui.badge>
    </div>

    @if ($canVerify)
        <div class="mb-6 flex flex-wrap gap-3">
            <x-ui.button icon="heroicon-o-check-circle" wire:click="openVerify('approve')">Setujui Pembayaran</x-ui.button>
            <x-ui.button variant="outline" icon="heroicon-o-arrow-path" wire:click="openVerify('request_reupload')">Minta Upload Ulang</x-ui.button>
            <x-ui.button variant="danger" icon="heroicon-o-x-circle" wire:click="openVerify('reject')">Tolak Pembayaran</x-ui.button>
        </div>
    @endif

    <div class="grid gap-6 xl:grid-cols-12">
        <div class="space-y-6 xl:col-span-7">
            <x-ui.card title="Informasi Pemohon">
                <div class="ds-grid-2 text-sm">
                    <div>
                        <p class="text-xs text-text-secondary">Nama</p>
                        <p class="font-medium">{{ $application?->applicant?->full_name }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-text-secondary">Kontak</p>
                        <p class="font-medium">{{ $application?->applicant?->email }} · {{ $application?->applicant?->phone }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-text-secondary">Kampus</p>
                        <p class="font-medium">{{ $application?->applicant?->campus?->name }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-text-secondary">Program Studi</p>
                        <p class="font-medium">{{ $application?->applicant?->studyProgram?->name }}</p>
                    </div>
                </div>
            </x-ui.card>

            <x-ui.card title="Informasi Permohonan">
                <div class="ds-grid-2 text-sm">
                    <div>
                        <p class="text-xs text-text-secondary">Nomor Registrasi</p>
                        <p class="font-medium">{{ $application?->displayNumber() }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-text-secondary">Jenis Layanan</p>
                        <p class="font-medium">{{ $application?->service?->name }}</p>
                    </div>
                    <div class="md:col-span-2">
                        <p class="text-xs text-text-secondary">Judul / Tujuan</p>
                        <p class="font-medium">{{ $application?->title }}</p>
                    </div>
                </div>
            </x-ui.card>

            <x-ui.card title="Ringkasan Invoice" :subtitle="$invoice?->invoice_number">
                <div class="ds-grid-2 text-sm">
                    <div>
                        <p class="text-xs text-text-secondary">Total Tagihan</p>
                        <p class="text-base font-semibold text-primary">{{ $invoice?->formattedTotal() }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-text-secondary">Batas Bayar</p>
                        <p class="font-semibold text-warning">{{ $invoice?->due_at?->format('d/m/Y H:i') }}</p>
                    </div>
                </div>
                <ul class="mt-4 space-y-2 text-sm">
                    <li class="flex justify-between border-b border-border pb-2">
                        <span>Biaya administrasi</span>
                        <span>{{ $invoice?->formattedBase() }}</span>
                    </li>
                    @foreach ($invoice?->additionalFeeRows() ?? [] as $fee)
                        <li class="flex justify-between border-b border-border pb-2">
                            <span>{{ $fee['name'] }}</span>
                            <span>{{ $fee['formatted'] }}</span>
                        </li>
                    @endforeach
                </ul>
            </x-ui.card>

            <x-ui.card title="Rekening Tujuan">
                <div class="ds-grid-2 text-sm">
                    <div>
                        <p class="text-xs text-text-secondary">Nama Bank</p>
                        <p class="font-medium">{{ $invoice?->bankAccount?->bank_name }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-text-secondary">Nomor Rekening</p>
                        <p class="font-semibold">{{ $invoice?->bankAccount?->account_number }}</p>
                    </div>
                    <div class="md:col-span-2">
                        <p class="text-xs text-text-secondary">Atas Nama</p>
                        <p class="font-medium">{{ $invoice?->bankAccount?->account_holder }}</p>
                    </div>
                </div>
            </x-ui.card>

            <x-ui.card title="Data Konfirmasi Pembayaran">
                <div class="ds-grid-2 text-sm">
                    <div>
                        <p class="text-xs text-text-secondary">Tanggal Transfer</p>
                        <p class="font-medium">{{ $submission->transfer_date?->format('d/m/Y') }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-text-secondary">Nominal Transfer</p>
                        <p class="font-semibold">{{ $submission->formattedAmount() }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-text-secondary">Bank Pengirim</p>
                        <p class="font-medium">{{ $submission->sender_bank }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-text-secondary">Pemilik Rekening</p>
                        <p class="font-medium">{{ $submission->sender_account_name }}</p>
                    </div>
                    @if ($submission->notes)
                        <div class="md:col-span-2">
                            <p class="text-xs text-text-secondary">Catatan Pemohon</p>
                            <p class="whitespace-pre-line">{{ $submission->notes }}</p>
                        </div>
                    @endif
                    @if ($submission->verification_notes)
                        <div class="md:col-span-2">
                            <p class="text-xs text-text-secondary">Catatan Verifikasi</p>
                            <p class="whitespace-pre-line">{{ $submission->verification_notes }}</p>
                        </div>
                    @endif
                </div>
            </x-ui.card>

            <x-ui.card title="Bukti Pembayaran" subtitle="Versi saat ini: {{ $submission->current_version }}">
                @if (filled($submission->proof_path))
                    <div class="space-y-3 text-sm">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <p class="font-medium">{{ $submission->proof_original_name }}</p>
                                <p class="text-xs text-text-secondary">
                                    {{ $submission->formattedProofSize() }} · {{ $submission->submitted_at?->format('d/m/Y H:i') }}
                                </p>
                            </div>
                            <x-ui.button size="sm" variant="outline" :href="$submission->proofUrl()" target="_blank">Buka File</x-ui.button>
                        </div>
                        @if ($submission->isImage())
                            <img src="{{ $submission->proofUrl() }}" alt="Bukti pembayaran" class="max-h-96 rounded-[var(--radius-md)] object-contain" />
                        @elseif ($submission->isPdf())
                            <iframe src="{{ $submission->proofUrl() }}" class="h-96 w-full rounded-[var(--radius-md)] border border-border" title="Preview PDF"></iframe>
                        @endif
                    </div>
                @else
                    <x-ui.empty-state title="Bukti belum tersedia" icon="heroicon-o-photo" />
                @endif
            </x-ui.card>

            <x-ui.card title="Riwayat Upload Bukti Pembayaran" subtitle="Versioning — file lama tidak dihapus">
                @if ($submission->versions->count())
                    <ul class="space-y-4">
                        @foreach ($submission->versions as $version)
                            <li class="rounded-[var(--radius-lg)] border border-border p-4" wire:key="ver-{{ $version->id }}">
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div>
                                        <p class="text-sm font-semibold">Versi {{ $version->version_number }}</p>
                                        <p class="text-sm">{{ $version->proof_original_name }}</p>
                                        <p class="text-xs text-text-secondary">
                                            {{ $version->formattedProofSize() }}
                                            · {{ $version->uploaded_at?->format('d/m/Y H:i') }}
                                            @if ($version->archived_reason)
                                                · {{ str_replace('_', ' ', $version->archived_reason) }}
                                            @endif
                                        </p>
                                        <p class="mt-1 text-xs text-text-secondary">
                                            Transfer {{ $version->formattedAmount() }} · {{ $version->transfer_date?->format('d/m/Y') }}
                                        </p>
                                    </div>
                                    <x-ui.button size="sm" variant="ghost" :href="$version->proofUrl()" target="_blank">Lihat</x-ui.button>
                                </div>
                                @if ($version->isImage())
                                    <img src="{{ $version->proofUrl() }}" alt="Versi {{ $version->version_number }}" class="mt-3 max-h-48 rounded-[var(--radius-md)] object-contain" />
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @else
                    <x-ui.empty-state
                        title="Belum ada versi sebelumnya"
                        description="Riwayat muncul ketika bukti diganti atau diminta upload ulang."
                        icon="heroicon-o-clock"
                    />
                @endif
            </x-ui.card>
        </div>

        <div class="space-y-6 xl:col-span-5">
            <x-ui.card title="Timeline Status">
                @if (count($timeline))
                    <x-ui.timeline :items="$timeline" />
                @else
                    <x-ui.empty-state title="Belum ada timeline" icon="heroicon-o-clock" />
                @endif
            </x-ui.card>

            <x-ui.card title="Audit Trail">
                <ul class="max-h-96 space-y-3 overflow-y-auto">
                    @forelse ($application?->activities ?? [] as $activity)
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
                        <h2 class="text-lg font-semibold">{{ $decisionLabel ?? 'Verifikasi Pembayaran' }}</h2>
                        <p class="text-xs text-text-secondary">Keputusan akan mengubah status invoice dan permohonan.</p>
                    </div>

                    <div class="flex-1 space-y-4 overflow-y-auto px-5 py-4">
                        @if (! $confirming)
                            @if (in_array($decision, ['request_reupload', 'reject'], true))
                                <x-ui.alert type="warning" title="Catatan wajib">
                                    @if ($decision === 'request_reupload')
                                        Contoh: bukti tidak terbaca, nominal tidak sesuai, rekening tujuan tidak sesuai, atau bukti bukan milik permohonan ini.
                                    @else
                                        Jelaskan alasan penolakan pembayaran secara jelas.
                                    @endif
                                </x-ui.alert>
                            @endif

                            <x-ui.textarea
                                label="Catatan Verifikasi"
                                wire:model="notes"
                                :rows="5"
                                :required="in_array($decision, ['request_reupload', 'reject'], true)"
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
