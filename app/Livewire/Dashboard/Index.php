<?php

namespace App\Livewire\Dashboard;

use App\Exports\DashboardSummaryExport;
use App\Livewire\Concerns\InteractsWithToast;
use App\Livewire\Concerns\WithPageMeta;
use App\Models\Master\Campus;
use App\Models\Master\HospitalUnit;
use App\Models\User;
use App\Services\Dashboard\DashboardService;
use App\Support\Enums\ApplicationStatus;
use App\Support\Enums\ApplicationType;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\RedirectResponse;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Maatwebsite\Excel\Facades\Excel;

#[Layout('components.layouts.app')]
#[Title('Dashboard')]
class Index extends Component
{
    use InteractsWithToast;
    use WithPageMeta;

    public string $title = 'Dashboard Monitoring';

    public string $description = 'Pusat informasi operasional Bidang DIKLAT RSUD Daya Kota Makassar.';

    #[Url]
    public string $period = 'last_12_months';

    #[Url]
    public string $period_start = '';

    #[Url]
    public string $period_end = '';

    #[Url]
    public string $type = '';

    #[Url]
    public string $status = '';

    #[Url]
    public string $campus_id = '';

    #[Url]
    public string $hospital_unit_id = '';

    public function mount(): void
    {
        $user = auth()->user();

        // Akun portal permohonan magang tidak memiliki dashboard staf.
        if ($user instanceof User && $user->isMagangPortalUser() && ! $user->hasEffectivePermission('dashboard.view')) {
            throw new HttpResponseException(new RedirectResponse(route('magang.portal.index')));
        }

        if ($this->isPemohon()) {
            $this->title = 'Dashboard Pemohon';
            $this->description = 'Pantau jumlah pengajuan Anda dan posisi prosesnya saat ini.';
        }
    }

    public function updatedPeriod(): void
    {
        if ($this->period !== 'custom') {
            $this->period_start = '';
            $this->period_end = '';
        }
    }

    public function resetFilters(): void
    {
        $this->period = 'last_12_months';
        $this->period_start = '';
        $this->period_end = '';
        $this->type = '';
        $this->status = '';
        $this->campus_id = '';
        $this->hospital_unit_id = '';
    }

    public function render(DashboardService $service)
    {
        if ($this->isPemohon()) {
            $overview = $service->pemohonOverview($this->filters());

            return view('livewire.dashboard.pemohon', [
                'total' => $overview['total'],
                'stats' => $overview['stats'],
                'statusItems' => $overview['status_items'],
                'recentApplications' => $overview['recent_applications'],
                'alerts' => $overview['alerts'],
                'quickActions' => $overview['quick_actions'],
                'notifications' => $this->notifications(),
                'unreadNotifications' => $this->unreadNotificationCount(),
            ])->layout('components.layouts.app', [
                'title' => $this->title,
            ]);
        }

        $overview = $service->overview($this->filters());
        $counts = collect($overview['stats'])->mapWithKeys(fn ($stat) => [$stat['key'] => $stat['value']])->all();

        return view('livewire.dashboard.index', [
            'stats' => $overview['stats'],
            'widgets' => $overview['widgets'],
            'charts' => $overview['charts'],
            'activities' => $overview['activities'],
            'recentApplications' => $overview['recent_applications'],
            'quickActions' => $service->quickActions(),
            'alerts' => $service->alertItems($counts),
            'types' => ApplicationType::cases(),
            'statuses' => ApplicationStatus::menuStatuses(),
            'campuses' => Campus::query()->active()->orderBy('name')->get(['id', 'name']),
            'hospitalUnits' => HospitalUnit::query()->active()->orderBy('name')->get(['id', 'name']),
            'notifications' => $this->notifications(),
            'unreadNotifications' => $this->unreadNotificationCount(),
            'chartKey' => md5(json_encode($this->filters())),
        ])->layout('components.layouts.app', [
            'title' => $this->title,
        ]);
    }

    public function markNotificationRead(string $id): void
    {
        $user = $this->notificationUser();
        if (! $user) {
            return;
        }

        $notification = $user->notifications()->whereKey($id)->first();
        $notification?->markAsRead();
    }

    public function markAllNotificationsRead(): void
    {
        $user = $this->notificationUser();
        $user?->unreadNotifications->markAsRead();
        $this->toastSuccess('Semua notifikasi ditandai telah dibaca.');
    }

    public function exportExcel(DashboardService $service)
    {
        if ($this->isPemohon()) {
            return null;
        }

        $overview = $service->overview($this->filters());

        return Excel::download(
            new DashboardSummaryExport($overview['summary_rows']),
            'dashboard-ringkasan-'.now()->format('Ymd-His').'.xlsx',
        );
    }

    public function exportPdf(DashboardService $service)
    {
        if ($this->isPemohon()) {
            return null;
        }

        $overview = $service->overview($this->filters());

        $pdf = Pdf::loadView('exports.dashboard-summary-pdf', [
            'rows' => $overview['summary_rows'],
            'generatedAt' => now(),
        ])->setPaper('a4');

        return response()->streamDownload(
            fn () => print ($pdf->output()),
            'dashboard-ringkasan-'.now()->format('Ymd-His').'.pdf',
        );
    }

    /**
     * @return array<string, mixed>
     */
    protected function filters(): array
    {
        $filters = [
            'period' => $this->period === 'custom' ? null : $this->period,
            'period_start' => $this->period_start ?: null,
            'period_end' => $this->period_end ?: null,
            'type' => $this->type ?: null,
            'status' => $this->status ?: null,
            'campus_id' => $this->campus_id ?: null,
            'hospital_unit_id' => $this->hospital_unit_id ?: null,
        ];

        $user = auth()->user();
        if ($user instanceof User && $user->isPemohon()) {
            return [
                'owned_by_user_id' => $user->id,
            ];
        }

        return $filters;
    }

    protected function isPemohon(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->isPemohon();
    }

    protected function notificationUser(): ?User
    {
        if (auth()->check()) {
            return auth()->user();
        }

        return User::query()->first();
    }

    protected function notifications()
    {
        $user = $this->notificationUser();
        if (! $user) {
            return collect();
        }

        return $user->notifications()->latest()->limit(12)->get();
    }

    protected function unreadNotificationCount(): int
    {
        $user = $this->notificationUser();

        return $user ? $user->unreadNotifications()->count() : 0;
    }
}
