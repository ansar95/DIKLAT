<?php

use App\Http\Controllers\LetterFileController;
use App\Http\Controllers\MagangFileController;
use App\Http\Controllers\MagangSuratSelesaiFileController;
use App\Livewire\Applicants\Form as ApplicantForm;
use App\Livewire\Applicants\Index as ApplicantsIndex;
use App\Livewire\Applicants\Show as ApplicantShow;
use App\Livewire\Applications\Form as ApplicationForm;
use App\Livewire\Applications\Index as ApplicationsIndex;
use App\Livewire\Applications\Show as ApplicationShow;
use App\Livewire\Approvals\Archive as ApprovalsArchive;
use App\Livewire\Approvals\Index as ApprovalsIndex;
use App\Livewire\Approvals\Show as ApprovalsShow;
use App\Livewire\Auth\Landing;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Livewire\Completion\ConfirmForm as CompletionConfirmForm;
use App\Livewire\Completion\Index as CompletionIndex;
use App\Livewire\Completion\MyActivities as CompletionMyActivities;
use App\Livewire\Completion\Show as CompletionShow;
use App\Livewire\Dashboard\Index as DashboardIndex;
use App\Livewire\DesignSystem\UiKit;
use App\Livewire\Letters\Index as LettersIndex;
use App\Livewire\Letters\Show as LettersShow;
use App\Livewire\Letters\Verify as LetterVerify;
use App\Livewire\LoginLogs\Index as LoginLogsIndex;
use App\Livewire\Magang\Orientasi\Form as MagangOrientasiForm;
use App\Livewire\Magang\Orientasi\Index as MagangOrientasiIndex;
use App\Livewire\Magang\Orientasi\Show as MagangOrientasiShow;
use App\Livewire\Magang\Pemantauan\Index as MagangPemantauanIndex;
use App\Livewire\Magang\Pemantauan\Show as MagangPemantauanShow;
use App\Livewire\Magang\Pembayaran\Index as MagangPembayaranIndex;
use App\Livewire\Magang\Penempatan\Index as MagangPenempatanIndex;
use App\Livewire\Magang\Penempatan\Show as MagangPenempatanShow;
use App\Livewire\Magang\Penilaian\Index as MagangPenilaianIndex;
use App\Livewire\Magang\Penilaian\Show as MagangPenilaianShow;
use App\Livewire\Magang\Peserta\Index as MagangPesertaIndex;
use App\Livewire\Magang\Peserta\Revision as MagangPesertaRevision;
use App\Livewire\Magang\Peserta\Show as MagangPesertaShow;
use App\Livewire\Magang\Portal\Index as MagangPortalIndex;
use App\Livewire\Magang\Portal\Invoice as MagangPortalInvoice;
use App\Livewire\Magang\Portal\Show as MagangPortalShow;
use App\Livewire\Magang\Seminar\Index as MagangSeminarIndex;
use App\Livewire\Magang\Seminar\JadwalForm as MagangSeminarJadwalForm;
use App\Livewire\Magang\Seminar\JadwalShow as MagangSeminarJadwalShow;
use App\Livewire\Magang\Seminar\Pilihan as MagangSeminarPilihan;
use App\Livewire\Magang\Seminar\Show as MagangSeminarShow;
use App\Livewire\Magang\SuratMasuk\Form as MagangSuratMasukForm;
use App\Livewire\Magang\SuratMasuk\Index as MagangSuratMasukIndex;
use App\Livewire\Magang\SuratMasuk\Show as MagangSuratMasukShow;
use App\Livewire\Magang\SuratSelesai\Index as MagangSuratSelesaiIndex;
use App\Livewire\Magang\SuratSelesai\Show as MagangSuratSelesaiShow;
use App\Livewire\Magang\Tagihan\Show as MagangTagihanShow;
use App\Livewire\Magang\Tarif\Form as MagangTarifForm;
use App\Livewire\Magang\Tarif\Index as MagangTarifIndex;
use App\Livewire\Magang\Verifikasi\Index as MagangVerifikasiIndex;
use App\Livewire\Magang\Verifikasi\Show as MagangVerifikasiShow;
use App\Livewire\MasterData\AssessmentPredicates\Index as AssessmentPredicatesIndex;
use App\Livewire\MasterData\BankAccounts\Index as BankAccountsIndex;
use App\Livewire\MasterData\Campuses\Index as CampusesIndex;
use App\Livewire\MasterData\ClinicalInstructors\Index as ClinicalInstructorsIndex;
use App\Livewire\MasterData\EducationLevels\Index as EducationLevelsIndex;
use App\Livewire\MasterData\EmailTemplates\Index as EmailTemplatesIndex;
use App\Livewire\MasterData\HospitalUnits\Index as HospitalUnitsIndex;
use App\Livewire\MasterData\Index as MasterDataIndex;
use App\Livewire\MasterData\LetterTemplates\Create as LetterTemplatesCreate;
use App\Livewire\MasterData\LetterTemplates\Edit as LetterTemplatesEdit;
use App\Livewire\MasterData\LetterTemplates\Index as LetterTemplatesIndex;
use App\Livewire\MasterData\Majors\Index as MajorsIndex;
use App\Livewire\MasterData\MonitoringAspects\Index as MonitoringAspectsIndex;
use App\Livewire\MasterData\ResearchTypes\Index as ResearchTypesIndex;
use App\Livewire\MasterData\ServiceRequirements\Index as ServiceRequirementsIndex;
use App\Livewire\MasterData\Services\Index as ServicesIndex;
use App\Livewire\MasterData\Signatories\Index as SignatoriesIndex;
use App\Livewire\MasterData\StudyPrograms\Index as StudyProgramsIndex;
use App\Livewire\MasterData\Tariffs\Index as TariffsIndex;
use App\Livewire\Payments\History as PaymentsHistory;
use App\Livewire\Payments\Index as PaymentsIndex;
use App\Livewire\Payments\Show as PaymentsShow;
use App\Livewire\PaymentVerification\Index as PaymentVerificationIndex;
use App\Livewire\PaymentVerification\Show as PaymentVerificationShow;
use App\Livewire\Permissions\Index as PermissionsIndex;
use App\Livewire\Profile\Edit as ProfileEdit;
use App\Livewire\Reports\Applications as ReportsApplications;
use App\Livewire\Reports\AuditTrail as ReportsAuditTrail;
use App\Livewire\Reports\DocumentArchive as ReportsDocumentArchive;
use App\Livewire\Reports\LetterArchive as ReportsLetterArchive;
use App\Livewire\Reports\Letters as ReportsLetters;
use App\Livewire\Reports\Payments as ReportsPayments;
use App\Livewire\Reports\Revenue as ReportsRevenue;
use App\Livewire\Reports\Summary as ReportsSummary;
use App\Livewire\Roles\AccessMatrix as RolesAccessMatrix;
use App\Livewire\Roles\Index as RolesIndex;
use App\Livewire\Settings\Index as SettingsIndex;
use App\Livewire\Tariff\Index as TariffIndex;
use App\Livewire\Tariff\Show as TariffShow;
use App\Livewire\Users\AccessMatrix as UsersAccessMatrix;
use App\Livewire\Users\Index as UsersIndex;
use App\Livewire\Verification\Index as VerificationIndex;
use App\Livewire\Verification\Show as VerificationShow;
use App\Services\Auth\StaffAuthService;
use Illuminate\Support\Facades\Route;

