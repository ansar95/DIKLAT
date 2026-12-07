<?php

namespace App\Models\Magang;

use App\Models\BaseModel;
use App\Models\User;
use App\Support\Enums\MagangDataStatus;
use App\Support\Enums\MagangDokumenStatus;
use App\Support\Enums\MagangHistoryEvent;
use App\Support\Enums\MagangPesertaStatus;
use App\Support\Enums\MagangTagihanStatus;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Histori verifikasi & aktivitas pendaftaran peserta magang (append-only).
 */
class MagangVerifikasiHistory extends BaseModel
{
    protected $table = 'magang_verifikasi_histories';

    /**
     * Presisi mikrodetik agar urutan event dalam satu detik yang sama tetap terjaga.
     */
    protected $dateFormat = 'Y-m-d H:i:s.u';

    protected $fillable = [
        'peserta_id',
        'dokumen_id',
        'tagihan_id',
        'event',
        'subject',
        'previous_status',
        'new_status',
        'notes',
        'actor_id',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'event' => MagangHistoryEvent::class,
            'occurred_at' => 'datetime',
        ];
    }

    public function peserta(): BelongsTo
    {
        return $this->belongsTo(MagangPeserta::class, 'peserta_id');
    }

    public function dokumen(): BelongsTo
    {
        return $this->belongsTo(MagangDokumenPeserta::class, 'dokumen_id')->withTrashed();
    }

    public function tagihan(): BelongsTo
    {
        return $this->belongsTo(MagangTagihan::class, 'tagihan_id')->withTrashed();
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    /**
     * Label status baru yang mudah dibaca, apa pun jenis statusnya.
     */
    public function newStatusLabel(): ?string
    {
        return $this->statusLabel($this->new_status);
    }

    public function previousStatusLabel(): ?string
    {
        return $this->statusLabel($this->previous_status);
    }

    protected function statusLabel(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if ($this->event?->isPayment()) {
            return MagangTagihanStatus::tryFrom($value)?->label() ?? $value;
        }

        return match ($this->event) {
            MagangHistoryEvent::DocumentVerified, MagangHistoryEvent::DocumentUploaded => MagangDokumenStatus::tryFrom($value)?->label(),
            MagangHistoryEvent::DataVerified => MagangDataStatus::tryFrom($value)?->label(),
            default => MagangPesertaStatus::tryFrom($value)?->label(),
        } ?? $value;
    }
}
