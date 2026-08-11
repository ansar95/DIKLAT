<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class DashboardSummaryExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping
{
    /**
     * @param  list<array{metric: string, value: string}>  $rows
     */
    public function __construct(
        protected array $rows = [],
    ) {}

    public function collection(): Collection
    {
        return collect($this->rows);
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return ['Metrik', 'Nilai'];
    }

    /**
     * @param  array{metric: string, value: string}  $row
     * @return list<string>
     */
    public function map($row): array
    {
        return [
            $row['metric'] ?? '',
            $row['value'] ?? '',
        ];
    }
}
