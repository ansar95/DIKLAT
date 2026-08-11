<?php

namespace Tests\Feature\Report;

use App\Exports\ReportApplicationsExport;
use App\Livewire\Reports\Applications;
use App\Livewire\Reports\AuditTrail;
use App\Livewire\Reports\Summary;
use App\Models\Application;
use App\Support\Enums\ApplicationStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class ReportModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_summary_page_ok_as_superadmin(): void
    {
        $this->get(route('reports.index'))
            ->assertOk()
            ->assertSeeLivewire(Summary::class)
            ->assertSee('Ringkasan Laporan')
            ->assertSee('Total Permohonan');
    }

    public function test_applications_page_shows_data_when_application_factory_created(): void
    {
        $application = Application::factory()->research()->submitted()->create([
            'status' => ApplicationStatus::AwaitingVerification,
            'title' => 'Judul Penelitian Khusus Test',
        ]);

        $this->get(route('reports.applications'))
            ->assertOk()
            ->assertSeeLivewire(Applications::class)
            ->assertSee($application->displayNumber())
            ->assertSee('Judul Penelitian Khusus Test');
    }

    public function test_export_excel_faked(): void
    {
        Excel::fake();
        Excel::matchByRegex();

        Application::factory()->research()->submitted()->create([
            'status' => ApplicationStatus::AwaitingVerification,
        ]);

        Livewire::test(Applications::class)
            ->call('exportExcel');

        Excel::assertDownloaded(
            '/^laporan-permohonan-.+\.xlsx$/',
            fn (ReportApplicationsExport $export) => $export->collection()->isNotEmpty(),
        );
    }

    public function test_audit_trail_page_ok(): void
    {
        $this->get(route('reports.audit-trail'))
            ->assertOk()
            ->assertSeeLivewire(AuditTrail::class)
            ->assertSee('Audit Trail');
    }

    public function test_guest_redirected_from_reports(): void
    {
        Auth::logout();

        $this->get(route('reports.index'))
            ->assertRedirect(route('login'));
    }
}
