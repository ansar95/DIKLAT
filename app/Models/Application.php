<?php

namespace App\Models;

use App\Models\Master\HospitalUnit;
use App\Models\Master\Service;
use App\Support\Enums\ApplicationStatus;
use App\Support\Enums\ApplicationType;
use App\Support\Enums\LetterType;
use Database\Factories\ApplicationFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

class Application extends BaseModel
{
    /** @use HasFactory<ApplicationFactory> */
    use HasFactory;

    protected $table = 'applications';

    protected $fillable = [
        'registration_number',
        'applicant_id',
        'service_id',
        'type',
        'status',
        'title',
        'start_date',
        'end_date',
        'form_data',
        'submitted_at',
        'sla_due_at',
        'verification_started_at',
        'verification_completed_at',
        'verified_by',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'type' => ApplicationType::class,
            'status' => ApplicationStatus::class,
            'start_date' => 'date',
            'end_date' => 'date',
            'form_data' => 'array',
            'submitted_at' => 'datetime',
            'sla_due_at' => 'datetime',
            'verification_started_at' => 'datetime',
            'verification_completed_at' => 'datetime',
        ];
    }

    protected static function newFactory(): ApplicationFactory
    {
        return ApplicationFactory::new();
    }

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(Applicant::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function hospitalUnits(): BelongsToMany
    {
        return $this->belongsToMany(HospitalUnit::class, 'application_hospital_unit')
            ->withTimestamps();
    }

    public function members(): HasMany
    {
        return $this->hasMany(ApplicationMember::class)->orderBy('sort_order');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ApplicationDocument::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(ApplicationActivity::class)->latest('occurred_at');
    }

    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class);
    }

    public function paymentSubmission(): HasOne
    {
        return $this->hasOne(PaymentSubmission::class);
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(ApplicationApproval::class)->latest('decided_at');
    }

    public function latestApproval(): HasOne
    {
        return $this->hasOne(ApplicationApproval::class)->latestOfMany('decided_at');
    }

    public function issuedLetter(): HasOne
    {
        return $this->hasOne(IssuedLetter::class)->where('letter_type', LetterType::Permit->value);
    }

    public function completionLetter(): HasOne
    {
        return $this->hasOne(IssuedLetter::class)->where('letter_type', LetterType::Completion->value);
    }

    public function activityCompletion(): HasOne
    {
        return $this->hasOne(ActivityCompletion::class);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        return $query->where(function (Builder $builder) use ($term): void {
            $builder->where('registration_number', 'like', "%{$term}%")
                ->orWhere('title', 'like', "%{$term}%")
                ->orWhereHas('applicant', fn (Builder $q) => $q->where('full_name', 'like', "%{$term}%"));
        });
    }

    public function scopeOfStatus(Builder $query, ?string $status): Builder
    {
        if (blank($status)) {
            return $query;
        }

        return $query->where('status', $status);
    }

    public function scopeOfType(Builder $query, ?string $type): Builder
    {
        if (blank($type)) {
            return $query;
        }

        return $query->where('type', $type);
    }

    public function isDraft(): bool
    {
        return $this->status === ApplicationStatus::Draft;
    }

    public function isOwnedBy(User $user): bool
    {
        $applicantId = $user->applicant?->id;

        return $applicantId !== null && (string) $this->applicant_id === (string) $applicantId;
    }

    public function isResearch(): bool
    {
        return $this->type === ApplicationType::ResearchPermit;
    }

    public function isDataCollection(): bool
    {
        return $this->type === ApplicationType::DataCollectionPermit;
    }

    public function isPermitIssued(): bool
    {
        return (bool) $this->status?->isPermitIssued();
    }

    public function canConfirmCompletion(): bool
    {
        return (bool) $this->status?->isAwaitingCompletionInput() && $this->issuedLetter !== null;
    }

    public function activityTypeLabel(): string
    {
        return $this->isDataCollection() ? 'Pengambilan Data' : 'Penelitian';
    }

    public function slaLabel(): string
    {
        if (! $this->sla_due_at) {
            return $this->isDraft() ? '—' : 'Belum ditetapkan';
        }

        /** @var Carbon $due */
        $due = $this->sla_due_at;

        if ($this->isPermitIssued()) {
            return 'Selesai';
        }

        if ($due->isPast()) {
            return 'Terlambat '.$due->diffForHumans(now(), true);
        }

        return 'Sisa '.$due->diffForHumans(now(), true);
    }

    public function slaTone(): string
    {
        if (! $this->sla_due_at || $this->isDraft()) {
            return 'gray';
        }

        if ($this->isPermitIssued()) {
            return 'success';
        }

        if ($this->sla_due_at->isPast()) {
            return 'danger';
        }

        if ($this->sla_due_at->diffInDays(now()) <= 2) {
            return 'warning';
        }

        return 'info';
    }

    public function displayNumber(): string
    {
        return $this->registration_number ?: 'DRAFT';
    }

    public function waitingDurationLabel(): string
    {
        $from = $this->submitted_at ?? $this->created_at;
        if (! $from) {
            return '—';
        }

        return $from->diffForHumans(now(), true);
    }
}