Route::get('/', Landing::class)->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', Login::class)->name('login');
    Route::get('/register', Register::class)->name('register');
});

Route::post('/logout', function (StaffAuthService $authService) {
    $authService->logout(request());
    request()->session()->invalidate();
    request()->session()->regenerateToken();

    return redirect()->route('home');
})->name('logout')->middleware('auth');

Route::get('/verifikasi-surat/{uuid}', LetterVerify::class)->name('letters.verify');

Route::get('/portal/pemohon/{applicant}/invoice/{invoice}', function (string $applicant, string $invoice) {
    return redirect()->route('payments.show', $invoice);
})->name('applicant-portal.invoice');

Route::middleware(['auth', 'active'])->group(function (): void {
    Route::get('/dashboard', DashboardIndex::class)->name('dashboard');

    Route::get('/design-system/ui-kit', UiKit::class)->name('design-system.ui-kit');

    Route::prefix('master-data')->name('master-data.')->group(function (): void {
        Route::get('/', MasterDataIndex::class)->name('index');
        Route::get('/layanan', ServicesIndex::class)->name('services');
        Route::get('/persyaratan', ServiceRequirementsIndex::class)->name('requirements');
        Route::get('/kampus', CampusesIndex::class)->name('campuses');
        Route::get('/jenjang', EducationLevelsIndex::class)->name('education-levels');
        Route::get('/program-studi', StudyProgramsIndex::class)->name('study-programs');
        Route::get('/jurusan', MajorsIndex::class)->name('majors');
        Route::get('/unit-instalasi', HospitalUnitsIndex::class)->name('hospital-units');
        Route::get('/clinical-instructor', ClinicalInstructorsIndex::class)->name('clinical-instructors');
        Route::get('/aspek-pemantauan', MonitoringAspectsIndex::class)->name('monitoring-aspects');
        Route::get('/predikat', AssessmentPredicatesIndex::class)->name('predicates');
        Route::get('/jenis-penelitian', ResearchTypesIndex::class)->name('research-types');
        Route::get('/tarif', TariffsIndex::class)->name('tariffs');
        Route::get('/rekening', BankAccountsIndex::class)->name('bank-accounts');
        Route::get('/penandatangan', SignatoriesIndex::class)->name('signatories');
        Route::get('/template-surat', LetterTemplatesIndex::class)->name('letter-templates');
        Route::get('/template-surat/tambah', LetterTemplatesCreate::class)->name('letter-templates.create');
        Route::get('/template-surat/{template}/edit', LetterTemplatesEdit::class)->name('letter-templates.edit');
        Route::get('/template-email', EmailTemplatesIndex::class)->name('email-templates');
    });

    Route::prefix('pemohon')->name('applicants.')->group(function (): void {
        Route::get('/', ApplicantsIndex::class)->name('index');
        Route::get('/tambah', ApplicantForm::class)->name('create');
        Route::get('/{applicant}', ApplicantShow::class)->name('show');
        Route::get('/{applicant}/ubah', ApplicantForm::class)->name('edit');
    });

    Route::prefix('pengajuan')->name('applications.')->group(function (): void {
        Route::get('/', ApplicationsIndex::class)->name('index');
        Route::get('/tambah', ApplicationForm::class)->name('create');
        Route::get('/penelitian', ApplicationsIndex::class)->name('research');
        Route::get('/pengambilan-data', ApplicationsIndex::class)->name('data-collection');
        Route::get('/draft', ApplicationsIndex::class)->name('draft');
        Route::get('/menunggu-verifikasi', ApplicationsIndex::class)->name('awaiting-verification');
        Route::get('/direvisi', ApplicationsIndex::class)->name('revision');
        Route::get('/menunggu-pembayaran', ApplicationsIndex::class)->name('awaiting-payment');
        Route::get('/menunggu-persetujuan', ApplicationsIndex::class)->name('awaiting-approval');
        Route::get('/selesai', ApplicationsIndex::class)->name('completed');
        Route::get('/ditolak', ApplicationsIndex::class)->name('rejected');
        Route::get('/menunggu-penetapan-tarif', ApplicationsIndex::class)->name('awaiting-tariff');
        Route::get('/{application}', ApplicationShow::class)->name('show');
        Route::get('/{application}/ubah', ApplicationForm::class)->name('edit');
    });

    Route::prefix('verifikasi-berkas')->name('verification.')->group(function (): void {
        Route::get('/', VerificationIndex::class)->name('index');
        Route::get('/menunggu', VerificationIndex::class)->name('awaiting');
        Route::get('/perlu-revisi', VerificationIndex::class)->name('revision');
        Route::get('/disetujui', VerificationIndex::class)->name('approved');
        Route::get('/ditolak', VerificationIndex::class)->name('rejected');
        Route::get('/{application}', VerificationShow::class)->name('show');
    });

    Route::prefix('penetapan-tarif')->name('tariff.')->group(function (): void {
        Route::get('/', TariffIndex::class)->name('index');
        Route::get('/menunggu', TariffIndex::class)->name('awaiting');
        Route::get('/ditetapkan', TariffIndex::class)->name('determined');
        Route::get('/menunggu-pembayaran', TariffIndex::class)->name('awaiting-payment');
        Route::get('/{application}', TariffShow::class)->name('show');
    });

    Route::prefix('pembayaran')->name('payments.')->group(function (): void {
        Route::get('/', PaymentsIndex::class)->name('index');
        Route::get('/menunggu', PaymentsIndex::class)->name('awaiting');
        Route::get('/riwayat', PaymentsHistory::class)->name('history');
        Route::get('/{invoice}', PaymentsShow::class)->name('show');
    });

    Route::prefix('verifikasi-pembayaran')->name('payment-verification.')->group(function (): void {
        Route::get('/', PaymentVerificationIndex::class)->name('index');
        Route::get('/menunggu', PaymentVerificationIndex::class)->name('awaiting');
        Route::get('/disetujui', PaymentVerificationIndex::class)->name('approved');
        Route::get('/upload-ulang', PaymentVerificationIndex::class)->name('reupload');
        Route::get('/ditolak', PaymentVerificationIndex::class)->name('rejected');
        Route::get('/{submission}', PaymentVerificationShow::class)->name('show');
    });

    Route::view('/workspace', 'pages.module', [
        'title' => 'Workspace Permohonan',
        'description' => 'Ruang kerja petugas untuk menelaah dan memproses permohonan.',
        'icon' => 'heroicon-o-briefcase',
    ])->name('workspace.index');

    Route::prefix('persetujuan')->name('approvals.')->group(function (): void {
        Route::get('/', ApprovalsIndex::class)->name('index');
        Route::get('/menunggu', ApprovalsIndex::class)->name('awaiting');
        Route::get('/disetujui', ApprovalsIndex::class)->name('approved');
        Route::get('/ditolak', ApprovalsIndex::class)->name('rejected');
        Route::get('/surat-terbit', ApprovalsIndex::class)->name('issued');
        Route::get('/arsip-surat', ApprovalsArchive::class)->name('archive');
        Route::get('/{application}', ApprovalsShow::class)->name('show');
    });

    Route::prefix('penyelesaian-kegiatan')->name('completion.')->group(function (): void {
        Route::get('/', CompletionIndex::class)->name('index');
        Route::get('/menunggu-konfirmasi', CompletionIndex::class)->name('awaiting-confirmation');
        Route::get('/menunggu-verifikasi', CompletionIndex::class)->name('awaiting-verification');
        Route::get('/perlu-revisi', CompletionIndex::class)->name('revision');
        Route::get('/selesai', CompletionIndex::class)->name('completed');
        Route::get('/ditolak', CompletionIndex::class)->name('rejected');
        Route::get('/{application}', CompletionShow::class)->name('show');
    });

    Route::prefix('kegiatan-saya')->name('completion.')->group(function (): void {
        Route::get('/', CompletionMyActivities::class)->name('mine');
        Route::get('/{application}/konfirmasi', CompletionConfirmForm::class)->name('confirm');
    });

    Route::prefix('magang')->name('magang.')->group(function (): void {
        Route::get('/surat-masuk', MagangSuratMasukIndex::class)->name('surat-masuk.index');
        Route::get('/surat-masuk/tambah', MagangSuratMasukForm::class)->name('surat-masuk.create');
        Route::get('/surat-masuk/{suratMasuk}/file', [MagangFileController::class, 'letter'])->name('surat-masuk.file');
        Route::get('/surat-masuk/{suratMasuk}/ubah', MagangSuratMasukForm::class)->name('surat-masuk.edit');
        Route::get('/surat-masuk/{suratMasuk}', MagangSuratMasukShow::class)->name('surat-masuk.show');
        Route::get('/peserta', MagangPesertaIndex::class)->name('peserta.index');
        Route::get('/peserta/dokumen/{dokumen}', [MagangFileController::class, 'document'])->name('peserta.dokumen');
        Route::get('/peserta/{peserta}/perbaikan', MagangPesertaRevision::class)->name('peserta.revision');
        Route::get('/peserta/{peserta}', MagangPesertaShow::class)->name('peserta.show');
        Route::get('/verifikasi', MagangVerifikasiIndex::class)->name('verifikasi.index');
        Route::get('/verifikasi/{peserta}', MagangVerifikasiShow::class)->name('verifikasi.show');
        Route::get('/penetapan-tarif', MagangTarifIndex::class)->name('tarif.index');
        Route::get('/penetapan-tarif/{peserta}', MagangTarifForm::class)->name('tarif.create');
        Route::get('/tagihan/{tagihan}', MagangTagihanShow::class)->name('tagihan.show');
        Route::get('/verifikasi-pembayaran', MagangPembayaranIndex::class)->name('pembayaran.index');
        Route::get('/pembayaran/bukti/{pembayaran}', [MagangFileController::class, 'payment'])->name('pembayaran.bukti');
        Route::get('/portal', MagangPortalIndex::class)->name('portal.index');
        Route::get('/portal/permohonan/{suratMasuk}', MagangPortalShow::class)->name('portal.show');
        Route::get('/portal/tagihan/{tagihan}', MagangPortalInvoice::class)->name('portal.invoice');
        Route::get('/orientasi', MagangOrientasiIndex::class)->name('orientasi.index');
        Route::get('/orientasi/tambah', MagangOrientasiForm::class)->name('orientasi.create');
        Route::get('/orientasi/{orientasi}/ubah', MagangOrientasiForm::class)->name('orientasi.edit');
        Route::get('/orientasi/{orientasi}', MagangOrientasiShow::class)->name('orientasi.show');
        Route::get('/penempatan', MagangPenempatanIndex::class)->name('penempatan.index');
        Route::get('/penempatan/{peserta}', MagangPenempatanShow::class)->name('penempatan.show');
        Route::get('/pemantauan', MagangPemantauanIndex::class)->name('pemantauan.index');
        Route::get('/pemantauan/{penempatan}', MagangPemantauanShow::class)->name('pemantauan.show');
        Route::get('/penilaian-akhir', MagangPenilaianIndex::class)->name('penilaian.index');
        Route::get('/penilaian-akhir/{peserta}', MagangPenilaianShow::class)->name('penilaian.show');
        Route::get('/seminar', MagangSeminarIndex::class)->name('seminar.index');
        Route::get('/seminar/pengajuan/{pengajuan}', MagangSeminarShow::class)->name('seminar.show');
        Route::get('/seminar/peserta/{peserta}', MagangSeminarPilihan::class)->name('seminar.pilihan');
        Route::get('/seminar/jadwal/tambah', MagangSeminarJadwalForm::class)->name('seminar.jadwal.create');
        Route::get('/seminar/jadwal/{jadwal}/ubah', MagangSeminarJadwalForm::class)->name('seminar.jadwal.edit');
        Route::get('/seminar/jadwal/{jadwal}', MagangSeminarJadwalShow::class)->name('seminar.jadwal.show');
        Route::get('/portal/seminar/{peserta}', MagangSeminarPilihan::class)->name('portal.seminar');
        Route::get('/surat-selesai', MagangSuratSelesaiIndex::class)->name('surat-selesai.index');
        Route::get('/surat-selesai/peserta/{peserta}', MagangSuratSelesaiShow::class)->name('surat-selesai.show');
        Route::get('/surat-selesai/peserta/{peserta}/preview', [MagangSuratSelesaiFileController::class, 'preview'])->name('surat-selesai.preview');
        Route::get('/surat-selesai/{surat:uuid}/lihat', [MagangSuratSelesaiFileController::class, 'view'])->name('surat-selesai.view');
        Route::get('/surat-selesai/{surat:uuid}/unduh', [MagangSuratSelesaiFileController::class, 'download'])->name('surat-selesai.download');
        Route::get('/surat-selesai/{surat:uuid}/cetak', [MagangSuratSelesaiFileController::class, 'print'])->name('surat-selesai.print');
    });

    Route::prefix('surat-izin')->name('letters.')->group(function (): void {
        Route::get('/', LettersIndex::class)->name('mine');
        Route::get('/{letter}/preview', [LetterFileController::class, 'preview'])->name('preview');
        Route::get('/{letter}/unduh', [LetterFileController::class, 'download'])->name('download');
        Route::get('/{letter}', LettersShow::class)->name('show');
    });

    Route::redirect('/surat', '/surat-izin')->name('letters.index');

    Route::prefix('laporan')->name('reports.')->group(function (): void {
        Route::get('/', ReportsSummary::class)->name('index');
        Route::get('/permohonan', ReportsApplications::class)->name('applications');
        Route::get('/penelitian', ReportsApplications::class)->name('research');
        Route::get('/pengambilan-data', ReportsApplications::class)->name('data-collection');
        Route::get('/pembayaran', ReportsPayments::class)->name('payments');
        Route::get('/pendapatan', ReportsRevenue::class)->name('revenue');
        Route::get('/surat-izin', ReportsLetters::class)->name('letters');
        Route::get('/arsip-surat', ReportsLetterArchive::class)->name('letter-archive');
        Route::get('/arsip-dokumen', ReportsDocumentArchive::class)->name('document-archive');
        Route::get('/audit-trail', ReportsAuditTrail::class)->name('audit-trail');
    });

    Route::get('/pengaturan', SettingsIndex::class)->name('settings.index');

    Route::prefix('manajemen-pengguna')->group(function (): void {
        Route::get('/pengguna', UsersIndex::class)->name('users.index');
        Route::get('/hak-akses-pengguna', UsersAccessMatrix::class)->name('users.access');
        Route::get('/role', RolesIndex::class)->name('roles.index');
        Route::get('/permission', PermissionsIndex::class)->name('permissions.index');
        Route::get('/hak-akses-role', RolesAccessMatrix::class)->name('roles.access');
        Route::get('/role/{role}/access', RolesAccessMatrix::class)->name('roles.access.role');
        Route::get('/log-login', LoginLogsIndex::class)->name('login-logs.index');
    });

    Route::get('/profil', ProfileEdit::class)->name('profile.edit');
});
