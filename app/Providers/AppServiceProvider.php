<?php

namespace App\Providers;

use App\Models\ActivityCompletion;
use App\Models\Applicant;
use App\Models\Application;
use App\Models\ApplicationApproval;
use App\Models\Invoice;
use App\Models\IssuedLetter;
use App\Models\Master\BankAccount;
use App\Models\Master\Campus;
use App\Models\Master\EducationLevel;
use App\Models\Master\EmailTemplate;
use App\Models\Master\HospitalUnit;
use App\Models\Master\LetterTemplate;
use App\Models\Master\Major;
use App\Models\Master\ResearchType;
use App\Models\Master\Service as ServiceModel;
use App\Models\Master\ServiceRequirement;
use App\Models\Master\Signatory;
use App\Models\Master\StudyProgram;
use App\Models\Master\Tariff;
use App\Models\PaymentProofVersion;
use App\Models\PaymentSubmission;
use App\Models\User;
use App\Observers\ActivityCompletionObserver;
use App\Observers\ApplicantObserver;
use App\Observers\ApplicationApprovalObserver;
use App\Observers\ApplicationObserver;
use App\Observers\InvoiceObserver;
use App\Observers\IssuedLetterObserver;
use App\Observers\Master\BankAccountObserver;
use App\Observers\Master\CampusObserver;
use App\Observers\Master\EducationLevelObserver;
use App\Observers\Master\EmailTemplateObserver;
use App\Observers\Master\HospitalUnitObserver;
use App\Observers\Master\LetterTemplateObserver;
use App\Observers\Master\MajorObserver;
use App\Observers\Master\ResearchTypeObserver;
use App\Observers\Master\ServiceObserver;
use App\Observers\Master\ServiceRequirementObserver;
use App\Observers\Master\SignatoryObserver;
use App\Observers\Master\StudyProgramObserver;
use App\Observers\Master\TariffObserver;
use App\Observers\PaymentProofVersionObserver;
use App\Observers\PaymentSubmissionObserver;
use App\Observers\UserObserver;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());

        Vite::prefetch(concurrency: 3);

        ServiceModel::observe(ServiceObserver::class);
        ServiceRequirement::observe(ServiceRequirementObserver::class);
        Campus::observe(CampusObserver::class);
        EducationLevel::observe(EducationLevelObserver::class);
        StudyProgram::observe(StudyProgramObserver::class);
        Major::observe(MajorObserver::class);
        HospitalUnit::observe(HospitalUnitObserver::class);
        ResearchType::observe(ResearchTypeObserver::class);
        Tariff::observe(TariffObserver::class);
        BankAccount::observe(BankAccountObserver::class);
        Signatory::observe(SignatoryObserver::class);
        LetterTemplate::observe(LetterTemplateObserver::class);
        EmailTemplate::observe(EmailTemplateObserver::class);
        Applicant::observe(ApplicantObserver::class);
        Application::observe(ApplicationObserver::class);
        Invoice::observe(InvoiceObserver::class);
        PaymentSubmission::observe(PaymentSubmissionObserver::class);
        PaymentProofVersion::observe(PaymentProofVersionObserver::class);
        ApplicationApproval::observe(ApplicationApprovalObserver::class);
        IssuedLetter::observe(IssuedLetterObserver::class);
        ActivityCompletion::observe(ActivityCompletionObserver::class);
        User::observe(UserObserver::class);
    }
}
