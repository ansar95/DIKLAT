<?php

namespace App\Models;

use App\Models\Master\LetterTemplate;
use App\Models\Master\Signatory;
use App\Support\Enums\IssuedLetterStatus;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IssuedLetter extends BaseModel
{
    protected $table = 'issued_letters';

    protected $fillable = [
        'application_id',
        'letter_template_id',
        'signatory_id',
        'approval_id',
        'letter_number',
        'verification_uuid',
        'body_html',
        'pdf_path',
        'qr_path',
        'status',
        'issued_at',
        'issued_by',
        'emailed_at',
        'download_count',
    ];

    protected function casts(): array
    {
        return [
            'status' => IssuedLetterStatus::class,
            'issued_at' => 'datetime',
            'emailed_at' => 'datetime',
            'download_count' => 'integer',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(LetterTemplate::class, 'letter_template_id');
    }

    public function signatory(): BelongsTo
    {
        return $this->belongsTo(Signatory::class);
    }

    public function approval(): BelongsTo
    {
        return $this->belongsTo(ApplicationApproval::class, 'approval_id');
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function pdfUrl(): ?string
    {
        if (blank($this->pdf_path) || blank($this->id)) {
            return null;
        }

        // Served via authenticated app route (not raw /storage) so preview/download
        // works regardless of host/symlink issues.
        return route('letters.preview', $this);
    }

    public function downloadUrl(): ?string
    {
        if (blank($this->pdf_path) || blank($this->id)) {
            return null;
        }

        return route('letters.download', $this);
    }

    public function qrUrl(): ?string
    {
        if (blank($this->qr_path)) {
            return null;
        }

        return '/storage/'.ltrim($this->qr_path, '/');
    }

    public function verificationUrl(): string
    {
        return route('letters.verify', $this->verification_uuid);
    }

    public function isValid(): bool
    {
        return $this->status === IssuedLetterStatus::Valid;
    }
}
