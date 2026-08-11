<div class="ds-stack-lg">
    <x-layout.page-header
        :title="$title"
        :description="$description"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'UI Kit'],
        ]"
    >
        <x-slot:actions>
            <x-ui.button variant="outline" icon="heroicon-o-bell" wire:click="notify('info')">
                Toast Info
            </x-ui.button>
            <x-ui.button icon="heroicon-o-check-circle" wire:click="notify('success')">
                Toast Sukses
            </x-ui.button>
        </x-slot:actions>
    </x-layout.page-header>

    <x-ui.tabs
        :tabs="[
            ['key' => 'foundations', 'label' => 'Foundations'],
            ['key' => 'actions', 'label' => 'Actions'],
            ['key' => 'forms', 'label' => 'Forms'],
            ['key' => 'data', 'label' => 'Data Display'],
            ['key' => 'feedback', 'label' => 'Feedback'],
            ['key' => 'overlays', 'label' => 'Overlays'],
        ]"
        active="foundations"
    >
        {{-- Foundations --}}
        <div x-show="active === 'foundations'" class="ds-stack-lg pt-6" x-cloak>
            <x-ui.card title="Color Palette" subtitle="80% putih · 15% maroon · 5% tosca">
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                    @foreach ([
                        ['Primary', 'bg-primary', '#6E0323'],
                        ['Secondary', 'bg-secondary', '#14B8B1'],
                        ['Success', 'bg-success', '#16A34A'],
                        ['Warning', 'bg-warning', '#F59E0B'],
                        ['Danger', 'bg-danger', '#DC2626'],
                        ['Background', 'bg-background border border-border', '#F8FAFC'],
                        ['Surface', 'bg-surface border border-border', '#FFFFFF'],
                        ['Border', 'bg-border', '#E5E7EB'],
                        ['Text Primary', 'bg-text-primary', '#111827'],
                        ['Text Secondary', 'bg-text-secondary', '#6B7280'],
                    ] as [$label, $class, $hex])
                        <div class="overflow-hidden rounded-[var(--radius-md)] border border-border dark:border-slate-800">
                            <div class="h-16 {{ $class }}"></div>
                            <div class="px-3 py-2">
                                <p class="text-sm font-semibold">{{ $label }}</p>
                                <p class="ds-caption font-mono">{{ $hex }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-ui.card>

            <x-ui.card title="Typography" subtitle="Plus Jakarta Sans">
                <div class="ds-stack">
                    <p class="ds-overline">Overline</p>
                    <p class="ds-heading-1">Heading 1 — Display</p>
                    <p class="ds-heading-2">Heading 2 — Page Title</p>
                    <p class="ds-heading-3">Heading 3 — Section</p>
                    <p class="ds-heading-4">Heading 4 — Card Title</p>
                    <p class="ds-body text-text-primary">Body — Teks konten utama untuk deskripsi dan formulir.</p>
                    <p class="ds-caption">Caption — Metadata, helper, dan label sekunder.</p>
                </div>
            </x-ui.card>

            <div class="ds-grid-4">
                <x-ui.statistic-card label="Total Pengajuan" value="128" change="+12%" trend="up" icon="heroicon-o-document-text" tone="primary" />
                <x-ui.statistic-card label="Dalam Review" value="24" change="Stabil" trend="neutral" icon="heroicon-o-clock" tone="warning" />
                <x-ui.statistic-card label="Surat Terbit" value="86" change="+8%" trend="up" icon="heroicon-o-envelope-open" tone="secondary" />
                <x-ui.statistic-card label="Ditolak" value="3" change="-2%" trend="down" icon="heroicon-o-x-circle" tone="danger" />
            </div>

            <x-ui.card title="Avatar & Badge">
                <div class="flex flex-wrap items-center gap-4">
                    <x-ui.avatar name="Andi Pratama" size="sm" status="online" />
                    <x-ui.avatar name="Siti Rahma" size="md" status="busy" />
                    <x-ui.avatar name="Budi Santoso" size="lg" status="offline" />
                    <x-ui.badge variant="primary">Primary</x-ui.badge>
                    <x-ui.badge variant="secondary" soft>Secondary</x-ui.badge>
                    <x-ui.badge variant="success">Success</x-ui.badge>
                    <x-ui.badge variant="warning">Warning</x-ui.badge>
                    <x-ui.badge variant="danger">Danger</x-ui.badge>
                    <x-ui.badge variant="gray">Gray</x-ui.badge>
                </div>
            </x-ui.card>
        </div>

        {{-- Actions --}}
        <div x-show="active === 'actions'" class="ds-stack-lg pt-6" x-cloak>
            <x-ui.card title="Buttons" subtitle="Ripple, loading, dan varian status">
                <div class="flex flex-wrap items-center gap-3">
                    <x-ui.button>Primary</x-ui.button>
                    <x-ui.button variant="secondary">Secondary</x-ui.button>
                    <x-ui.button variant="outline">Outline</x-ui.button>
                    <x-ui.button variant="ghost">Ghost</x-ui.button>
                    <x-ui.button variant="danger">Danger</x-ui.button>
                    <x-ui.button variant="success">Success</x-ui.button>
                    <x-ui.button icon="heroicon-o-plus">Dengan Icon</x-ui.button>
                    <x-ui.button loading>Loading</x-ui.button>
                    <x-ui.button disabled>Disabled</x-ui.button>
                </div>
                <div class="mt-4 flex flex-wrap items-center gap-3">
                    <x-ui.button size="sm">Small</x-ui.button>
                    <x-ui.button size="md">Medium</x-ui.button>
                    <x-ui.button size="lg">Large</x-ui.button>
                    <x-ui.icon-button icon="heroicon-o-pencil-square" label="Edit" variant="outline" />
                    <x-ui.icon-button icon="heroicon-o-trash" label="Hapus" variant="danger" size="sm" />
                    <x-ui.icon-button icon="heroicon-o-ellipsis-horizontal" label="Lainnya" variant="ghost" />
                </div>
            </x-ui.card>

            <x-ui.card title="Dropdown, Popover & Tooltip">
                <div class="flex flex-wrap items-start gap-4">
                    <x-ui.dropdown>
                        <x-slot:trigger>
                            <x-ui.button variant="outline" icon="heroicon-o-chevron-down" iconPosition="right">Dropdown</x-ui.button>
                        </x-slot:trigger>
                        <x-slot:content>
                            <button type="button" class="block w-full px-3 py-2 text-left text-sm hover:bg-slate-50 dark:hover:bg-slate-800">Lihat detail</button>
                            <button type="button" class="block w-full px-3 py-2 text-left text-sm hover:bg-slate-50 dark:hover:bg-slate-800">Unduh berkas</button>
                        </x-slot:content>
                    </x-ui.dropdown>

                    <x-ui.popover>
                        <x-slot:trigger>
                            <x-ui.button variant="secondary">Popover</x-ui.button>
                        </x-slot:trigger>
                        <x-slot:content>
                            <p class="text-sm font-semibold text-text-primary dark:text-white">Informasi cepat</p>
                            <p class="mt-1 text-sm text-text-secondary">Popover cocok untuk konten singkat tanpa meninggalkan halaman.</p>
                        </x-slot:content>
                    </x-ui.popover>

                    <x-ui.tooltip text="Tooltip membantu menjelaskan aksi">
                        <x-ui.button variant="outline">Hover Tooltip</x-ui.button>
                    </x-ui.tooltip>
                </div>
            </x-ui.card>
        </div>

        {{-- Forms --}}
        <div x-show="active === 'forms'" class="ds-stack-lg pt-6" x-cloak>
            <x-ui.card title="Form Experience" subtitle="Validasi real-time Livewire + helper & error state">
                <livewire:ui.form-field-demo />
            </x-ui.card>

            <div class="ds-grid-2">
                <x-ui.card title="Controls">
                    <div class="ds-stack">
                        <x-ui.toggle
                            label="Notifikasi email"
                            name="notificationsEnabled"
                            wire:model.live="notificationsEnabled"
                            description="Kirim pemberitahuan status permohonan"
                        />
                        <x-ui.radio label="Prioritas normal" name="priority" value="normal" checked />
                        <x-ui.radio label="Prioritas tinggi" name="priority" value="high" />
                        <x-ui.date-picker label="Tanggal pengajuan" name="submitted_at" hint="Format tanggal lokal perangkat" />
                        <x-ui.progress-bar :value="$progress" label="Kelengkapan berkas" showValue tone="secondary" />
                    </div>
                </x-ui.card>

                <x-ui.card title="File Preview">
                    <div class="ds-stack">
                        <x-ui.file-preview name="proposal-penelitian.pdf" size="245760" mime="application/pdf" url="#" removable />
                        <x-ui.file-preview name="ktp-pemohon.jpg" size="102400" mime="image/jpeg" url="#" />
                        <x-ui.file-upload label="Upload Area" name="demo_upload" accept=".pdf,.png,.jpg" multiple />
                    </div>
                </x-ui.card>
            </div>

            <x-ui.card title="Wizard Step">
                <x-ui.wizard-step
                    :steps="['Identitas', 'Berkas', 'Review', 'Selesai']"
                    :current="2"
                />
            </x-ui.card>
        </div>

        {{-- Data --}}
        <div x-show="active === 'data'" class="ds-stack-lg pt-6" x-cloak>
            <x-ui.card title="Search & Filter" :padding="false">
                <div class="space-y-4 p-5">
                    <div class="flex flex-col gap-3 sm:flex-row">
                        <x-ui.search-box class="flex-1" placeholder="Cari berdasarkan nama atau nomor..." />
                        <x-ui.button variant="outline" icon="heroicon-o-funnel">Filter</x-ui.button>
                    </div>
                    <x-ui.filter-panel title="Filter lanjutan">
                        <div class="ds-grid-3">
                            <x-ui.select label="Status" name="status_filter" placeholder="Semua status">
                                <option value="submitted">Diajukan</option>
                                <option value="approved">Disetujui</option>
                            </x-ui.select>
                            <x-ui.date-picker label="Dari tanggal" name="from" />
                            <x-ui.date-picker label="Sampai tanggal" name="to" />
                        </div>
                        <x-slot:actions>
                            <x-ui.button size="sm">Terapkan</x-ui.button>
                            <x-ui.button size="sm" variant="ghost">Reset</x-ui.button>
                        </x-slot:actions>
                    </x-ui.filter-panel>
                </div>
            </x-ui.card>

            <x-ui.card title="Table Modern" :padding="false">
                <x-ui.table>
                    <x-slot:head>
                        <tr>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Nomor</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Pemohon</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Jenis</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Status</th>
                            <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-text-secondary">Aksi</th>
                        </tr>
                    </x-slot:head>
                    <x-slot:body>
                        <tr class="border-t border-border dark:border-slate-800">
                            <td class="px-5 py-3 text-sm font-medium">DIK/2026/001</td>
                            <td class="px-5 py-3 text-sm">Andi Pratama</td>
                            <td class="px-5 py-3 text-sm">Izin Penelitian</td>
                            <td class="px-5 py-3"><x-ui.badge variant="warning" soft>Dalam Review</x-ui.badge></td>
                            <td class="px-5 py-3 text-right">
                                <x-ui.icon-button icon="heroicon-o-eye" label="Lihat" variant="ghost" size="sm" />
                            </td>
                        </tr>
                        <tr class="border-t border-border dark:border-slate-800">
                            <td class="px-5 py-3 text-sm font-medium">DIK/2026/002</td>
                            <td class="px-5 py-3 text-sm">Siti Rahma</td>
                            <td class="px-5 py-3 text-sm">Pengambilan Data</td>
                            <td class="px-5 py-3"><x-ui.badge variant="success" soft>Disetujui</x-ui.badge></td>
                            <td class="px-5 py-3 text-right">
                                <x-ui.icon-button icon="heroicon-o-eye" label="Lihat" variant="ghost" size="sm" />
                            </td>
                        </tr>
                    </x-slot:body>
                </x-ui.table>
            </x-ui.card>

            <div class="ds-grid-2">
                <x-ui.card title="Timeline">
                    <x-ui.timeline :items="[
                        ['title' => 'Pengajuan dikirim', 'description' => 'Pemohon mengunggah berkas lengkap.', 'time' => '08:20', 'status' => 'completed'],
                        ['title' => 'Verifikasi petugas', 'description' => 'Berkas sedang ditelaah.', 'time' => '10:05', 'status' => 'current'],
                        ['title' => 'Penerbitan surat', 'description' => 'Menunggu persetujuan akhir.', 'time' => '—', 'status' => 'pending'],
                    ]" />
                </x-ui.card>

                <x-ui.card title="Accordion">
                    <x-ui.accordion :items="[
                        ['id' => 'a1', 'title' => 'Apa saja syarat izin penelitian?', 'content' => 'Proposal, surat pengantar, dan identitas pemohon.'],
                        ['id' => 'a2', 'title' => 'Berapa lama proses review?', 'content' => 'Umumnya 3–7 hari kerja setelah berkas lengkap.'],
                    ]" />
                </x-ui.card>
            </div>

            <x-ui.chart-container title="Chart Container" subtitle="Siap dihubungkan ke library chart" height="220px">
                <div class="flex h-full items-center justify-center text-sm text-text-secondary">
                    Area visualisasi laporan
                </div>
            </x-ui.chart-container>
        </div>

        {{-- Feedback --}}
        <div x-show="active === 'feedback'" class="ds-stack-lg pt-6" x-cloak>
            <div class="ds-stack">
                <x-ui.alert type="info" title="Informasi">Gunakan komponen alert untuk pesan kontekstual pada halaman.</x-ui.alert>
                <x-ui.alert type="success" title="Berhasil" dismissible>Data referensi berhasil disimpan.</x-ui.alert>
                <x-ui.alert type="warning" title="Perhatian">Beberapa berkas masih belum lengkap.</x-ui.alert>
                <x-ui.alert type="danger" title="Kesalahan">Gagal mengunggah dokumen. Coba lagi.</x-ui.alert>
            </div>

            <div class="ds-grid-2">
                <x-ui.card title="Empty State">
                    <x-ui.empty-state
                        title="Belum ada pengajuan"
                        description="Pengajuan baru akan muncul di daftar ini."
                        icon="heroicon-o-inbox"
                    >
                        <x-slot:actions>
                            <x-ui.button size="sm" icon="heroicon-o-plus">Buat Pengajuan</x-ui.button>
                        </x-slot:actions>
                    </x-ui.empty-state>
                </x-ui.card>

                <x-ui.card title="Skeleton & Spinner">
                    <div class="ds-stack">
                        <x-ui.skeleton variant="card" />
                        <x-ui.skeleton variant="line" :lines="3" />
                        <div class="flex items-center gap-3">
                            <x-ui.spinner />
                            <x-ui.spinner size="sm" />
                            <span class="ds-caption">Memuat data...</span>
                        </div>
                    </div>
                </x-ui.card>
            </div>

            <x-ui.card title="Toast Triggers">
                <div class="flex flex-wrap gap-2">
                    <x-ui.button size="sm" wire:click="notify('success')">Success</x-ui.button>
                    <x-ui.button size="sm" variant="secondary" wire:click="notify('info')">Info</x-ui.button>
                    <x-ui.button size="sm" variant="outline" wire:click="notify('warning')">Warning</x-ui.button>
                    <x-ui.button size="sm" variant="danger" wire:click="notify('danger')">Danger</x-ui.button>
                </div>
            </x-ui.card>
        </div>

        {{-- Overlays --}}
        <div x-show="active === 'overlays'" class="ds-stack-lg pt-6" x-cloak>
            <x-ui.card title="Modal & Drawer">
                <div class="flex flex-wrap gap-3">
                    <x-ui.button @click="$dispatch('open-modal-demo')">Buka Modal</x-ui.button>
                    <x-ui.button variant="secondary" @click="$dispatch('open-drawer-demo')">Buka Drawer</x-ui.button>
                </div>
            </x-ui.card>

            <x-ui.card title="Notification Panel">
                <p class="mb-3 text-sm text-text-secondary">Panel notifikasi tersedia di navbar kanan atas.</p>
                <x-ui.notification-panel :count="3">
                    <button type="button" class="w-full border-b border-border px-4 py-3 text-left hover:bg-slate-50 dark:border-slate-800 dark:hover:bg-slate-900">
                        <p class="text-sm font-medium">Pengajuan baru masuk</p>
                        <p class="text-xs text-text-secondary">2 menit lalu</p>
                    </button>
                    <button type="button" class="w-full border-b border-border px-4 py-3 text-left hover:bg-slate-50 dark:border-slate-800 dark:hover:bg-slate-900">
                        <p class="text-sm font-medium">Surat siap diunduh</p>
                        <p class="text-xs text-text-secondary">1 jam lalu</p>
                    </button>
                    <button type="button" class="w-full px-4 py-3 text-left hover:bg-slate-50 dark:hover:bg-slate-900">
                        <p class="text-sm font-medium">Revisi berkas diminta</p>
                        <p class="text-xs text-text-secondary">Kemarin</p>
                    </button>
                </x-ui.notification-panel>
            </x-ui.card>
        </div>
    </x-ui.tabs>

    <x-ui.modal name="demo" title="Konfirmasi Tindakan" maxWidth="md">
        <p class="text-sm text-text-secondary">
            Modal ini bagian dari design system. Gunakan untuk konfirmasi atau formulir singkat.
        </p>
        <x-slot:footer>
            <x-ui.button variant="ghost" @click="$dispatch('close-modal', { name: 'demo' })">Batal</x-ui.button>
            <x-ui.button @click="$dispatch('close-modal', { name: 'demo' }); $wire.notify('success')">Ya, Lanjutkan</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>

    <x-ui.drawer name="demo" title="Detail Panel">
        <div class="ds-stack">
            <p class="text-sm text-text-secondary">
                Drawer cocok untuk detail record, filter lanjutan, atau ringkasan tanpa pindah halaman.
            </p>
            <x-ui.input label="Catatan petugas" name="drawer_note" placeholder="Tulis catatan..." />
        </div>
        <x-slot:footer>
            <x-ui.button variant="outline" @click="$dispatch('close-drawer', { name: 'demo' })">Tutup</x-ui.button>
            <x-ui.button @click="$dispatch('close-drawer', { name: 'demo' }); $wire.notify('success')">Simpan</x-ui.button>
        </x-slot:footer>
    </x-ui.drawer>
</div>
