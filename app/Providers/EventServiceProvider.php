<?php

namespace App\Providers;

use App\Events\Applicant\ApplicantCreated;
use App\Events\Applicant\ApplicantUpdated;
use App\Events\Application\ApplicationCreated;
use App\Events\Application\ApplicationSubmitted;
use App\Events\Application\ApplicationUpdated;
use App\Events\Approval\ApplicationApprovalRejected;
use App\Events\Approval\ApplicationApproved;
use App\Events\Approval\ApplicationReturnedToStage;
use App\Events\Completion\CompletionApproved;
use App\Events\Completion\CompletionRejected;
use App\Events\Completion\CompletionRevisionRequested;
use App\Events\Completion\CompletionSubmitted;
use App\Events\Payment\PaymentApproved;
use App\Events\Payment\PaymentProofSubmitted;
use App\Events\Payment\PaymentRejected;
use App\Events\Payment\PaymentReuploadRequested;
use App\Events\Tariff\InvoiceCreated;
use App\Events\User\UserActivated;
use App\Events\User\UserCreated;
use App\Events\User\UserDeactivated;
use App\Events\User\UserPasswordReset;
use App\Events\User\UserRoleChanged;
use App\Events\User\UserUpdated;
use App\Events\Verification\ApplicationRejectedAfterVerification;
use App\Events\Verification\ApplicationRevisionRequested;
use App\Events\Verification\ApplicationVerificationApproved;
use App\Listeners\Applicant\SendApplicantCreatedNotification;
use App\Listeners\Applicant\SendApplicantUpdatedNotification;
use App\Listeners\Application\SendApplicationCreatedNotification;
use App\Listeners\Application\SendApplicationSubmittedEmail;
use App\Listeners\Application\SendApplicationSubmittedNotification;
use App\Listeners\Application\SendApplicationUpdatedNotification;
use App\Listeners\Approval\NotifyStaffApprovalDecision;
use App\Listeners\Completion\NotifyCompletionStatusChanged;
use App\Listeners\Payment\NotifyStaffPaymentProofSubmitted;
use App\Listeners\Payment\NotifyStaffPaymentVerified;
use App\Listeners\Tariff\NotifyStaffInvoiceCreated;
use App\Listeners\User\NotifyUserActivated;
use App\Listeners\User\NotifyUserCreated;
use App\Listeners\User\NotifyUserDeactivated;
use App\Listeners\User\NotifyUserPasswordReset;
use App\Listeners\User\NotifyUserRoleChanged;
use App\Listeners\User\NotifyUserUpdated;
use App\Listeners\Verification\NotifyStaffApplicationRejected;
use App\Listeners\Verification\NotifyStaffRevisionRequested;
use App\Listeners\Verification\NotifyStaffVerificationApproved;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    /**
     * @var array<class-string, array<int, class-string>>
     */
    protected $listen = [
        ApplicantCreated::class => [
            SendApplicantCreatedNotification::class,
        ],
        ApplicantUpdated::class => [
            SendApplicantUpdatedNotification::class,
        ],
        ApplicationCreated::class => [
            SendApplicationCreatedNotification::class,
        ],
        ApplicationUpdated::class => [
            SendApplicationUpdatedNotification::class,
        ],
        ApplicationSubmitted::class => [
            SendApplicationSubmittedNotification::class,
            SendApplicationSubmittedEmail::class,
        ],
        ApplicationVerificationApproved::class => [
            NotifyStaffVerificationApproved::class,
        ],
        ApplicationRevisionRequested::class => [
            NotifyStaffRevisionRequested::class,
        ],
        ApplicationRejectedAfterVerification::class => [
            NotifyStaffApplicationRejected::class,
        ],
        InvoiceCreated::class => [
            NotifyStaffInvoiceCreated::class,
        ],
        PaymentProofSubmitted::class => [
            NotifyStaffPaymentProofSubmitted::class,
        ],
        PaymentApproved::class => [
            NotifyStaffPaymentVerified::class,
        ],
        PaymentReuploadRequested::class => [
            NotifyStaffPaymentVerified::class,
        ],
        PaymentRejected::class => [
            NotifyStaffPaymentVerified::class,
        ],
        ApplicationApproved::class => [
            NotifyStaffApprovalDecision::class,
        ],
        ApplicationApprovalRejected::class => [
            NotifyStaffApprovalDecision::class,
        ],
        ApplicationReturnedToStage::class => [
            NotifyStaffApprovalDecision::class,
        ],
        CompletionSubmitted::class => [
            NotifyCompletionStatusChanged::class,
        ],
        CompletionRevisionRequested::class => [
            NotifyCompletionStatusChanged::class,
        ],
        CompletionApproved::class => [
            NotifyCompletionStatusChanged::class,
        ],
        CompletionRejected::class => [
            NotifyCompletionStatusChanged::class,
        ],
        UserCreated::class => [
            NotifyUserCreated::class,
        ],
        UserUpdated::class => [
            NotifyUserUpdated::class,
        ],
        UserPasswordReset::class => [
            NotifyUserPasswordReset::class,
        ],
        UserRoleChanged::class => [
            NotifyUserRoleChanged::class,
        ],
        UserActivated::class => [
            NotifyUserActivated::class,
        ],
        UserDeactivated::class => [
            NotifyUserDeactivated::class,
        ],
    ];

    public function boot(): void
    {
        parent::boot();
    }

    public function shouldDiscoverEvents(): bool
    {
        return false;
    }
}
