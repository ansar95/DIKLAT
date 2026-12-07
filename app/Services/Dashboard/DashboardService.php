<?php

namespace App\Services\Dashboard;

use App\Contracts\Repositories\DashboardRepositoryInterface;
use App\Models\ApplicationActivity;
use App\Services\Concerns\BaseService;
use Illuminate\Support\Collection;

class DashboardService extends BaseService
{
    public function __construct(
        protected DashboardRepositoryInterface $repository,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function overview(array $filters = []): array
    {
        $counts = $this->repository->statusCounts($filters);
        $widgets = $this->repository->widgets($filters);

        return [
            'stats' => $this->statCards($counts),
            'widgets' => $widgets,
            'charts' => [
                'per_month' => $this->chartPayload(
                    'Permohonan per Bulan',
                    $this->repository->applicationsPerMonth($filters),
                    'bar',
                    '#6E0323',
                ),
                'by_service' => $this->chartPayload(
                    'Jenis Layanan',
                    $this->repository->applicationsByServiceType($filters),
                    'doughnut',
                    ['#6E0323', '#14B8B1'],
                ),
                'by_campus' => $this->chartPayload(
                    'Berdasarkan Kampus',
                    $this->repository->applicationsByCampus($filters),
                    'bar',
                    '#14B8B1',
                ),
                'by_study_program' => $this->chartPayload(
                    'Program Studi',
                    $this->repository->applicationsByStudyProgram($filters),
                    'bar',
                    '#6E0323',
                ),
                'by_hospital_unit' => $this->chartPayload(
                    'Unit / Instalasi Tujuan',
                    $this->repository->applicationsByHospitalUnit($filters),
                    'bar',
                    '#14B8B1',
                ),
                'by_status' => $this->chartPayload(
                    'Status Permohonan',
                    $this->repository->applicationsByStatus($filters),
                    'pie',
                    ['#6E0323', '#14B8B1', '#F59E0B', '#16A34A', '#DC2626', '#64748B', '#0EA5E9', '#A855F7', '#F97316', '#84CC16'],
                ),
                'revenue' => $this->chartPayload(
                    'Pendapatan Tarif per Bulan',
                    $this->repository->revenuePerMonth($filters),
                    'line',
                    '#6E0323',
                ),
                'sla' => [
                    'title' => 'Rata-rata Waktu Penyelesaian (SLA)',
                    'type' => 'gauge',
                    'value' => $widgets['avg_sla_days'],
                    'label' => $widgets['avg_sla_label'],
                    'datasets' => [
                        [
                            'label' => 'SLA (hari)',
                            'data' => [$widgets['avg_sla_days']],
                            'backgroundColor' => '#14B8B1',
                        ],
                    ],
                    'labels' => ['Rata-rata hari'],
                ],
            ],
            'activities' => $this->mapActivities($this->repository->recentActivities($filters)),
            'recent_applications' => $this->repository->recentApplications($filters),
            'summary_rows' => $this->summaryRows($counts, $widgets),
        ];
    }

    /**
     * Ringkasan dashboard untuk role Pemohon (hanya data miliknya).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function pemohonOverview(array $filters = []): array
    {
        $counts = $this->repository->statusCounts($filters);

        return [
            'total' => $counts['total'],
            'stats' => $this->pemohonStatCards($counts),
            'status_items' => $this->pemohonStatusItems($counts),
            'recent_applications' => $this->repository->recentApplications($filters, 8),
            'alerts' => $this->pemohonAlertItems($counts),
            'quick_actions' => $this->pemohonQuickActions(),
        ];
    }

    /**
     * @param  array<string, int>  $counts
     * @return list<array<string, mixed>>
     */
    protected function pemohonStatCards(array $counts): array
    {
        return [
            [
                'key' => 'total',
                'label' => 'Total Pengajuan Saya',
                'value' => $counts['total'],
                'icon' => 'heroicon-o-document-text',
                'tone' => 'primary',
                'href' => route('applications.index'),
            ],
            [
                'key' => 'research',
                'label' => 'Penelitian',
                'value' => $counts['research'],
                'icon' => 'heroicon-o-beaker',
                'tone' => 'primary',
                'href' => route('applications.research'),
            ],
            [
                'key' => 'data_collection',
                'label' => 'Pengambilan Data',
                'value' => $counts['data_collection'],
                'icon' => 'heroicon-o-circle-stack',
                'tone' => 'secondary',
                'href' => route('applications.data-collection'),
            ],
            [
                'key' => 'completed',
                'label' => 'Selesai',
                'value' => $counts['completed'],
                'icon' => 'heroicon-o-check-circle',
                'tone' => 'success',
                'href' => route('applications.completed'),
            ],
        ];
    }

    /**
     * @param  array<string, int>  $counts
     * @return list<array<string, mixed>>
     */
    protected function pemohonStatusItems(array $counts): array
    {
        return [
            ['key' => 'draft', 'label' => 'Draft', 'value' => $counts['draft'], 'tone' => 'primary', 'href' => route('applications.draft'), 'hint' => 'Belum dikirim'],
            ['key' => 'awaiting_verification', 'label' => 'Menunggu Verifikasi', 'value' => $counts['awaiting_verification'], 'tone' => 'warning', 'href' => route('applications.awaiting-verification'), 'hint' => 'Sedang diperiksa DIKLAT'],
            ['key' => 'revision_required', 'label' => 'Perlu Revisi', 'value' => $counts['revision_required'], 'tone' => 'warning', 'href' => route('applications.revision'), 'hint' => 'Perbaiki berkas lalu kirim ulang'],
            ['key' => 'awaiting_tariff', 'label' => 'Penetapan Tarif', 'value' => $counts['awaiting_tariff'], 'tone' => 'secondary', 'href' => route('applications.awaiting-tariff'), 'hint' => 'Menunggu penetapan biaya'],
            ['key' => 'awaiting_payment', 'label' => 'Menunggu Pembayaran', 'value' => $counts['awaiting_payment'], 'tone' => 'warning', 'href' => route('applications.awaiting-payment'), 'hint' => 'Segera unggah bukti bayar'],
            ['key' => 'awaiting_payment_verification', 'label' => 'Verifikasi Pembayaran', 'value' => $counts['awaiting_payment_verification'], 'tone' => 'primary', 'href' => route('payments.index'), 'hint' => 'Bukti bayar sedang dicek'],
            ['key' => 'awaiting_approval', 'label' => 'Menunggu Persetujuan', 'value' => $counts['awaiting_approval'], 'tone' => 'primary', 'href' => route('applications.awaiting-approval'), 'hint' => 'Proses persetujuan akhir'],
            ['key' => 'awaiting_completion_confirmation', 'label' => 'Konfirmasi Selesai Kegiatan', 'value' => $counts['awaiting_completion_confirmation'], 'tone' => 'secondary', 'href' => route('completion.mine'), 'hint' => 'Surat izin terbit — konfirmasi setelah kegiatan selesai'],
            ['key' => 'awaiting_completion_verification', 'label' => 'Verifikasi Penyelesaian', 'value' => $counts['awaiting_completion_verification'], 'tone' => 'primary', 'href' => route('completion.mine'), 'hint' => 'Konfirmasi selesai sedang diperiksa DIKLAT'],
            ['key' => 'completed', 'label' => 'Selesai', 'value' => $counts['completed'], 'tone' => 'success', 'href' => route('letters.mine'), 'hint' => 'Unduh surat izin & surat keterangan selesai'],
            ['key' => 'rejected', 'label' => 'Ditolak', 'value' => $counts['rejected'], 'tone' => 'danger', 'href' => route('applications.rejected'), 'hint' => 'Pengajuan tidak disetujui'],
        ];
    }

    /**
     * @return list<array{label: string, href: string, icon: string, description: string}>
     */
    public function pemohonQuickActions(): array
    {
        return [
            ['label' => 'Buat Pengajuan', 'href' => route('applications.create'), 'icon' => 'heroicon-o-document-plus', 'description' => 'Ajukan izin penelitian atau pengambilan data'],
            ['label' => 'Pengajuan Saya', 'href' => route('applications.index'), 'icon' => 'heroicon-o-clipboard-document-list', 'description' => 'Lihat seluruh pengajuan milik Anda'],
            ['label' => 'Pembayaran', 'href' => route('payments.index'), 'icon' => 'heroicon-o-credit-card', 'description' => 'Cek tagihan dan unggah bukti bayar'],
            ['label' => 'Kegiatan Saya', 'href' => route('completion.mine'), 'icon' => 'heroicon-o-flag', 'description' => 'Konfirmasi selesai kegiatan setelah surat izin terbit'],
            ['label' => 'Surat Saya', 'href' => route('letters.mine'), 'icon' => 'heroicon-o-document-arrow-down', 'description' => 'Preview dan unduh surat izin & surat keterangan selesai'],
        ];
    }

    /**
     * @param  array<string, int>  $counts
     * @return list<array{label: string, value: string, href: string}>
     */
    public function pemohonAlertItems(array $counts): array
    {
        $alerts = [];

        if (($counts['revision_required'] ?? 0) > 0) {
            $alerts[] = [
                'label' => 'Ada pengajuan yang perlu direvisi',
                'value' => (string) $counts['revision_required'],
                'href' => route('applications.revision'),
            ];
        }
        if (($counts['awaiting_payment'] ?? 0) > 0) {
            $alerts[] = [
                'label' => 'Ada tagihan menunggu pembayaran',
                'value' => (string) $counts['awaiting_payment'],
                'href' => route('payments.awaiting'),
            ];
        }
        if (($counts['awaiting_completion_confirmation'] ?? 0) > 0) {
            $alerts[] = [
                'label' => 'Ada kegiatan yang menunggu konfirmasi selesai',
                'value' => (string) $counts['awaiting_completion_confirmation'],
                'href' => route('completion.mine'),
            ];
        }
        if (($counts['draft'] ?? 0) > 0) {
            $alerts[] = [
                'label' => 'Ada draft yang belum dikirim',
                'value' => (string) $counts['draft'],
                'href' => route('applications.draft'),
            ];
        }

        return $alerts;
    }

    /**
     * @param  array<string, int>  $counts
     * @return list<array<string, mixed>>
     */
    protected function statCards(array $counts): array
    {
        return [
            ['key' => 'total', 'label' => 'Total Permohonan', 'value' => $counts['total'], 'icon' => 'heroicon-o-document-text', 'tone' => 'primary', 'href' => route('applications.index')],
            ['key' => 'research', 'label' => 'Pengajuan Penelitian', 'value' => $counts['research'], 'icon' => 'heroicon-o-beaker', 'tone' => 'primary', 'href' => route('applications.research')],
            ['key' => 'data_collection', 'label' => 'Pengajuan Pengambilan Data', 'value' => $counts['data_collection'], 'icon' => 'heroicon-o-circle-stack', 'tone' => 'secondary', 'href' => route('applications.data-collection')],
            ['key' => 'awaiting_verification', 'label' => 'Menunggu Verifikasi Berkas', 'value' => $counts['awaiting_verification'], 'icon' => 'heroicon-o-clipboard-document-check', 'tone' => 'warning', 'href' => route('verification.awaiting')],
            ['key' => 'revision_required', 'label' => 'Perlu Revisi Berkas', 'value' => $counts['revision_required'], 'icon' => 'heroicon-o-arrow-path', 'tone' => 'warning', 'href' => route('verification.revision')],
            ['key' => 'awaiting_tariff', 'label' => 'Menunggu Penetapan Tarif', 'value' => $counts['awaiting_tariff'], 'icon' => 'heroicon-o-banknotes', 'tone' => 'secondary', 'href' => route('tariff.awaiting')],
            ['key' => 'awaiting_payment', 'label' => 'Menunggu Pembayaran', 'value' => $counts['awaiting_payment'], 'icon' => 'heroicon-o-credit-card', 'tone' => 'warning', 'href' => route('payments.awaiting')],
            ['key' => 'awaiting_payment_verification', 'label' => 'Menunggu Verifikasi Pembayaran', 'value' => $counts['awaiting_payment_verification'], 'icon' => 'heroicon-o-check-badge', 'tone' => 'primary', 'href' => route('payment-verification.awaiting')],
            ['key' => 'awaiting_approval', 'label' => 'Menunggu Persetujuan', 'value' => $counts['awaiting_approval'], 'icon' => 'heroicon-o-shield-check', 'tone' => 'primary', 'href' => route('approvals.awaiting')],
            ['key' => 'letters_issued', 'label' => 'Surat Terbit', 'value' => $counts['letters_issued'], 'icon' => 'heroicon-o-envelope-open', 'tone' => 'success', 'href' => route('approvals.issued')],
            ['key' => 'awaiting_completion_verification', 'label' => 'Menunggu Verifikasi Penyelesaian', 'value' => $counts['awaiting_completion_verification'], 'icon' => 'heroicon-o-flag', 'tone' => 'primary', 'href' => route('completion.awaiting-verification')],
            ['key' => 'completion_letters', 'label' => 'Surat Keterangan Selesai', 'value' => $counts['completion_letters'], 'icon' => 'heroicon-o-document-check', 'tone' => 'success', 'href' => route('completion.completed')],
            ['key' => 'rejected', 'label' => 'Permohonan Ditolak', 'value' => $counts['rejected'], 'icon' => 'heroicon-o-x-circle', 'tone' => 'danger', 'href' => route('applications.rejected')],
        ];
    }

    /**
     * @param  list<array{label: string, value: int|float}>  $rows
     * @param  string|list<string>  $colors
     * @return array<string, mixed>
     */
    protected function chartPayload(string $title, array $rows, string $type, string|array $colors): array
    {
        $labels = array_column($rows, 'label');
        $values = array_column($rows, 'value');
        $palette = is_array($colors) ? $colors : [$colors];
        $background = [];
        foreach (array_keys($values) as $index) {
            $background[] = $palette[$index % count($palette)];
        }

        return [
            'title' => $title,
            'type' => $type,
            'labels' => $labels,
            'datasets' => [[
                'label' => $title,
                'data' => $values,
                'backgroundColor' => $type === 'line' ? 'rgba(110, 3, 35, 0.15)' : $background,
                'borderColor' => is_array($colors) ? ($colors[0] ?? '#6E0323') : $colors,
                'borderWidth' => $type === 'line' ? 2 : 1,
                'fill' => $type === 'line',
                'tension' => 0.35,
            ]],
            'empty' => count(array_filter($values, fn ($v) => (float) $v > 0)) === 0,
        ];
    }

    protected function mapActivities(Collection $activities): array
    {
        return $activities->map(function (ApplicationActivity $activity) {
            return [
                'title' => $activity->type?->label() ?? ($activity->title ?: 'Aktivitas'),
                'description' => trim(($activity->description ?? '').' · '.($activity->application?->displayNumber() ?? '-')),
                'time' => $activity->occurred_at?->diffForHumans() ?? '',
                'meta' => ($activity->performer?->name ?? 'Sistem').' · '.($activity->occurred_at?->format('d/m/Y H:i') ?? ''),
                'status' => 'current',
                'registration' => $activity->application?->displayNumber(),
                'user' => $activity->performer?->name ?? 'Sistem',
                'url' => $activity->application_id
                    ? route('applications.show', $activity->application_id)
                    : null,
            ];
        })->all();
    }

    /**
     * @param  array<string, int>  $counts
     * @param  array<string, mixed>  $widgets
     * @return list<array{metric: string, value: string}>
     */
    protected function summaryRows(array $counts, array $widgets): array
    {
        return [
            ['metric' => 'Total Permohonan', 'value' => (string) $counts['total']],
            ['metric' => 'Penelitian', 'value' => (string) $counts['research']],
            ['metric' => 'Pengambilan Data', 'value' => (string) $counts['data_collection']],
            ['metric' => 'Menunggu Verifikasi Berkas', 'value' => (string) $counts['awaiting_verification']],
            ['metric' => 'Perlu Revisi', 'value' => (string) $counts['revision_required']],
            ['metric' => 'Menunggu Penetapan Tarif', 'value' => (string) $counts['awaiting_tariff']],
            ['metric' => 'Menunggu Pembayaran', 'value' => (string) $counts['awaiting_payment']],
            ['metric' => 'Menunggu Verifikasi Pembayaran', 'value' => (string) $counts['awaiting_payment_verification']],
            ['metric' => 'Menunggu Persetujuan', 'value' => (string) $counts['awaiting_approval']],
            ['metric' => 'Surat Terbit', 'value' => (string) $counts['letters_issued']],
            ['metric' => 'Ditolak', 'value' => (string) $counts['rejected']],
            ['metric' => 'Permohonan Hari Ini', 'value' => (string) $widgets['today']],
            ['metric' => 'Permohonan Minggu Ini', 'value' => (string) $widgets['week']],
            ['metric' => 'Permohonan Bulan Ini', 'value' => (string) $widgets['month']],
            ['metric' => 'Pendapatan Bulan Ini', 'value' => (string) $widgets['revenue_month_formatted']],
            ['metric' => 'Rata-rata SLA', 'value' => (string) $widgets['avg_sla_label']],
        ];
    }

    /**
     * @return list<array{label: string, href: string, icon: string, description: string}>
     */
    public function quickActions(): array
    {
        return [
            ['label' => 'Tambah Pemohon', 'href' => route('applicants.create'), 'icon' => 'heroicon-o-user-plus', 'description' => 'Registrasi pemohon baru'],
            ['label' => 'Buat Pengajuan', 'href' => route('applications.create'), 'icon' => 'heroicon-o-document-plus', 'description' => 'Ajukan izin baru'],
            ['label' => 'Verifikasi Berkas', 'href' => route('verification.awaiting'), 'icon' => 'heroicon-o-clipboard-document-check', 'description' => 'Antrean verifikasi'],
            ['label' => 'Penetapan Tarif', 'href' => route('tariff.awaiting'), 'icon' => 'heroicon-o-banknotes', 'description' => 'Tetapkan biaya'],
            ['label' => 'Verifikasi Pembayaran', 'href' => route('payment-verification.awaiting'), 'icon' => 'heroicon-o-check-badge', 'description' => 'Cek bukti bayar'],
            ['label' => 'Persetujuan & Surat', 'href' => route('approvals.awaiting'), 'icon' => 'heroicon-o-shield-check', 'description' => 'Persetujuan akhir'],
            ['label' => 'Laporan', 'href' => route('reports.index'), 'icon' => 'heroicon-o-chart-bar', 'description' => 'Modul laporan'],
        ];
    }

    /**
     * @return list<array{label: string, value: string}>
     */
    public function alertItems(array $counts): array
    {
        $alerts = [];
        if (($counts['awaiting_verification'] ?? 0) > 0) {
            $alerts[] = ['label' => 'Ada berkas yang perlu diverifikasi', 'value' => (string) $counts['awaiting_verification'], 'href' => route('verification.awaiting')];
        }
        if (($counts['awaiting_payment_verification'] ?? 0) > 0) {
            $alerts[] = ['label' => 'Ada pembayaran menunggu verifikasi', 'value' => (string) $counts['awaiting_payment_verification'], 'href' => route('payment-verification.awaiting')];
        }
        if (($counts['awaiting_approval'] ?? 0) > 0) {
            $alerts[] = ['label' => 'Ada permohonan menunggu persetujuan', 'value' => (string) $counts['awaiting_approval'], 'href' => route('approvals.awaiting')];
        }
        if (($counts['awaiting_tariff'] ?? 0) > 0) {
            $alerts[] = ['label' => 'Ada permohonan menunggu penetapan tarif', 'value' => (string) $counts['awaiting_tariff'], 'href' => route('tariff.awaiting')];
        }
        if (($counts['letters_issued'] ?? 0) > 0) {
            $alerts[] = ['label' => 'Surat berhasil diterbitkan (akumulasi filter)', 'value' => (string) $counts['letters_issued'], 'href' => route('approvals.issued')];
        }

        return $alerts;
    }
}
