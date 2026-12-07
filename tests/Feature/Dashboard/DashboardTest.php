<?php

namespace Tests\Feature\Dashboard;

use App\Exports\DashboardSummaryExport;
use App\Livewire\Dashboard\Index;
use App\Livewire\Notifications\Bell;
use App\Models\Applicant;
use App\Models\Application;
use App\Models\ApplicationActivity;
use App\Models\User;
use App\Notifications\Application\ApplicationCreatedNotification;
use App\Services\Dashboard\DashboardService;
use App\Support\Enums\ApplicationActivityType;
use App\Support\Enums\ApplicationStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_page_renders_with_real_statistics(): void
    {
        Application::factory()->research()->submitted()->create([
            'status' => ApplicationStatus::AwaitingVerification,
        ]);
        Application::factory()->dataCollection()->submitted()->create([
            'status' => ApplicationStatus::AwaitingTariff,
        ]);
        Application::factory()->research()->create([
            'status' => ApplicationStatus::Rejected,
            'registration_number' => 'DIKLAT/PEN/'.now()->year.'/9999',
            'submitted_at' => now(),
        ]);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSeeLivewire(Index::class)
            ->assertSee('Dashboard Monitoring')
            ->assertSee('Ringkasan Statistik')
            ->assertSee('Total Permohonan')
            ->assertSee('Quick Action')
            ->assertSee('Permohonan Terbaru')
            ->assertSee('Grafik Interaktif');
    }

    public function test_dashboard_service_returns_filtered_overview(): void
    {
        Application::factory()->research()->submitted()->count(2)->create([
            'status' => ApplicationStatus::AwaitingVerification,
        ]);
        Application::factory()->dataCollection()->submitted()->create([
            'status' => ApplicationStatus::AwaitingPayment,
        ]);

        $overview = app(DashboardService::class)->overview([
            'period' => 'last_12_months',
        ]);

        $this->assertSame(3, $overview['stats'][0]['value']);
        $this->assertGreaterThanOrEqual(2, collect($overview['stats'])->firstWhere('key', 'research')['value']);
        $this->assertSame(1, collect($overview['stats'])->firstWhere('key', 'data_collection')['value']);
        $this->assertArrayHasKey('per_month', $overview['charts']);
        $this->assertArrayHasKey('revenue', $overview['charts']);
        $this->assertArrayHasKey('sla', $overview['charts']);
        $this->assertNotEmpty($overview['summary_rows']);
    }

    public function test_dashboard_filter_by_status_updates_counts(): void
    {
        Application::factory()->research()->submitted()->create([
            'status' => ApplicationStatus::AwaitingVerification,
        ]);
        Application::factory()->research()->submitted()->create([
            'status' => ApplicationStatus::Rejected,
        ]);

        Livewire::test(Index::class)
            ->set('status', ApplicationStatus::Rejected->value)
            ->assertSee('Permohonan Ditolak')
            ->assertSet('status', ApplicationStatus::Rejected->value);
    }

    public function test_recent_activities_appear_on_dashboard(): void
    {
        $user = User::factory()->create(['name' => 'Petugas Dashboard']);
        $application = Application::factory()->research()->submitted()->create();

        ApplicationActivity::query()->create([
            'application_id' => $application->id,
            'type' => ApplicationActivityType::Submitted,
            'title' => 'Pengajuan dikirim',
            'description' => 'Berkas menunggu verifikasi',
            'performed_by' => $user->id,
            'occurred_at' => now(),
        ]);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Aktivitas Terbaru')
            ->assertSee('Pengajuan dikirim')
            ->assertSee('Petugas Dashboard');
    }

    public function test_notification_can_be_marked_as_read(): void
    {
        $user = User::factory()->create();
        $application = Application::factory()->research()->create();

        $user->notifyNow(new ApplicationCreatedNotification($application));

        $notification = $user->notifications()->first();
        $this->assertNotNull($notification);
        $this->assertNull($notification->read_at);

        $this->actingAs($user);

        Livewire::test(Index::class)
            ->call('markNotificationRead', $notification->id);

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_notification_bell_marks_all_as_read(): void
    {
        $user = User::factory()->create();
        $application = Application::factory()->research()->create();
        $user->notifyNow(new ApplicationCreatedNotification($application));

        $this->actingAs($user);

        Livewire::test(Bell::class)
            ->assertSee('Pengajuan baru dibuat')
            ->call('markAllRead');

        $this->assertSame(0, $user->fresh()->unreadNotifications()->count());
    }

    public function test_dashboard_export_excel_downloads(): void
    {
        Excel::fake();
        Excel::matchByRegex();
        Application::factory()->research()->submitted()->create();

        Livewire::test(Index::class)
            ->call('exportExcel');

        Excel::assertDownloaded(
            '/^dashboard-ringkasan-.+\.xlsx$/',
            fn (DashboardSummaryExport $export) => $export->collection()->isNotEmpty(),
        );
    }

    public function test_quick_actions_are_available(): void
    {
        $actions = app(DashboardService::class)->quickActions();

        $this->assertGreaterThanOrEqual(7, count($actions));
        $this->assertTrue(collect($actions)->contains(fn ($a) => $a['label'] === 'Buat Pengajuan'));
        $this->assertTrue(collect($actions)->contains(fn ($a) => $a['label'] === 'Laporan'));
    }

    public function test_pemohon_sees_dedicated_dashboard_with_own_applications_only(): void
    {
        $pemohon = User::factory()->create(['is_active' => true]);
        $pemohon->assignRole('Pemohon');
        $applicant = Applicant::factory()->create(['user_id' => $pemohon->id]);

        Application::factory()->research()->create([
            'applicant_id' => $applicant->id,
            'title' => 'Pengajuan Saya Sendiri',
            'status' => ApplicationStatus::AwaitingVerification,
        ]);
        Application::factory()->research()->create([
            'title' => 'Pengajuan Orang Lain',
            'status' => ApplicationStatus::AwaitingVerification,
        ]);

        $this->actingAs($pemohon);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Dashboard Pemohon')
            ->assertSee('Status Pengajuan Saat Ini')
            ->assertSee('Total Pengajuan Saya')
            ->assertSee('Pengajuan Saya Sendiri')
            ->assertDontSee('Pengajuan Orang Lain')
            ->assertDontSee('Dashboard Monitoring')
            ->assertDontSee('Grafik Interaktif')
            ->assertDontSee('Pendapatan Bulan Ini');
    }

    public function test_pemohon_overview_counts_only_own_applications(): void
    {
        $pemohon = User::factory()->create(['is_active' => true]);
        $pemohon->assignRole('Pemohon');
        $applicant = Applicant::factory()->create(['user_id' => $pemohon->id]);

        Application::factory()->research()->create([
            'applicant_id' => $applicant->id,
            'status' => ApplicationStatus::Draft,
        ]);
        Application::factory()->research()->create([
            'applicant_id' => $applicant->id,
            'status' => ApplicationStatus::AwaitingPayment,
        ]);
        Application::factory()->research()->create([
            'status' => ApplicationStatus::AwaitingPayment,
        ]);

        $overview = app(DashboardService::class)->pemohonOverview([
            'owned_by_user_id' => $pemohon->id,
        ]);

        $this->assertSame(2, $overview['total']);
        $this->assertSame(1, collect($overview['status_items'])->firstWhere('key', 'draft')['value']);
        $this->assertSame(1, collect($overview['status_items'])->firstWhere('key', 'awaiting_payment')['value']);
        $this->assertCount(5, $overview['quick_actions']);
    }
}
