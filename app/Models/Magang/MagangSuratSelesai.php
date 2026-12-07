<?php

namespace App\Models\Magang;

use App\Models\BaseModel;
use App\Models\Master\LetterTemplate;
use App\Models\Master\Signatory;
use App\Models\User;
use App\Support\Enums\MagangSuratSelesaiStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Surat Keterangan Selesai Magang. Setelah terbit, seluruh data surat dibaca dari snapshot
 * (data_snapshot, penandatangan_snapshot, body_html, file_path) agar tidak berubah mengikuti master.
 */
class MagangSuratSelesai extends BaseModel
{
    protected $table = 'magang_surat_selesai';

    protected $fillable = [
        'uuid',
        'magang_peserta_id',
        'active_key',
        'version',
        'replaces_id',
        'replaced_by_id',
        'reissue_reason',
        'jenis_surat',
        'nomor_surat',
        'tanggal_surat',
        'template_id',
        'template_name',
        'template_version',
        'penandatangan_id',
        'penandatangan_snapshot',
        'data_snapshot',
        'body_html',
        'tanggal_mulai',
        'tanggal_selesai',
        'total_durasi_hari',
        'nilai_akhir',
        'predikat',
        'status',
        'file_path',
        'qr_path',
        'verification_url',
        'issued_at',
        'issued_by',
        'emailed_at',
        'download_count',
        'verification_count',
        'last_verified_at',
        'cancelled_at',
        'cancelled_by',
        'cancel_reason',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'tanggal_surat' => 'date',
            'penandatangan_snapshot' => 'array',
            'data_snapshot' => 'array',
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'total_durasi_hari' => 'integer',
            'nilai_akhir' => 'float',
            'status' => MagangSuratSelesaiStatus::class,
            'issued_at' => 'datetime',
            'emailed_at' => 'datetime',
            'download_count' => 'integer',
            'verification_count' => 'integer',
            'last_verified_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function peserta(): BelongsTo
    {
        return $this->belongsTo(MagangPeserta::class, 'magang_peserta_id');
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(LetterTemplate::class, 'template_id')->withTrashed();
    }

    public function penandatangan(): BelongsTo
    {
        return $this->belongsTo(Signatory::class, 'penandatangan_id')->withTrashed();
    }

    public function replaces(): BelongsTo
    {
        return $this->belongsTo(self::class, 'replaces_id');
    }

    public function replacedBy(): BelongsTo
    {
        return $this->belongsTo(self::class, 'replaced_by_id');
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(MagangSuratSelesaiHistory::class, 'surat_id')
            ->orderBy('occurred_at')
            ->orderBy('created_at');
    }

    public function isIssued(): bool
    {
        return $this->status === MagangSuratSelesaiStatus::Issued;
    }

    public function isCancelled(): bool
    {
        return $this->status === MagangSuratSelesaiStatus::Cancelled;
    }

    public function isPending(): bool
    {
        return $this->status?->isPending() === true;
    }

    public function hasPdf(): bool
    {
        return filled($this->file_path);
    }

    public function signatoryName(): string
    {
        return (string) ($this->penandatangan_snapshot['name'] ?? $this->penandatangan?->name ?? '—');
    }

    public function signatoryPosition(): string
    {
        return (string) ($this->penandatangan_snapshot['position'] ?? $this->penandatangan?->position ?? '—');
    }

    /**
     * Nilai snapshot data surat, mis. snapshot('nama_institusi').
     */
    public function snapshot(string $key, mixed $default = null): mixed
    {
        return data_get($this->data_snapshot, $key, $default);
    }

    public function periodLabel(): string
    {
        if (! $this->tanggal_mulai || ! $this->tanggal_selesai) {
            return '—';
        }

        return MagangPenempatan::formatRange($this->tanggal_mulai, $this->tanggal_selesai);
    }

    public function downloadFilename(): string
    {
        return 'Surat-Keterangan-Selesai-Magang-'.str_replace(['/', '\\', ' '], '-', (string) ($this->nomor_surat ?? $this->uuid)).'.pdf';
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('magang_surat_selesai.status', '!=', MagangSuratSelesaiStatus::Cancelled->value);
    }

    public function scopeIssued(Builder $query): Builder
    {
        return $query->where('magang_surat_selesai.status', MagangSuratSelesaiStatus::Issued->value);
    }
}
