<div>
    <x-layout.page-header
        :title="$title"
        :description="$description"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Penetapan Tarif', 'url' => route('tariff.index')],
            ['label' => $application->displayNumber()],
        ]"
    >
        <x-slot:actions>
            <x-ui.button variant="outline" :href="route('tariff.index')">Kembali</x-ui.button>
            @if ($canDetermine)
                <x-ui.button icon="heroicon-o-banknotes" wire:click="openDrawer">Tetapkan Tarif</x-ui.button>
            @endif
            @if ($application->invoice)
                <x-ui.button
                    variant="secondary"
                    :href="route('payments.show', $application->invoice)"
                    wire:navigate
                >
                    Lihat Invoice / Pembayaran
                </x-ui.button>
            @endif
        </x-slot:actions>
    </x-layout.page-header>

    <div class="mb-6 flex flex-wrap items-center gap-3">
        <x-ui.badge :variant="$application->status?->color() ?? 'gray'" size="lg">{{ $application->status?->label() }}</x-ui.badge>
        @if ($application->invoice)
            <x-ui.badge :variant="$application->invoice->status?->color() ?? 'gray'">
                Invoice: {{ $application->invoice->status?->label() }}
            </x-ui.badge>
            <span class="text-sm font-semibold text-primary">{{ $application->invoice->formattedTotal() }}</span>
        @endif
    </div>

    <div class="grid gap-6 xl:grid-cols-12">
        <div class="space-y-6 xl:col-span-5">
            <x-ui.card title="Informasi Pemohon">
                <div class="space-y-3 text-sm">
                    <div>
                        <p class="text-xs text-text-secondary">Nama</p>
                        <p class="font-medium">{{ $application->applicant?->full_name }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-text-secondary">Kampus / Prodi</p>
                        <p class="font-medium">{{ $application->applicant?->campus?->name }} · {{ $application->applicant?->studyProgram?->name }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-text-secondary">Kontak</p>
                        <p class="font-medium">{{ $application->applicant?->email }} · {{ $application->applicant?->phone }}</p>
                    </div>
                </div>
            </x-ui.card>

            <x-ui.card title="Informasi Permohonan">
                <div class="space-y-3 text-sm">
                    <div>
                        <p class="text-xs text-text-secondary">Nomor Registrasi</p>
                        <p class="font-medium">{{ $application->displayNumber() }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-text-secondary">Jenis Layanan</p>
                        <p class="font-medium">{{ $application->service?->name }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-text-secondary">Judul / Tujuan</p>
                        <p class="font-medium">{{ $application->title }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-text-secondary">Lolos Verifikasi</p>
                        <p class="font-medium">{{ $application->verification_completed_at?->format('d/m/Y H:i') ?? '—' }}</p>
                    </div>
                </div>
            </x-ui.card>

            <x-ui.card title="Ringkasan Hasil Verifikasi">
                <ul class="space-y-3">
                    @foreach ($verificationSummary as $item)
                        <li class="flex items-start justify-between gap-3 border-b border-border pb-3 last:border-0 last:pb-0">
                            <div>
                                <p class="text-sm font-medium">{{ $item['name'] }}</p>
                                @if ($item['notes'])
                                    <p class="text-xs text-text-secondary">{{ $item['notes'] }}</p>
                                @endif
                            </div>
                            <x-ui.badge :variant="$item['color']">{{ $item['status'] }}</x-ui.badge>
                        </li>
                    @endforeach
                </ul>
            </x-ui.card>
        </div>

        <div class="space-y-6 xl:col-span-7">
            @if ($application->invoice)
                <x-ui.card title="Invoice" subtitle="{{ $application->invoice->invoice_number }}">
                    <div class="ds-grid-2 text-sm">
                        <div>
                            <p class="text-xs text-text-secondary">Total Pembayaran</p>
                            <p class="text-lg font-semibold text-primary">{{ $application->invoice->formattedTotal() }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-text-secondary">Status Invoice</p>
                            <x-ui.badge :variant="$application->invoice->status?->color()">{{ $application->invoice->status?->label() }}</x-ui.badge>
                        </div>
                        <div>
                            <p class="text-xs text-text-secondary">Tanggal Penetapan</p>
                            <p class="font-medium">{{ $application->invoice->issued_at?->format('d/m/Y H:i') }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-text-secondary">Batas Pembayaran</p>
                            <p class="font-medium">{{ $application->invoice->due_at?->format('d/m/Y H:i') }}</p>
                        </div>
                        <div class="md:col-span-2">
                            <p class="text-xs text-text-secondary">Rekening Tujuan</p>
                            <p class="font-medium">
                                {{ $application->invoice->bankAccount?->bank_name }}
                                — {{ $application->invoice->bankAccount?->account_number }}
                                a.n. {{ $application->invoice->bankAccount?->account_holder }}
                            </p>
                        </div>
                        <div class="md:col-span-2">
                            <p class="mb-2 text-xs text-text-secondary">Rincian Biaya</p>
                            <ul class="space-y-1">
                                <li class="flex justify-between gap-3">
                                    <span>Biaya administrasi</span>
                                    <span>{{ $application->invoice->formattedBase() }}</span>
                                </li>
                                @foreach ($application->invoice->additionalFeeRows() as $fee)
                                    <li class="flex justify-between gap-3">
                                        <span>{{ $fee['name'] }}</span>
                                        <span>{{ $fee['formatted'] }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                        @if ($application->invoice->payment_notes)
                            <div class="md:col-span-2">
                                <p class="text-xs text-text-secondary">Catatan Pembayaran</p>
                                <p class="font-medium whitespace-pre-line">{{ $application->invoice->payment_notes }}</p>
                            </div>
                        @endif
                    </div>
                </x-ui.card>
            @else
                <x-ui.card title="Belum Ada Invoice">
                    <x-ui.empty-state
                        title="Tarif belum ditetapkan"
                        description="Gunakan tombol Tetapkan Tarif untuk memilih tarif, rekening, dan menerbitkan invoice."
                        icon="heroicon-o-document-text"
                    >
                        @if ($canDetermine)
                            <x-slot:actions>
                                <x-ui.button wire:click="openDrawer">Tetapkan Tarif</x-ui.button>
                            </x-slot:actions>
                        @endif
                    </x-ui.empty-state>
                </x-ui.card>
            @endif

            <x-ui.card title="Timeline">
                @php
                    $timeline = $application->activities->take(10)->map(fn ($activity) => [
                        'title' => $activity->title,
                        'description' => $activity->description,
                        'time' => $activity->occurred_at?->format('d/m/Y H:i'),
                        'status' => in_array($activity->type?->value, ['invoice_created', 'tariff_set', 'verification_approved'], true)
                            ? 'current'
                            : 'completed',
                    ])->all();
                @endphp
                @if (count($timeline))
                    <x-ui.timeline :items="$timeline" />
                @else
                    <x-ui.empty-state title="Belum ada timeline" icon="heroicon-o-clock" />
                @endif
            </x-ui.card>

            <x-ui.card title="Riwayat Verifikasi & Aktivitas">
                <ul class="max-h-96 space-y-3 overflow-y-auto">
                    @forelse ($application->activities as $activity)
                        <li class="border-b border-border pb-3 last:border-0 last:pb-0">
                            <p class="text-sm font-medium">{{ $activity->title }}</p>
                            <p class="text-xs text-text-secondary">{{ $activity->description }}</p>
                            <p class="mt-1 text-xs text-text-secondary">
                                {{ $activity->occurred_at?->format('d/m/Y H:i') }}
                                @if ($activity->performer) · {{ $activity->performer->name }} @endif
                            </p>
                        </li>
                    @empty
                        <li class="text-sm text-text-secondary">Belum ada riwayat.</li>
                    @endforelse
                </ul>
            </x-ui.card>
        </div>
    </div>

    {{-- Drawer penetapan tarif --}}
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
                        <h2 class="text-lg font-semibold">Penetapan Tarif</h2>
                        <p class="text-xs text-text-secondary">Invoice akan dibuat otomatis setelah konfirmasi.</p>
                    </div>

                    <div class="flex-1 space-y-4 overflow-y-auto px-5 py-4">
                        @if (! $confirming)
                            <x-ui.select label="Tarif dari Master" wire:model.live="tariff_id" required :error="$errors->first('tariff_id')">
                                <option value="">Pilih tarif</option>
                                @foreach ($tariffs as $tariff)
                                    <option value="{{ $tariff->id }}">
                                        Rp {{ number_format((float) $tariff->amount, 0, ',', '.') }}
                                        — berlaku {{ $tariff->effective_date?->format('d/m/Y') }}
                                    </option>
                                @endforeach
                            </x-ui.select>

                            <x-ui.input label="Nominal Dasar (Master)" wire:model="base_amount" type="number" disabled />
                            <x-ui.input label="Nominal Akhir" wire:model.live="final_base_amount" type="number" min="0" step="1000" required :error="$errors->first('final_base_amount')" />

                            @if ($isAdjusted)
                                <x-ui.textarea label="Alasan Perubahan Nominal" wire:model="adjustment_reason" required :rows="3" :error="$errors->first('adjustment_reason')" />
                            @endif

                            <div>
                                <div class="mb-2 flex items-center justify-between">
                                    <p class="ds-label">Biaya Lain (opsional)</p>
                                    <x-ui.button type="button" size="sm" variant="outline" wire:click="addFee">Tambah</x-ui.button>
                                </div>
                                @foreach ($additional_fees as $index => $fee)
                                    <div class="mb-2 grid grid-cols-5 gap-2" wire:key="fee-{{ $index }}">
                                        <div class="col-span-3">
                                            <x-ui.input placeholder="Nama biaya" wire:model.live="additional_fees.{{ $index }}.name" />
                                        </div>
                                        <div class="col-span-2 flex gap-1">
                                            <x-ui.input type="number" min="0" placeholder="Nominal" wire:model.live="additional_fees.{{ $index }}.amount" />
                                            <x-ui.button type="button" size="sm" variant="ghost" wire:click="removeFee({{ $index }})">×</x-ui.button>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <x-ui.select label="Rekening Tujuan" wire:model.live="bank_account_id" required :error="$errors->first('bank_account_id')">
                                <option value="">Pilih rekening aktif</option>
                                @foreach ($bankAccounts as $account)
                                    <option value="{{ $account->id }}">
                                        {{ $account->bank_name }} — {{ $account->account_number }} a.n. {{ $account->account_holder }}
                                    </option>
                                @endforeach
                            </x-ui.select>

                            <x-ui.textarea label="Catatan Pembayaran" wire:model="payment_notes" :rows="3" />

                            <div class="rounded-[var(--radius-lg)] border border-border bg-slate-50 p-4 dark:bg-slate-900">
                                <p class="text-xs text-text-secondary">Total Pembayaran</p>
                                <p class="text-xl font-semibold text-primary">Rp {{ number_format($computedTotal, 0, ',', '.') }}</p>
                                <p class="mt-1 text-xs text-text-secondary">
                                    Batas bayar: {{ now()->addDays((int) config('diklat.invoice.payment_due_days', 7))->format('d/m/Y') }}
                                </p>
                            </div>
                        @else
                            <x-ui.alert type="warning" title="Konfirmasi penetapan tarif">
                                Invoice akan dibuat dan status permohonan berubah menjadi Menunggu Pembayaran. Email akan dikirim ke pemohon.
                            </x-ui.alert>
                            <div class="space-y-2 text-sm">
                                <p><span class="text-text-secondary">Total:</span> <strong>Rp {{ number_format($computedTotal, 0, ',', '.') }}</strong></p>
                                <p><span class="text-text-secondary">Rekening:</span>
                                    {{ $bankAccounts->firstWhere('id', $bank_account_id)?->bank_name }}
                                    {{ $bankAccounts->firstWhere('id', $bank_account_id)?->account_number }}
                                </p>
                            </div>
                        @endif
                    </div>

                    <div class="flex justify-end gap-2 border-t border-border px-5 py-4 dark:border-slate-800">
                        <x-ui.button variant="ghost" wire:click="closeDrawer">Batal</x-ui.button>
                        @if (! $confirming)
                            <x-ui.button wire:click="prepareConfirm">Lanjut</x-ui.button>
                        @else
                            <x-ui.button variant="outline" wire:click="$set('confirming', false)">Kembali</x-ui.button>
                            <x-ui.button wire:click="submit" wire:loading.attr="disabled">Konfirmasi & Buat Invoice</x-ui.button>
                        @endif
                    </div>
                </div>
            </div>
        </template>
    </div>
</div>
