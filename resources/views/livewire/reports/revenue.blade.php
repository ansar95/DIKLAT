<div>
    <x-layout.page-header
        :title="$title"
        :description="$description"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Laporan', 'url' => route('reports.index')],
            ['label' => $title],
        ]"
    />

    @include('livewire.reports.partials.filter-panel', ['options' => $options, 'showSearch' => false])

    <div class="mb-4 grid gap-4 sm:grid-cols-3">
        <x-ui.statistic-card label="Total Tagihan" :value="'Rp '.number_format($totals['total_billed'], 0, ',', '.')" icon="heroicon-o-receipt-percent" tone="primary" />
        <x-ui.statistic-card label="Total Lunas" :value="'Rp '.number_format($totals['total_paid'], 0, ',', '.')" icon="heroicon-o-check-circle" tone="success" />
        <x-ui.statistic-card label="Belum Lunas" :value="'Rp '.number_format($totals['total_unpaid'], 0, ',', '.')" icon="heroicon-o-exclamation-circle" tone="warning" />
    </div>

    <x-ui.card class="mb-4 print:hidden" title="Tampilan Grafik">
        <div class="flex flex-wrap gap-2">
            <x-ui.button :variant="$chartView === 'daily' ? 'primary' : 'outline'" wire:click="$set('chartView', 'daily')">Harian</x-ui.button>
            <x-ui.button :variant="$chartView === 'monthly' ? 'primary' : 'outline'" wire:click="$set('chartView', 'monthly')">Bulanan</x-ui.button>
            <x-ui.button :variant="$chartView === 'yearly' ? 'primary' : 'outline'" wire:click="$set('chartView', 'yearly')">Tahunan</x-ui.button>
        </div>
    </x-ui.card>

    @php
        $chartData = $series[$chartView] ?? [];
        $labels = collect($chartData)->pluck('label')->all();
        $values = collect($chartData)->pluck('value')->all();
        $isEmpty = empty($labels) || collect($values)->sum() <= 0;
    @endphp

    <div wire:loading.delay class="mb-4">
        <x-ui.skeleton variant="card" :lines="4" />
    </div>

    <div wire:loading.remove.delay wire:key="revenue-chart-{{ $chartKey }}">
        <x-ui.chart-container :title="'Pendapatan '.match($chartView) { 'daily' => 'Harian', 'monthly' => 'Bulanan', default => 'Tahunan' }" height="360px">
            @if ($isEmpty)
                <x-ui.empty-state title="Tidak ada data pendapatan" description="Sesuaikan filter periode untuk menampilkan grafik." icon="heroicon-o-chart-bar" />
            @else
                <div
                    class="w-full"
                    style="height: 320px;"
                    x-data="diklatChart(@js([
                        'type' => 'bar',
                        'labels' => $labels,
                        'datasets' => [[
                            'label' => 'Pendapatan (Rp)',
                            'data' => $values,
                            'backgroundColor' => 'rgba(110, 3, 35, 0.75)',
                            'borderColor' => '#6E0323',
                            'borderWidth' => 1,
                        ]],
                    ]))"
                    x-init="init()"
                    wire:ignore
                >
                    <canvas x-ref="canvas"></canvas>
                </div>
            @endif
        </x-ui.chart-container>
    </div>
</div>
