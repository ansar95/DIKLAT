<div>
    <x-layout.page-header
        :title="$title"
        :description="$description"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Surat Saya', 'url' => route('letters.mine')],
            ['label' => $letter->letter_number],
        ]"
    >
        <x-slot:actions>
            <x-ui.button variant="outline" :href="route('letters.mine')" wire:navigate>Kembali</x-ui.button>
            <x-ui.button variant="secondary" :href="$letter->pdfUrl()" target="_blank">Buka di Tab Baru</x-ui.button>
            <x-ui.button icon="heroicon-o-arrow-down-tray" :href="$letter->downloadUrl()">Unduh PDF</x-ui.button>
        </x-slot:actions>
    </x-layout.page-header>

    <div class="mb-6 flex flex-wrap items-center gap-3">
        <x-ui.badge :variant="$letter->typeColor()" size="lg">{{ $letter->typeLabel() }}</x-ui.badge>
        <x-ui.badge :variant="$letter->status?->color() ?? 'gray'" size="lg">{{ $letter->status?->label() }}</x-ui.badge>
        <x-ui.badge :variant="$application?->status?->color() ?? 'gray'">{{ $application?->status?->label() }}</x-ui.badge>
        <span class="text-sm text-text-secondary">{{ $application?->service?->name }} · {{ $application?->displayNumber() }}</span>
    </div>

    <div class="grid gap-6 xl:grid-cols-12">
        <div class="xl:col-span-8">
            <x-ui.card title="Preview {{ $letter->typeLabel() }}" subtitle="{{ $letter->letter_number }}">
                <iframe
                    src="{{ $letter->pdfUrl() }}"
                    class="h-[70vh] w-full rounded-[var(--radius-md)] border border-border bg-white"
                    title="Preview {{ strtolower($letter->typeLabel()) }}"
                ></iframe>
            </x-ui.card>
        </div>

        <div class="space-y-6 xl:col-span-4">
            <x-ui.card title="Informasi Surat">
                <div class="space-y-3 text-sm">
                    <div class="flex justify-between gap-3">
                        <span class="text-text-secondary">Jenis Surat</span>
                        <span class="text-right font-medium">{{ $letter->typeLabel() }}</span>
                    </div>
                    <div class="flex justify-between gap-3">
                        <span class="text-text-secondary">Nomor Surat</span>
                        <span class="text-right font-semibold">{{ $letter->letter_number }}</span>
                    </div>
                    <div class="flex justify-between gap-3">
                        <span class="text-text-secondary">Tanggal Terbit</span>
                        <span>{{ $letter->issued_at?->format('d/m/Y H:i') }}</span>
                    </div>
                    <div class="flex justify-between gap-3">
                        <span class="text-text-secondary">Penandatangan</span>
                        <span class="text-right">{{ $letter->signatory?->name ?? '—' }}</span>
                    </div>
                    <div class="flex justify-between gap-3">
                        <span class="text-text-secondary">Jabatan</span>
                        <span class="text-right">{{ $letter->signatory?->position ?? '—' }}</span>
                    </div>
                    <div class="flex justify-between gap-3">
                        <span class="text-text-secondary">Diunduh</span>
                        <span>{{ number_format((int) $letter->download_count) }}×</span>
                    </div>
                </div>
            </x-ui.card>

            <x-ui.card title="Pengajuan Terkait">
                <div class="space-y-3 text-sm">
                    <div>
                        <p class="text-xs text-text-secondary">Nomor Registrasi</p>
                        <a href="{{ route('applications.show', $application) }}" class="font-medium text-primary hover:underline" wire:navigate>
                            {{ $application?->displayNumber() }}
                        </a>
                    </div>
                    <div>
                        <p class="text-xs text-text-secondary">Judul / Tujuan</p>
                        <p class="font-medium">{{ $application?->title }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-text-secondary">Jenis Layanan</p>
                        <p class="font-medium">{{ $application?->service?->name }}</p>
                    </div>
                </div>
            </x-ui.card>

            <x-ui.card title="Aksi">
                <div class="flex flex-col gap-2">
                    <x-ui.button class="w-full" icon="heroicon-o-arrow-down-tray" :href="$letter->downloadUrl()">
                        Unduh {{ $letter->typeLabel() }} (PDF)
                    </x-ui.button>
                    <x-ui.button class="w-full" variant="outline" :href="$letter->verificationUrl()" target="_blank">
                        Verifikasi Keaslian (QR)
                    </x-ui.button>
                </div>
            </x-ui.card>
        </div>
    </div>
</div>
