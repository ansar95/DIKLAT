<?php

namespace App\Models;

use App\Models\Master\Campus;
use App\Models\Master\EducationLevel;
use App\Models\Master\Major;
use App\Models\Master\StudyProgram;
use App\Support\Enums\Gender;
use Database\Factories\ApplicantFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Applicant extends BaseModel
{
    /** @use HasFactory<ApplicantFactory> */
    use HasFactory;

    protected $table = 'applicants';

    protected $fillable = [
        'full_name',
        'nim',
        'birth_place',
        'birth_date',
        'gender',
        'domicile_address',
        'identity_address',
        'campus_id',
        'education_level_id',
        'study_program_id',
        'major_id',
        'email',
        'phone',
        'photo_path',
        'is_active',
        'internal_notes',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'gender' => Gender::class,
            'is_active' => 'boolean',
        ];
    }

    protected static function newFactory(): ApplicantFactory
    {
        return ApplicantFactory::new();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function campus(): BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }

    public function educationLevel(): BelongsTo
    {
        return $this->belongsTo(EducationLevel::class);
    }

    public function studyProgram(): BelongsTo
    {
        return $this->belongsTo(StudyProgram::class);
    }

    public function major(): BelongsTo
    {
        return $this->belongsTo(Major::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(ApplicantActivity::class)->latest('occurred_at');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ApplicantDocument::class)->latest();
    }

    public function loginHistories(): HasMany
    {
        return $this->hasMany(ApplicantLoginHistory::class)->latest('logged_in_at');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class)->latest();
    }

    public function paymentSubmissions(): HasMany
    {
        return $this->hasMany(PaymentSubmission::class)->latest('submitted_at');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        return $query->where(function (Builder $builder) use ($term): void {
            $builder->where('full_name', 'like', "%{$term}%")
                ->orWhere('nim', 'like', "%{$term}%")
                ->orWhere('email', 'like', "%{$term}%")
                ->orWhere('phone', 'like', "%{$term}%");
        });
    }

    public function photoUrl(): ?string
    {
        if (blank($this->photo_path)) {
            return null;
        }

        return '/storage/'.ltrim($this->photo_path, '/');
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim($this->full_name)) ?: [];
        $initials = collect($parts)
            ->filter()
            ->take(2)
            ->map(fn (string $part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('');

        return $initials !== '' ? $initials : 'PM';
    }
}
