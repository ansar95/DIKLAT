<div>
    <x-layout.page-header
        :title="$title"
        :description="$description"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Pembayaran', 'url' => route('payments.index')],
            ['label' => $invoice->invoice_number],
        ]"
    >
        <x-slot:actions>
            <x-ui.button variant="outline" :href="route('payments.index')" wire:navigate>Kembali</x-ui.button>
            @if ($submission)
                <x-ui.button variant="secondary" :href="route('payments.history')" wire:navigate>Riwayat</x-ui.button>
            @endif
        </x-slot:actions>
    </x-layout.page-header>

    <div class="mb-6 flex flex-wrap items-center gap-3">
        <x-ui.badge :variant="$application?->status?->color() ?? 'gray'" size="lg">{{ $application?->status?->label() }}</x-ui.badge>
        <x-ui.badge :variant="$invoice->status?->color() ?? 'gray'">Invoice: {{ $invoice->status?->label() }}</x-ui.badge>
        @if ($submission)
            <x-ui.badge :variant="$submission->status?->color() ?? 'gray'">{{ $submission->status?->label() }}</x-ui.badge>
        @endif
    </div>

    <div class="grid gap-6 xl:grid-cols-12">
        <div class="space-y-6 xl:col-span-7">
            <x-ui.card title="Ringkasan Invoice" :subtitle="$invoice->invoice_number">
                <div class="ds-grid-2 text-sm">
                    <div>
                        <p class="text-xs text-text-secondary">Nomor Registrasi</p>
                        <p class="font-medium">{{ $application?->displayNumber() }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-text-secondary">Nomor Invoice</p>
                        <p class="font-medium">{{ $invoice->invoice_number }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-text-secondary">Nama Pemohon</p>
                        <p class="font-medium">{{ $application?->applicant?->full_name }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-text-secondary">Jenis Layanan</p>
                        <p class="font-medium">{{ $application?->service?->name }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-text-secondary">Total Tagihan</p>
                        <p class="text-base font-semibold text-primary">{{ $invoice->formattedTotal() }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-text-secondary">Batas Waktu Pembayaran</p>
                        <p class="font-semibold text-warning">{{ $invoice->due_at?->format('d/m/Y H:i') }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-text-secondary">Status Invoice</p>
                        <x-ui.badge :variant="$invoice->status?->color()">{{ $invoice->status?->label() }}</x-ui.badge>
                    </div>
                    <div>
                        <p class="text-xs text-text-secondary">Status Permohonan</p>
                        <x-ui.badge :variant="$application?->status?->color()">{{ $application?->status?->label() }}</x-ui.badge>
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
                            <span>Total Tagihan</span>
                            <span class="text-primary">{{ $invoice->formattedTotal() }}</span>
                        </li>
                    </ul>
                </div>
            </x-ui.card>

            <x-ui.card title="Rekening Tujuan">
                <div class="ds-grid-2 text-sm">
                    <div>
                        <p class="text-xs text-text-secondary">Nama Bank</p>
                        <p class="font-medium">{{ $invoice->bankAccount?->bank_name }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-text-secondary">Rekening Tujuan</p>
                        <p class="font-semibold tracking-wide">{{ $invoice->bankAccount?->account_number }}</p>
                    </div>
                    <div class="md:col-span-2">
                        <p class="text-xs text-text-secondary">Atas Nama</p>
                        <p class="font-medium">{{ $invoice->bankAccount?->account_holder }}</p>
                    </div>
                </div>
            </x-ui.card>

            @if ($canUpload)
                <x-ui.card
                    title="{{ $reuploadOnly ? 'Upload Ulang Bukti Pembayaran' : 'Konfirmasi & Unggah Bukti Pembayaran' }}"
                    subtitle="{{ $reuploadOnly ? 'Ganti bukti pembayaran sesuai catatan petugas. Data transfer sebelumnya tetap tersimpan.' : 'Lengkapi data transfer lalu unggah bukti bayar.' }}"
                >
                    <form wire:submit="submit" novalidate class="space-y-5">
                        @if ($reuploadOnly && $submission?->verification_notes)
                            <x-ui.alert type="warning" title="Catatan petugas">
                                {{ $submission->verification_notes }}
                            </x-ui.alert>
                        @endif

                        @if ($reuploadOnly)
                            <div class="ds-grid-2 text-sm">
                                <div>
                                    <p class="text-xs text-text-secondary">Tanggal Transfer</p>
                                    <p class="font-medium">{{ $submission?->transfer_date?->format('d/m/Y') }}</p>
                                </div>
                                <div>
                                    <p class="text-xs text-text-secondary">Nominal Transfer</p>
                                    <p class="font-semibold">{{ $submission?->formattedAmount() }}</p>
                                </div>
                                <div>
                                    <p class="text-xs text-text-secondary">Bank Pengirim</p>
                                    <p class="font-medium">{{ $submission?->sender_bank }}</p>
                                </div>
                                <div>
                                    <p class="text-xs text-text-secondary">Pemilik Rekening</p>
                                    <p class="font-medium">{{ $submission?->sender_account_name }}</p>
                                </div>
                            </div>
                        @else
                            <div class="ds-grid-2">
                                <x-ui.input
                                    label="Tanggal Transfer"
                                    type="date"
                                    wire:model="transfer_date"
                                    required
                                    :error="$errors->first('transfer_date')"
                                />
                                <x-ui.input
                                    label="Nominal Transfer"
                                    type="number"
                                    min="1"
                                    wire:model="transfer_amount"
                                    required
                                    :error="$errors->first('transfer_amount')"
                                />
                                <x-ui.input
                                    label="Nama Bank Pengirim"
                                    wire:model="sender_bank"
                                    required
                                    :error="$errors->first('sender_bank')"
                                />
                                <x-ui.input
                                    label="Nama Pemilik Rekening Pengirim"
                                    wire:model="sender_account_name"
                                    required
                                    :error="$errors->first('sender_account_name')"
                                />
                            </div>

                            <x-ui.textarea
                                label="Catatan (Opsional)"
                                wire:model="notes"
                                rows="3"
                                :error="$errors->first('notes')"
                            />
                        @endif

                        @if ($reuploadOnly && $submission && filled($submission->proof_path))
                            <div class="rounded-[var(--radius-lg)] border border-border bg-slate-50 p-4 text-sm dark:bg-slate-900">
                                <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-text-secondary">Bukti Saat Ini (akan menjadi riwayat)</p>
                                <p class="font-medium">{{ $submission->proof_original_name }}</p>
                                <p class="text-xs text-text-secondary">{{ $submission->formattedProofSize() }} · versi {{ $submission->current_version }}</p>
                            </div>
                        @endif

                        <div>
                            <x-ui.file-upload
                                label="{{ $reuploadOnly ? 'Bukti Pembayaran Baru' : 'Bukti Pembayaran' }}"
                                wire:model="proof"
                                accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf"
                                :max-size-mb="$proofMaxMb"
                                :required="! $hasStoredProof || $reuploadOnly"
                                :hint="'Format JPG, JPEG, PNG, atau PDF. Maksimal '.$proofMaxMb.' MB.'"
                                :error="$errors->first('proof')"
                            />
                            <div wire:loading wire:target="proof" class="mt-2 text-xs text-text-secondary">Mengunggah file...</div>
                        </div>

                        @if ($proof)
                            <div class="rounded-[var(--radius-lg)] border border-border bg-slate-50 p-4 text-sm dark:bg-slate-900">
                                <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-text-secondary">Preview File Baru</p>
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div>
                                        <p class="font-medium">{{ $proof->getClientOriginalName() }}</p>
                                        <p class="text-xs text-text-secondary">
                                            {{ number_format($proof->getSize() / 1024, 1) }} KB · Belum dikirim
                                        </p>
                                    </div>
                                    <x-ui.button type="button" size="sm" variant="ghost" wire:click="clearSelectedProof">Batalkan file</x-ui.button>
                                </div>
                                @if (str_starts_with((string) $proof->getMimeType(), 'image/'))
                                    <img src="{{ $proof->temporaryUrl() }}" alt="Preview bukti" class="mt-3 max-h-64 rounded-[var(--radius-md)] object-contain" />
                                @endif
                            </div>
                        @elseif ($hasStoredProof && $submission)
                            <div class="rounded-[var(--radius-lg)] border border-border bg-slate-50 p-4 text-sm dark:bg-slate-900">
                                <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-text-secondary">Bukti Terunggah</p>
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div>
                                        <p class="font-medium">{{ $submission->proof_original_name }}</p>
                                        <p class="text-xs text-text-secondary">
                                            {{ $submission->formattedProofSize() }}
                                            · {{ $submission->submitted_at?->format('d/m/Y H:i') }}
                                        </p>
                                    </div>
                                    <div class="flex flex-wrap gap-2">
                                        <x-ui.button type="button" size="sm" variant="outline" :href="$submission->proofUrl()" target="_blank">Lihat</x-ui.button>
                                        <x-ui.button type="button" size="sm" variant="ghost" wire:click="markProofForRemoval">Ganti</x-ui.button>
                                        <x-ui.button type="button" size="sm" variant="danger" wire:click="deleteProof" wire:confirm="Hapus bukti saat ini? Versi lama tetap tersimpan.">Hapus</x-ui.button>
                                    </div>
                                </div>
                                @if ($submission->isImage())
                                    <img src="{{ $submission->proofUrl() }}" alt="Bukti pembayaran" class="mt-3 max-h-64 rounded-[var(--radius-md)] object-contain" />
                                @elseif ($submission->isPdf())
                                    <p class="mt-3 text-xs text-text-secondary">File PDF — buka melalui tombol Lihat.</p>
                                @endif
                            </div>
                        @elseif ($removeProof)
                            <x-ui.alert type="warning" title="Bukti dihapus dari form">
                                Unggah file bukti baru sebelum mengirim konfirmasi.
                            </x-ui.alert>
                        @endif

                        <div class="flex flex-wrap justify-end gap-3">
                            <x-ui.button type="submit" icon="heroicon-o-paper-airplane" wire:loading.attr="disabled">
                                <span wire:loading.remove wire:target="submit">
                                    {{ $reuploadOnly ? 'Kirim Bukti Baru' : 'Kirim Bukti Pembayaran' }}
                                </span>
                                <span wire:loading wire:target="submit">Mengirim...</span>
                            </x-ui.button>
                        </div>
                    </form>
                </x-ui.card>
            @elseif ($submission)
                <x-ui.card title="Bukti Pembayaran">
                    <div class="space-y-3 text-sm">
                        <div class="ds-grid-2">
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
                        </div>
                        @if ($submission->notes)
                            <div>
                                <p class="text-xs text-text-secondary">Catatan</p>
                                <p class="whitespace-pre-line">{{ $submission->notes }}</p>
                            </div>
                        @endif
                        @if (filled($submission->proof_path))
                            <div class="rounded-[var(--radius-lg)] border border-border p-4">
                                <p class="font-medium">{{ $submission->proof_original_name }}</p>
                                <p class="text-xs text-text-secondary">
                                    {{ $submission->formattedProofSize() }} · {{ $submission->submitted_at?->format('d/m/Y H:i') }}
                                </p>
                                <div class="mt-3">
                                    <x-ui.button size="sm" variant="outline" :href="$submission->proofUrl()" target="_blank">Lihat Bukti</x-ui.button>
                                </div>
                                @if ($submission->isImage())
                                    <img src="{{ $submission->proofUrl() }}" alt="Bukti pembayaran" class="mt-3 max-h-72 rounded-[var(--radius-md)] object-contain" />
                                @endif
                            </div>
                        @endif
                    </div>
                </x-ui.card>
            @else
                <x-ui.empty-state
                    title="Belum dapat mengunggah bukti"
                    description="Invoice ini tidak dalam status yang memungkinkan unggah bukti pembayaran."
                    icon="heroicon-o-lock-closed"
                />
            @endif
        </div>

        <div class="space-y-6 xl:col-span-5">
            <x-ui.card title="Kartu Pembayaran">
                <div class="space-y-3 text-sm">
                    <div class="flex justify-between gap-3">
                        <span class="text-text-secondary">Total Tagihan</span>
                        <span class="font-semibold">{{ $invoice->formattedTotal() }}</span>
                    </div>
                    @if ($submission)
                        <div class="flex justify-between gap-3">
                            <span class="text-text-secondary">Nominal Transfer</span>
                            <span class="font-semibold">{{ $submission->formattedAmount() }}</span>
                        </div>
                        <div class="flex justify-between gap-3">
                            <span class="text-text-secondary">Tanggal Upload</span>
                            <span>{{ $submission->submitted_at?->format('d/m/Y H:i') }}</span>
                        </div>
                    @endif
                    <div class="flex justify-between gap-3">
                        <span class="text-text-secondary">Rekening</span>
                        <span class="text-right">{{ $invoice->bankAccount?->bank_name }} · {{ $invoice->bankAccount?->account_number }}</span>
                    </div>
                </div>
            </x-ui.card>

            <x-ui.card title="Timeline Status">
                @if (count($timeline))
                    <x-ui.timeline :items="$timeline" />
                @else
                    <x-ui.empty-state title="Belum ada timeline" icon="heroicon-o-clock" />
                @endif
            </x-ui.card>

            <x-ui.card title="Riwayat Upload" subtitle="Versioning bukti pembayaran">
                @if ($versions->count())
                    <ul class="space-y-3">
                        @foreach ($versions as $version)
                            <li class="border-b border-border pb-3 last:border-0 last:pb-0" wire:key="pv-ver-{{ $version->id }}">
                                <p class="text-sm font-medium">Versi {{ $version->version_number }} · {{ $version->proof_original_name }}</p>
                                <p class="text-xs text-text-secondary">
                                    {{ $version->formattedProofSize() }} · {{ $version->uploaded_at?->format('d/m/Y H:i') }}
                                </p>
                                <x-ui.button class="mt-2" size="sm" variant="ghost" :href="$version->proofUrl()" target="_blank">Lihat</x-ui.button>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <x-ui.empty-state title="Belum ada versi lama" description="Riwayat muncul setelah bukti diganti." icon="heroicon-o-clock" />
                @endif
            </x-ui.card>
        </div>
    </div>
</div>
