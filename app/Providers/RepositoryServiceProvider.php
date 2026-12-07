<?php

namespace App\Providers;

use App\Contracts\Repositories\ActivityCompletionRepositoryInterface;
use App\Contracts\Repositories\ApplicantRepositoryInterface;
use App\Contracts\Repositories\ApplicationRepositoryInterface;
use App\Contracts\Repositories\ApprovalRepositoryInterface;
use App\Contracts\Repositories\DashboardRepositoryInterface;
use App\Contracts\Repositories\LoginLogRepositoryInterface;
use App\Contracts\Repositories\MagangOrientasiRepositoryInterface;
use App\Contracts\Repositories\MagangPemantauanRepositoryInterface;
use App\Contracts\Repositories\MagangPenempatanRepositoryInterface;
use App\Contracts\Repositories\MagangPenilaianAkhirRepositoryInterface;
use App\Contracts\Repositories\MagangPesertaRepositoryInterface;
use App\Contracts\Repositories\MagangSeminarJadwalRepositoryInterface;
use App\Contracts\Repositories\MagangSeminarRepositoryInterface;
use App\Contracts\Repositories\MagangSuratMasukRepositoryInterface;
use App\Contracts\Repositories\MagangSuratSelesaiRepositoryInterface;
use App\Contracts\Repositories\MagangTagihanRepositoryInterface;
use App\Contracts\Repositories\Master\AssessmentPredicateRepositoryInterface;
use App\Contracts\Repositories\Master\BankAccountRepositoryInterface;
use App\Contracts\Repositories\Master\CampusRepositoryInterface;
use App\Contracts\Repositories\Master\ClinicalInstructorRepositoryInterface;
use App\Contracts\Repositories\Master\EducationLevelRepositoryInterface;
use App\Contracts\Repositories\Master\EmailTemplateRepositoryInterface;
use App\Contracts\Repositories\Master\HospitalUnitRepositoryInterface;
use App\Contracts\Repositories\Master\LetterTemplateRepositoryInterface;
use App\Contracts\Repositories\Master\MajorRepositoryInterface;
use App\Contracts\Repositories\Master\MonitoringAspectRepositoryInterface;
use App\Contracts\Repositories\Master\ResearchTypeRepositoryInterface;
use App\Contracts\Repositories\Master\ServiceRepositoryInterface;
use App\Contracts\Repositories\Master\ServiceRequirementRepositoryInterface;
use App\Contracts\Repositories\Master\SignatoryRepositoryInterface;
use App\Contracts\Repositories\Master\StudyProgramRepositoryInterface;
use App\Contracts\Repositories\Master\TariffRepositoryInterface;
use App\Contracts\Repositories\PaymentRepositoryInterface;
use App\Contracts\Repositories\PaymentVerificationRepositoryInterface;
use App\Contracts\Repositories\PermissionRepositoryInterface;
use App\Contracts\Repositories\ReportRepositoryInterface;
use App\Contracts\Repositories\RoleRepositoryInterface;
use App\Contracts\Repositories\TariffDeterminationRepositoryInterface;
use App\Contracts\Repositories\UserRepositoryInterface;
use App\Contracts\Repositories\VerificationRepositoryInterface;
use App\Repositories\ActivityCompletionRepository;
use App\Repositories\ApplicantRepository;
use App\Repositories\ApplicationRepository;
use App\Repositories\ApprovalRepository;
use App\Repositories\DashboardRepository;
use App\Repositories\LoginLogRepository;
use App\Repositories\MagangOrientasiRepository;
use App\Repositories\MagangPemantauanRepository;
use App\Repositories\MagangPenempatanRepository;
use App\Repositories\MagangPenilaianAkhirRepository;
use App\Repositories\MagangPesertaRepository;
use App\Repositories\MagangSeminarJadwalRepository;
use App\Repositories\MagangSeminarRepository;
use App\Repositories\MagangSuratMasukRepository;
use App\Repositories\MagangSuratSelesaiRepository;
use App\Repositories\MagangTagihanRepository;
use App\Repositories\Master\AssessmentPredicateRepository;
use App\Repositories\Master\BankAccountRepository;
use App\Repositories\Master\CampusRepository;
use App\Repositories\Master\ClinicalInstructorRepository;
use App\Repositories\Master\EducationLevelRepository;
use App\Repositories\Master\EmailTemplateRepository;
use App\Repositories\Master\HospitalUnitRepository;
use App\Repositories\Master\LetterTemplateRepository;
use App\Repositories\Master\MajorRepository;
use App\Repositories\Master\MonitoringAspectRepository;
use App\Repositories\Master\ResearchTypeRepository;
use App\Repositories\Master\ServiceRepository;
use App\Repositories\Master\ServiceRequirementRepository;
use App\Repositories\Master\SignatoryRepository;
use App\Repositories\Master\StudyProgramRepository;
use App\Repositories\Master\TariffRepository;
use App\Repositories\PaymentRepository;
use App\Repositories\PaymentVerificationRepository;
use App\Repositories\PermissionRepository;
use App\Repositories\ReportRepository;
use App\Repositories\RoleRepository;
use App\Repositories\TariffDeterminationRepository;
use App\Repositories\UserRepository;
use App\Repositories\VerificationRepository;
use Illuminate\Support\ServiceProvider;

