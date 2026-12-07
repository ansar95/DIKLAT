<?php

namespace App\Models\Magang;

use App\Models\BaseModel;
use App\Models\Magang\Concerns\FormatsFileSize;
use App\Models\User;
use App\Support\Enums\MagangPembayaranStatus;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu versi bukti pembayaran tagihan magang. Versi lama tidak dihapus maupun ditimpa.
 */
class MagangPembayaran extends BaseModel
{
    use FormatsFileSize;

    protected $table = 'magang_pembayaran';

    protected $fillable = [
        'tagihan_id',
        'version',
        'file_path',
        'original_name',
        'mime_type',
        'file_size',
        'transfer_date',
        'sender_bank',
        'sender_name',
        'transfer_amount',
        'notes',
        'status',
        'verification_notes',
        'submitted_by',
        'submitted_at',
        'verified_by',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'file_size' => 'integer',
            'transfer_date' => 'date',
            'transfer_amount' => 'decimal:2',
            'status' => MagangPembayaranStatus::class,
            'submitted_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    public function tagihan(): BelongsTo
    {
        return $this->belongsTo(MagangTagihan::class, 'tagihan_id');
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function formattedFileSize(): string
    {
        return $this->formatBytes($this->file_size);
    }

    public function formattedAmount(): string
    {
        return MagangTagihan::rupiah($this->transfer_amount);
    }

    public function isImage(): bool
    {
        return str_starts_with((string) $this->mime_type, 'image/');
    }

    public function isPdf(): bool
    {
        return $this->mime_type === 'application/pdf';
    }

    /**
     * Selisih nominal transfer terhadap tagihan (negatif = kurang bayar).
     */
    public function differenceFrom(mixed $invoiceAmount): float
    {
        return round((float) $this->transfer_amount - (float) $invoiceAmount, 2);
    }
}
