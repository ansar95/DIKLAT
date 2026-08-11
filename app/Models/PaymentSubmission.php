<?php

namespace App\Models;

use App\Support\Enums\PaymentSubmissionStatus;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PaymentSubmission extends BaseModel
{
    protected $table = 'payment_submissions';

    protected $fillable = [
        'invoice_id',
        'application_id',
        'applicant_id',
        'transfer_date',
        'sender_bank',
        'sender_account_name',
        'transfer_amount',
        'notes',
        'verification_notes',
        'proof_path',
        'proof_original_name',
        'proof_mime_type',
        'proof_size',
        'status',
        'verified_by',
        'verified_at',
        'current_version',
        'submitted_at',
    ];

    protected function casts(): array
    {
        return [
            'transfer_date' => 'date',
            'transfer_amount' => 'decimal:2',
            'proof_size' => 'integer',
            'status' => PaymentSubmissionStatus::class,
            'verified_at' => 'datetime',
            'current_version' => 'integer',
            'submitted_at' => 'datetime',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(Applicant::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(PaymentProofVersion::class)->orderByDesc('version_number');
    }

    public function proofUrl(): ?string
    {
        if (blank($this->proof_path)) {
            return null;
        }

        return '/storage/'.ltrim($this->proof_path, '/');
    }

    public function formattedAmount(): string
    {
        return 'Rp '.number_format((float) $this->transfer_amount, 0, ',', '.');
    }

    public function formattedProofSize(): string
    {
        $bytes = (int) $this->proof_size;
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
        return str_starts_with((string) $this->proof_mime_type, 'image/');
    }

    public function isPdf(): bool
    {
        return $this->proof_mime_type === 'application/pdf'
            || str_ends_with(strtolower((string) $this->proof_original_name), '.pdf');
    }

    public function isEditable(): bool
    {
        return $this->status?->isEditable() ?? false;
    }

    public function isAwaitingVerification(): bool
    {
        return $this->status === PaymentSubmissionStatus::AwaitingVerification;
    }

    public function allowsReuploadOnly(): bool
    {
        return $this->status === PaymentSubmissionStatus::ReuploadRequired;
    }
}
