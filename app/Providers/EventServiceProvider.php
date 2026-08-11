<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    /**
     * @var array<class-string, array<int, class-string>>
     */
    protected $listen = [
        \App\Events\Applicant\ApplicantCreated::class => [
            \App\Listeners\Applicant\SendApplicantCreatedNotification::class,
        ],
        \App\Events\Applicant\ApplicantUpdated::class => [
            \App\Listeners\Applicant\SendApplicantUpdatedNotification::class,
        ],
        \App\Events\Application\ApplicationCreated::class => [
            \App\Listeners\Application\SendApplicationCreatedNotification::class,
        ],
        \App\Events\Application\ApplicationUpdated::class => [
            \App\Listeners\Application\SendApplicationUpdatedNotification::class,
        ],
        \App\Events\Application\ApplicationSubmitted::class => [
            \App\Listeners\Application\SendApplicationSubmittedNotification::class,
            \App\Listeners\Application\SendApplicationSubmittedEmail::class,
        ],
        \App\Events\Verification\ApplicationVerificationApproved::class => [
            \App\Listeners\Verification\NotifyStaffVerificationApproved::class,
        ],
        \App\Events\Verification\ApplicationRevisionRequested::class => [
            \App\Listeners\Verification\NotifyStaffRevisionRequested::class,
        ],
        \App\Events\Verification\ApplicationRejectedAfterVerification::class => [
            \App\Listeners\Verification\NotifyStaffApplicationRejected::class,
        ],
        \App\Events\Tariff\InvoiceCreated::class => [
            \App\Listeners\Tariff\NotifyStaffInvoiceCreated::class,
        ],
        \App\Events\Payment\PaymentProofSubmitted::class => [
            \App\Listeners\Payment\NotifyStaffPaymentProofSubmitted::class,
        ],
        \App\Events\Payment\PaymentApproved::class => [
            \App\Listeners\Payment\NotifyStaffPaymentVerified::class,
        ],
        \App\Events\Payment\PaymentReuploadRequested::class => [
            \App\Listeners\Payment\NotifyStaffPaymentVerified::class,
        ],
        \App\Events\Payment\PaymentRejected::class => [
            \App\Listeners\Payment\NotifyStaffPaymentVerified::class,
        ],
        \App\Events\Approval\ApplicationApproved::class => [
            \App\Listeners\Approval\NotifyStaffApprovalDecision::class,
        ],
        \App\Events\Approval\ApplicationApprovalRejected::class => [
            \App\Listeners\Approval\NotifyStaffApprovalDecision::class,
        ],
        \App\Events\Approval\ApplicationReturnedToStage::class => [
            \App\Listeners\Approval\NotifyStaffApprovalDecision::class,
        ],
        \App\Events\User\UserCreated::class => [
            \App\Listeners\User\NotifyUserCreated::class,
        ],
        \App\Events\User\UserUpdated::class => [
            \App\Listeners\User\NotifyUserUpdated::class,
        ],
        \App\Events\User\UserPasswordReset::class => [
            \App\Listeners\User\NotifyUserPasswordReset::class,
        ],
        \App\Events\User\UserRoleChanged::class => [
            \App\Listeners\User\NotifyUserRoleChanged::class,
        ],
        \App\Events\User\UserActivated::class => [
            \App\Listeners\User\NotifyUserActivated::class,
        ],
        \App\Events\User\UserDeactivated::class => [
            \App\Listeners\User\NotifyUserDeactivated::class,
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
