<?php

namespace App\Models;

use App\Models\Master\ServiceRequirement;
use App\Support\Enums\DocumentVerificationStatus;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityCompletionDocument extends BaseModel
{
    protected $table = 'activity_completion_documents';

    protected $fillable = [
        'activity_completion_id',
        'service_requirement_id',
        'version',
        'is_current',
        'original_name',
        'file_path',
        'mime_type',
        'file_size',
        'verification_status',
        'verification_notes',
        'verified_by',
        'verified_at',
        'uploaded_by',
    ];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'is_current' => 'boolean',
            'file_size' => 'integer',
            'verification_status' => DocumentVerificationStatus::class,
            'verified_at' => 'datetime',
        ];
    }

    public function completion(): BelongsTo
    {
        return $this->belongsTo(ActivityCompletion::class, 'activity_completion_id');
    }

    public function requirement(): BelongsTo
    {
        return $this->belongsTo(ServiceRequirement::class, 'service_requirement_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function url(): ?string
    {
        if (blank($this->file_path)) {
            return null;
        }

        return '/storage/'.ltrim($this->file_path, '/');
    }

    public function formattedSize(): string
    {
        $bytes = (int) $this->file_size;
        if ($bytes <= 0) {
            return '—';
        }

        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1).' MB';
        }

        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1).' KB';
        }

        return $bytes.' B';
    }

    public function isImage(): bool
    {
        return str_starts_with((string) $this->mime_type, 'image/');
    }

    public function isPdf(): bool
    {
        return $this->mime_type === 'application/pdf'
            || str_ends_with(strtolower((string) $this->original_name), '.pdf');
    }

    public function isPending(): bool
    {
        return ($this->verification_status ?? DocumentVerificationStatus::Pending) === DocumentVerificationStatus::Pending;
    }

    public function needsRevision(): bool
    {
        return $this->verification_status === DocumentVerificationStatus::RevisionRequired;
    }

    public function isApproved(): bool
    {
        return $this->verification_status === DocumentVerificationStatus::Approved;
    }

    public function isRejected(): bool
    {
        return $this->verification_status === DocumentVerificationStatus::Rejected;
    }
}
