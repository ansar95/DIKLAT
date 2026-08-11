<div class="flex flex-wrap items-center gap-2 print:hidden">
    @can('reports.export')
        <x-ui.button variant="outline" icon="heroicon-o-arrow-down-tray" wire:click="exportExcel">Excel</x-ui.button>
        <x-ui.button variant="outline" icon="heroicon-o-document-text" wire:click="exportCsv">CSV</x-ui.button>
        <x-ui.button variant="outline" icon="heroicon-o-document" wire:click="exportPdf">PDF</x-ui.button>
    @endcan
    @can('reports.print')
        <x-ui.button variant="outline" icon="heroicon-o-printer" onclick="window.print()">Cetak</x-ui.button>
    @endcan
</div>
