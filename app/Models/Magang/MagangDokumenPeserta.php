<?php

namespace App\Models\Magang;

use App\Models\BaseModel;
use App\Models\Magang\Concerns\FormatsFileSize;
use App\Models\Master\ServiceRequirement;
use App\Models\User;
use App\Support\Enums\MagangDokumenStatus;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MagangDokumenPeserta extends BaseModel
{
    use FormatsFileSize;

    protected $table = 'magang_dokumen_peserta';

    protected $fillable = [
        'peserta_id',
        'service_requirement_id',
        'original_name',
        'file_path',
        'mime_type',
        'file_size',
        'version',
        'is_current',
        'status',
        'verification_notes',
        'verified_by',
        'verified_at',
        'uploaded_by',
        'uploaded_at',
    ];

    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
            'version' => 'integer',
            'is_current' => 'boolean',
            'status' => MagangDokumenStatus::class,
            'verified_at' => 'datetime',
            'uploaded_at' => 'datetime',
        ];
    }

    public function peserta(): BelongsTo
    {
        return $this->belongsTo(MagangPeserta::class, 'peserta_id');
    }

    public function persyaratan(): BelongsTo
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

    public function formattedFileSize(): string
    {
        return $this->formatBytes($this->file_size);
    }

    public function isImage(): bool
    {
        return str_starts_with((string) $this->mime_type, 'image/');
    }

    public function isPdf(): bool
    {
        return $this->mime_type === 'application/pdf';
    }

    public function statusOrPending(): MagangDokumenStatus
    {
        return $this->status ?? MagangDokumenStatus::Pending;
    }
}
