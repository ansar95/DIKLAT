<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentProofVersion extends BaseModel
{
    protected $table = 'payment_proof_versions';

    protected $fillable = [
        'payment_submission_id',
        'version_number',
        'transfer_date',
        'sender_bank',
        'sender_account_name',
        'transfer_amount',
        'notes',
        'proof_path',
        'proof_original_name',
        'proof_mime_type',
        'proof_size',
        'archived_reason',
        'uploaded_at',
    ];

    protected function casts(): array
    {
        return [
            'version_number' => 'integer',
            'transfer_date' => 'date',
            'transfer_amount' => 'decimal:2',
            'proof_size' => 'integer',
            'uploaded_at' => 'datetime',
        ];
    }

    public function paymentSubmission(): BelongsTo
    {
        return $this->belongsTo(PaymentSubmission::class);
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
}
