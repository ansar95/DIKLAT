<div>
    <x-layout.page-header
        :title="$title"
        :description="$description"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Laporan'],
        ]"
    />

    @include('livewire.reports.partials.filter-panel', ['options' => $options, 'showSearch' => false])

    <div wire:loading.delay class="mb-4">
        <x-ui.skeleton variant="card" :lines="2" />
    </div>

    <div wire:loading.remove.delay class="space-y-6">
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-ui.statistic-card label="Total Permohonan" :value="number_format($stats['total'])" icon="heroicon-o-document-text" tone="primary" :href="route('reports.applications')" />
            <x-ui.statistic-card label="Penelitian" :value="number_format($stats['research'])" icon="heroicon-o-beaker" tone="secondary" :href="route('reports.research')" />
            <x-ui.statistic-card label="Pengambilan Data" :value="number_format($stats['data_collection'])" icon="heroicon-o-circle-stack" tone="secondary" :href="route('reports.data-collection')" />
            <x-ui.statistic-card label="Surat Terbit" :value="number_format($stats['letters_issued'])" icon="heroicon-o-envelope-open" tone="success" :href="route('reports.letters')" />
            <x-ui.statistic-card label="Pendapatan" :value="$stats['revenue_formatted']" icon="heroicon-o-banknotes" tone="success" :href="route('reports.revenue')" />
            <x-ui.statistic-card label="Ditolak" :value="number_format($stats['rejected'])" icon="heroicon-o-x-circle" tone="danger" />
            <x-ui.statistic-card label="Perlu Revisi" :value="number_format($stats['revision_required'])" icon="heroicon-o-arrow-path" tone="warning" />
            <x-ui.statistic-card label="Rata-rata SLA" :value="$stats['avg_sla_label']" icon="heroicon-o-clock" tone="warning" />
        </div>

        <x-ui.card title="Akses Cepat Laporan" subtitle="Navigasi ke sub-laporan operasional">
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ([
                    ['label' => 'Laporan Permohonan', 'route' => 'reports.applications', 'icon' => 'heroicon-o-clipboard-document-list', 'desc' => 'Rekapitulasi seluruh permohonan'],
                    ['label' => 'Laporan Penelitian', 'route' => 'reports.research', 'icon' => 'heroicon-o-beaker', 'desc' => 'Filter khusus izin penelitian'],
                    ['label' => 'Laporan Pengambilan Data', 'route' => 'reports.data-collection', 'icon' => 'heroicon-o-circle-stack', 'desc' => 'Filter khusus pengambilan data'],
                    ['label' => 'Laporan Pembayaran', 'route' => 'reports.payments', 'icon' => 'heroicon-o-credit-card', 'desc' => 'Tagihan dan status bayar'],
                    ['label' => 'Laporan Pendapatan', 'route' => 'reports.revenue', 'icon' => 'heroicon-o-chart-bar', 'desc' => 'Grafik pendapatan tarif'],
                    ['label' => 'Laporan Surat Izin', 'route' => 'reports.letters', 'icon' => 'heroicon-o-document-check', 'desc' => 'Surat yang diterbitkan'],
                    ['label' => 'Arsip Surat', 'route' => 'reports.letter-archive', 'icon' => 'heroicon-o-archive-box', 'desc' => 'Arsip surat dengan filter laporan'],
                    ['label' => 'Arsip Dokumen', 'route' => 'reports.document-archive', 'icon' => 'heroicon-o-folder-open', 'desc' => 'Berkas persyaratan permohonan'],
                    ['label' => 'Audit Trail', 'route' => 'reports.audit-trail', 'icon' => 'heroicon-o-shield-check', 'desc' => 'Riwayat aktivitas sistem'],
                ] as $link)
                    <a href="{{ route($link['route']) }}" wire:navigate class="group rounded-[var(--radius-lg)] border border-border p-4 transition hover:border-primary/40 hover:bg-primary/5 dark:border-slate-800">
                        <div class="mb-3 flex h-10 w-10 items-center justify-center rounded-xl bg-primary/10 text-primary">
                            <x-dynamic-component :component="$link['icon']" class="h-5 w-5" />
                        </div>
                        <p class="text-sm font-semibold">{{ $link['label'] }}</p>
                        <p class="mt-1 text-xs text-text-secondary">{{ $link['desc'] }}</p>
                    </a>
                @endforeach
            </div>
        </x-ui.card>
    </div>
</div>