class RepositoryServiceProvider extends ServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        ServiceRepositoryInterface::class => ServiceRepository::class,
        ServiceRequirementRepositoryInterface::class => ServiceRequirementRepository::class,
        CampusRepositoryInterface::class => CampusRepository::class,
        EducationLevelRepositoryInterface::class => EducationLevelRepository::class,
        StudyProgramRepositoryInterface::class => StudyProgramRepository::class,
        MajorRepositoryInterface::class => MajorRepository::class,
        HospitalUnitRepositoryInterface::class => HospitalUnitRepository::class,
        ResearchTypeRepositoryInterface::class => ResearchTypeRepository::class,
        TariffRepositoryInterface::class => TariffRepository::class,
        BankAccountRepositoryInterface::class => BankAccountRepository::class,
        SignatoryRepositoryInterface::class => SignatoryRepository::class,
        LetterTemplateRepositoryInterface::class => LetterTemplateRepository::class,
        EmailTemplateRepositoryInterface::class => EmailTemplateRepository::class,
        ApplicantRepositoryInterface::class => ApplicantRepository::class,
        ApplicationRepositoryInterface::class => ApplicationRepository::class,
        VerificationRepositoryInterface::class => VerificationRepository::class,
        TariffDeterminationRepositoryInterface::class => TariffDeterminationRepository::class,
        PaymentRepositoryInterface::class => PaymentRepository::class,
        PaymentVerificationRepositoryInterface::class => PaymentVerificationRepository::class,
        ApprovalRepositoryInterface::class => ApprovalRepository::class,
        DashboardRepositoryInterface::class => DashboardRepository::class,
        UserRepositoryInterface::class => UserRepository::class,
        RoleRepositoryInterface::class => RoleRepository::class,
        PermissionRepositoryInterface::class => PermissionRepository::class,
        LoginLogRepositoryInterface::class => LoginLogRepository::class,
        ReportRepositoryInterface::class => ReportRepository::class,
        ActivityCompletionRepositoryInterface::class => ActivityCompletionRepository::class,
        MagangSuratMasukRepositoryInterface::class => MagangSuratMasukRepository::class,
        MagangPesertaRepositoryInterface::class => MagangPesertaRepository::class,
        MagangTagihanRepositoryInterface::class => MagangTagihanRepository::class,
        MagangOrientasiRepositoryInterface::class => MagangOrientasiRepository::class,
        MagangPenempatanRepositoryInterface::class => MagangPenempatanRepository::class,
        ClinicalInstructorRepositoryInterface::class => ClinicalInstructorRepository::class,
        MonitoringAspectRepositoryInterface::class => MonitoringAspectRepository::class,
        MagangPemantauanRepositoryInterface::class => MagangPemantauanRepository::class,
        AssessmentPredicateRepositoryInterface::class => AssessmentPredicateRepository::class,
        MagangPenilaianAkhirRepositoryInterface::class => MagangPenilaianAkhirRepository::class,
        MagangSeminarRepositoryInterface::class => MagangSeminarRepository::class,
        MagangSeminarJadwalRepositoryInterface::class => MagangSeminarJadwalRepository::class,
        MagangSuratSelesaiRepositoryInterface::class => MagangSuratSelesaiRepository::class,
    ];

    public function register(): void
    {
        foreach ($this->bindings as $abstract => $concrete) {
            $this->app->bind($abstract, $concrete);
        }
    }
}
