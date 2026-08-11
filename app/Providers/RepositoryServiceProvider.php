<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class RepositoryServiceProvider extends ServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        \App\Contracts\Repositories\Master\ServiceRepositoryInterface::class => \App\Repositories\Master\ServiceRepository::class,
        \App\Contracts\Repositories\Master\ServiceRequirementRepositoryInterface::class => \App\Repositories\Master\ServiceRequirementRepository::class,
        \App\Contracts\Repositories\Master\CampusRepositoryInterface::class => \App\Repositories\Master\CampusRepository::class,
        \App\Contracts\Repositories\Master\EducationLevelRepositoryInterface::class => \App\Repositories\Master\EducationLevelRepository::class,
        \App\Contracts\Repositories\Master\StudyProgramRepositoryInterface::class => \App\Repositories\Master\StudyProgramRepository::class,
        \App\Contracts\Repositories\Master\MajorRepositoryInterface::class => \App\Repositories\Master\MajorRepository::class,
        \App\Contracts\Repositories\Master\HospitalUnitRepositoryInterface::class => \App\Repositories\Master\HospitalUnitRepository::class,
        \App\Contracts\Repositories\Master\ResearchTypeRepositoryInterface::class => \App\Repositories\Master\ResearchTypeRepository::class,
        \App\Contracts\Repositories\Master\TariffRepositoryInterface::class => \App\Repositories\Master\TariffRepository::class,
        \App\Contracts\Repositories\Master\BankAccountRepositoryInterface::class => \App\Repositories\Master\BankAccountRepository::class,
        \App\Contracts\Repositories\Master\SignatoryRepositoryInterface::class => \App\Repositories\Master\SignatoryRepository::class,
        \App\Contracts\Repositories\Master\LetterTemplateRepositoryInterface::class => \App\Repositories\Master\LetterTemplateRepository::class,
        \App\Contracts\Repositories\Master\EmailTemplateRepositoryInterface::class => \App\Repositories\Master\EmailTemplateRepository::class,
        \App\Contracts\Repositories\ApplicantRepositoryInterface::class => \App\Repositories\ApplicantRepository::class,
        \App\Contracts\Repositories\ApplicationRepositoryInterface::class => \App\Repositories\ApplicationRepository::class,
        \App\Contracts\Repositories\VerificationRepositoryInterface::class => \App\Repositories\VerificationRepository::class,
        \App\Contracts\Repositories\TariffDeterminationRepositoryInterface::class => \App\Repositories\TariffDeterminationRepository::class,
        \App\Contracts\Repositories\PaymentRepositoryInterface::class => \App\Repositories\PaymentRepository::class,
        \App\Contracts\Repositories\PaymentVerificationRepositoryInterface::class => \App\Repositories\PaymentVerificationRepository::class,
        \App\Contracts\Repositories\ApprovalRepositoryInterface::class => \App\Repositories\ApprovalRepository::class,
        \App\Contracts\Repositories\DashboardRepositoryInterface::class => \App\Repositories\DashboardRepository::class,
        \App\Contracts\Repositories\UserRepositoryInterface::class => \App\Repositories\UserRepository::class,
        \App\Contracts\Repositories\RoleRepositoryInterface::class => \App\Repositories\RoleRepository::class,
        \App\Contracts\Repositories\PermissionRepositoryInterface::class => \App\Repositories\PermissionRepository::class,
        \App\Contracts\Repositories\LoginLogRepositoryInterface::class => \App\Repositories\LoginLogRepository::class,
        \App\Contracts\Repositories\ReportRepositoryInterface::class => \App\Repositories\ReportRepository::class,
    ];

    public function register(): void
    {
        foreach ($this->bindings as $abstract => $concrete) {
            $this->app->bind($abstract, $concrete);
        }
    }
}
