<?php

namespace App\Models;

use App\Models\Master\HospitalUnit;
use App\Support\Enums\CompletionStatus;
use App\Support\Enums\LetterType;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ActivityCompletion extends BaseModel
{
    protected $table = 'activity_completions';

    protected $fillable = [
        'application_id',
        'status',
        'start_date',
        'end_date',
        'title',
        'data_types',
        'implementation_notes',
        'statement_agreed',
        'statement_agreed_at',
        'data_revision_required',
        'revision_notes',
        'decision_notes',
        'version',
        'first_submitted_at',
        'submitted_at',
        'submitted_by',
        'verified_by',
        'verified_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => CompletionStatus::class,
            'start_date' => 'date',
            'end_date' => 'date',
            'statement_agreed' => 'boolean',
            'statement_agreed_at' => 'datetime',
            'data_revision_required' => 'boolean',
            'version' => 'integer',
            'first_submitted_at' => 'datetime',
            'submitted_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    public function hospitalUnits(): BelongsToMany
    {
        return $this->belongsToMany(HospitalUnit::class, 'activity_completion_hospital_unit')
            ->withTimestamps();
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ActivityCompletionDocument::class)->orderByDesc('version');
    }

    public function currentDocuments(): HasMany
    {
        return $this->hasMany(ActivityCompletionDocument::class)->where('is_current', true);
    }

    public function versions(): HasMany
    {
        return $this->hasMany(ActivityCompletionVersion::class)->orderByDesc('version');
    }

    public function letter(): HasOne
    {
        return $this->hasOne(IssuedLetter::class)->where('letter_type', LetterType::Completion->value);
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isEditableByApplicant(): bool
    {
        return $this->status?->isEditableByApplicant() ?? true;
    }

    public function isAwaitingVerification(): bool
    {
        return $this->status === CompletionStatus::AwaitingVerification;
    }

    public function isRevision(): bool
    {
        return $this->status === CompletionStatus::RevisionRequired;
    }

    public function periodLabel(): string
    {
        if (! $this->start_date && ! $this->end_date) {
            return '—';
        }

        return ($this->start_date?->format('d/m/Y') ?? '—').' — '.($this->end_date?->format('d/m/Y') ?? '—');
    }
}
