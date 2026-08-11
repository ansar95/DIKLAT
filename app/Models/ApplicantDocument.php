<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class ApplicantDocument extends BaseModel
{
    protected $table = 'applicant_documents';

    protected $fillable = [
        'applicant_id',
        'name',
        'disk',
        'path',
        'mime_type',
        'size_kb',
        'category',
    ];

    protected function casts(): array
    {
        return [
            'size_kb' => 'integer',
        ];
    }

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(Applicant::class);
    }

    public function url(): ?string
    {
        if (blank($this->path)) {
            return null;
        }

        return Storage::disk($this->disk ?: 'public')->url($this->path);
    }
}
