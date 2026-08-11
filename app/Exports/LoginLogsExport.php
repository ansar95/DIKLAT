<?php

namespace App\Exports;

use App\Models\LoginLog;
use App\Repositories\LoginLogRepository;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class LoginLogsExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping
{
    /**
     * @param  array<string, mixed>  $params
     */
    public function __construct(
        protected array $params = [],
    ) {}

    public function collection(): Collection
    {
        return app(LoginLogRepository::class)->exportQuery($this->params);
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            'Nama',
            'Username',
            'Email',
            'Waktu Login',
            'Waktu Logout',
            'IP Address',
            'Browser',
            'Platform',
            'Device',
            'Status',
            'Catatan',
        ];
    }

    /**
     * @param  LoginLog  $log
     * @return list<string|null>
     */
    public function map($log): array
    {
        return [
            $log->name,
            $log->username,
            $log->email,
            $log->logged_in_at?->format('d/m/Y H:i:s'),
            $log->logged_out_at?->format('d/m/Y H:i:s'),
            $log->ip_address,
            $log->browser,
            $log->platform,
            $log->device,
            $log->status?->label(),
            $log->notes,
        ];
    }
}
