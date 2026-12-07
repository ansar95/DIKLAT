<?php

namespace App\Models\Magang;

use App\Models\BaseModel;
use App\Models\User;
use App\Support\Enums\MagangSuratSelesaiEvent;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Jejak audit Surat Keterangan Selesai Magang (append-only): draft, preview, terbit, unduh, cetak, email,
 * verifikasi publik, penerbitan ulang, dan pembatalan.
 */
class MagangSuratSelesaiHistory extends BaseModel
{
    protected $table = 'magang_surat_selesai_histories';

    protected $dateFormat = 'Y-m-d H:i:s.u';

    protected $fillable = [
        'surat_id',
        'peserta_id',
        'event',
        'subject',
        'notes',
        'changes',
        'ip_address',
        'user_agent',
        'actor_id',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'event' => MagangSuratSelesaiEvent::class,
            'changes' => 'array',
            'occurred_at' => 'datetime',
        ];
    }

    public function surat(): BelongsTo
    {
        return $this->belongsTo(MagangSuratSelesai::class, 'surat_id')->withTrashed();
    }

    public function peserta(): BelongsTo
    {
        return $this->belongsTo(MagangPeserta::class, 'peserta_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
