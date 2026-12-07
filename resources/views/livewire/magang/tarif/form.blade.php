<div>
    @php
        $existing = $peserta->tagihanAktif;
        $verified = $peserta->status === \App\Support\Enums\MagangPesertaStatus::Verified;
        $rupiah = fn ($value) => \App\Models\Magang\MagangTagihan::rupiah($value);
        $info = [
            'Nomor Registrasi' => $peserta->registration_number,
            'Nama' => $peserta->full_name,
            'Institusi' => $peserta->suratMasuk?->campus?->name,
            'Program Studi' => $peserta->studyProgram?->name,
            'Jenjang' => $peserta->educationLevel?->name,
            'Tanggal Verifikasi' => $peserta->verified_at?->translatedFormat('d F Y H:i'),
        ];
    @endphp

    <x-layout.page-header
        title="Penetapan Tarif"
        :description="$peserta->full_name.' · '.$peserta->registration_number"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Penetapan Tarif', 'url' => route('magang.tarif.index')],
            ['label' => $peserta->registration_number],
        ]"
    >
        <x-slot:actions>
            <x-ui.button variant="outline" icon="heroicon-o-arrow-left" :href="route('magang.tarif.index')" wire:navigate>Kembali</x-ui.button>
        </x-slot:actions>
    </x-layout.page-header>

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="min-w-0 space-y-6 xl:col-span-2">
            <x-ui.card title="Informasi Peserta">
                <x-slot:actions>
                    <x-ui.badge :variant="$peserta->status?->color() ?? 'gray'">{{ $peserta->status?->label() }}</x-ui.badge>
                </x-slot:actions>
                <dl class="grid gap-4 sm:grid-cols-2">
                    @foreach ($info as $label => $value)
                        <div>
                            <dt class="text-xs text-text-secondary">{{ $label }}</dt>
                            <dd class="mt-0.5 text-sm font-medium">{{ filled($value) ? $value : '—' }}</dd>
                        </div>
                    @endforeach
                </dl>
            </x-ui.card>

            @if ($existing)
                <x-ui.alert type="info" title="Tarif sudah ditetapkan">
                    Invoice {{ $existing->invoice_number }} ({{ $existing->formattedAmount() }}) berstatus {{ $existing->status->label() }}.
                    Untuk mengubah tarif, batalkan invoice tersebut terlebih dahulu.
                    <div class="mt-3"><x-ui.button size="sm" icon="heroicon-o-document-text" :href="route('magang.tagihan.show', $existing)" wire:navigate>Lihat Tagihan</x-ui.button></div>
                </x-ui.alert>
            @elseif (! $verified)
                <x-ui.alert type="warning" title="Belum dapat ditetapkan">Tarif hanya dapat ditetapkan untuk peserta yang berstatus Lolos Verifikasi.</x-ui.alert>
            @else
                <x-ui.card title="Pilih Tarif" subtitle="Tarif aktif kategori Magang yang berlaku hari ini dari Master Tarif.">
                    @if ($tariffs->isEmpty())
                        <x-ui.empty-state title="Belum ada tarif Magang yang berlaku" description="Tambahkan tarif kategori Magang yang aktif pada Master Tarif." icon="heroicon-o-banknotes">
                            @if ($canManageMaster)
                                <x-slot:actions>
                                    <x-ui.button size="sm" icon="heroicon-o-plus" :href="route('master-data.tariffs', ['kategori' => 'internship'])" wire:navigate>Buka Master Tarif</x-ui.button>
                                </x-slot:actions>
                            @endif
                        </x-ui.empty-state>
                    @else
                        <div class="space-y-5">
                            <x-ui.select label="Master Tarif" wire:model.live="tariff_id" required :error="$errors->first('tariff_id')">
                                <option value="">Pilih tarif magang</option>
                                @foreach ($tariffs as $tariff)
                                    <option value="{{ $tariff->id }}">{{ $tariff->code }} — {{ $tariff->name }} ({{ $tariff->formattedAmount() }})</option>
                                @endforeach
                            </x-ui.select>

                            @if ($selected)
                                <div class="grid gap-4 rounded-xl border border-border bg-slate-50 p-4 sm:grid-cols-2 dark:border-slate-700 dark:bg-slate-800/40">
                                    <div>
                                        <p class="text-xs text-text-secondary">Kode Tarif</p>
                                        <p class="mt-0.5 text-sm font-semibold">{{ $selected->code ?? '—' }}</p>
                                    </div>
                                    <div>
                                        <p class="text-xs text-text-secondary">Nama Tarif</p>
                                        <p class="mt-0.5 text-sm font-semibold">{{ $selected->name }}</p>
                                    </div>
                                    <div>
                                        <p class="text-xs text-text-secondary">Nominal Master</p>
                                        <p class="mt-0.5 text-lg font-bold text-primary">{{ $selected->formattedAmount() }}</p>
                                    </div>
                                    <div>
                                        <p class="text-xs text-text-secondary">Rekening</p>
                                        @if ($selected->bankAccount)
                                            <p class="mt-0.5 text-sm font-semibold">{{ $selected->bankAccount->bank_name }} · {{ $selected->bankAccount->account_number }}</p>
                                            <p class="text-xs text-text-secondary">a.n. {{ $selected->bankAccount->account_holder }}</p>
                                        @else
                                            <p class="mt-0.5 text-sm text-text-secondary">Rekening default dari Master Rekening</p>
                                        @endif
                                    </div>
                                    @if (filled($selected->notes))
                                        <div class="sm:col-span-2">
                                            <p class="text-xs text-text-secondary">Keterangan</p>
                                            <p class="mt-0.5 text-sm">{{ $selected->notes }}</p>
                                        </div>
                                    @endif
                                </div>

                                @if ($canOverride)
                                    <div class="rounded-xl border border-amber-200 p-4 dark:border-amber-900">
                                        <label class="flex cursor-pointer items-start gap-3">
                                            <input type="checkbox" wire:model.live="override" class="mt-1 h-4 w-4 rounded border-border text-primary focus:ring-primary/30">
                                            <span>
                                                <span class="block text-sm font-semibold">Ubah nominal (override)</span>
                                                <span class="block text-xs text-text-secondary">Hanya untuk kondisi khusus. Nominal master, nominal transaksi, alasan, petugas, dan waktu akan dicatat.</span>
                                            </span>
                                        </label>
                                        @if ($override)
                                            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                                                <x-ui.input label="Nominal Transaksi (Rp)" type="number" min="0" step="1" wire:model.live.debounce.400ms="amount" required :error="$errors->first('amount')" />
                                                <div class="sm:col-span-2">
                                                    <x-ui.textarea label="Alasan Perubahan Nominal" wire:model="override_reason" :rows="3" required :error="$errors->first('override_reason')" />
                                                </div>
                                            </div>
                                        @endif
                                    </div>
                                @endif

                                <x-ui.textarea label="Catatan (opsional)" wire:model="notes" :rows="2" hint="Ditampilkan pada invoice." :error="$errors->first('notes')" />
                            @endif
                        </div>
                    @endif
                </x-ui.card>
            @endif
        </div>

        <div class="min-w-0 space-y-6">
            <x-ui.card title="Ringkasan Penetapan">
                <dl class="space-y-3 text-sm">
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-text-secondary">Status Verifikasi</dt>
                        <dd><x-ui.badge :variant="$peserta->status?->color() ?? 'gray'">{{ $peserta->status?->label() }}</x-ui.badge></dd>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-text-secondary">Tarif</dt>
                        <dd class="text-right font-medium">{{ $selected?->name ?? '—' }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-text-secondary">Nominal Master</dt>
                        <dd class="font-medium">{{ $selected ? $selected->formattedAmount() : '—' }}</dd>
                    </div>
                    @if ($override && $selected)
                        <div class="flex items-center justify-between gap-2">
                            <dt class="text-text-secondary">Nominal Transaksi</dt>
                            <dd class="font-medium text-amber-600">{{ is_numeric($amount) ? $rupiah($amount) : '—' }}</dd>
                        </div>
                    @endif
                    <div class="flex items-center justify-between gap-2 border-t border-border pt-3 dark:border-slate-800">
                        <dt class="font-semibold">Total Invoice</dt>
                        <dd class="text-lg font-bold text-primary">{{ $selected ? $rupiah($finalAmount) : '—' }}</dd>
                    </div>
                </dl>
                <p class="mt-3 text-xs text-text-secondary">
                    Invoice diterbitkan otomatis dengan jatuh tempo {{ (int) config('diklat.magang.invoice.payment_due_days', 7) }} hari. Nominal dan rekening disimpan sebagai snapshot.
                </p>
                @if (! $existing && $verified && $tariffs->isNotEmpty())
                    <div class="mt-4">
                        <x-ui.button class="w-full" icon="heroicon-o-document-check" wire:click="confirm" wireTarget="confirm" :disabled="! $selected">Tetapkan Tarif & Terbitkan Invoice</x-ui.button>
                    </div>
                @endif
            </x-ui.card>
        </div>
    </div>

    {{-- Konfirmasi --}}
    <div x-data="{ open: @entangle('showConfirm') }" x-cloak>
        <template x-teleport="body">
            <div x-show="open" x-transition.opacity class="fixed inset-0 z-[var(--ds-z-modal)] flex items-end justify-center p-4 sm:items-center" role="dialog" aria-modal="true">
                <div class="ds-overlay" @click="open = false"></div>
                <div class="relative z-20 w-full max-w-md" @click.stop>
                    <div class="ds-card overflow-hidden shadow-elevated">
                        <div class="border-b border-border/80 px-5 py-4 dark:border-slate-800">
                            <h2 class="text-lg font-semibold">Konfirmasi Penetapan Tarif</h2>
                        </div>
                        <div class="space-y-3 px-5 py-4 text-sm">
                            <p>Tetapkan tarif untuk <strong>{{ $peserta->full_name }}</strong> ({{ $peserta->registration_number }})?</p>
                            <div class="rounded-lg bg-slate-50 p-3 dark:bg-slate-800/50">
                                <p>{{ $selected?->code }} — {{ $selected?->name }}</p>
                                <p class="mt-1 text-lg font-bold text-primary">{{ $selected ? $rupiah($finalAmount) : '—' }}</p>
                                @if ($override)<p class="text-xs text-amber-600">Override dari {{ $selected?->formattedAmount() }}</p>@endif
                            </div>
                            <p class="text-xs text-text-secondary">Invoice akan diterbitkan dan email dikirim ke peserta serta akun portal permohonan.</p>
                        </div>
                        <div class="flex justify-end gap-2 border-t border-border/80 px-5 py-4 dark:border-slate-800">
                            <x-ui.button variant="ghost" x-on:click="open = false">Batal</x-ui.button>
                            <x-ui.button icon="heroicon-o-check" wire:click="save" wireTarget="save">Ya, Terbitkan Invoice</x-ui.button>
                        </div>
                    </div>
                </div>
            </div>
        </template>
    </div>
</div>
