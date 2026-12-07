<?php

namespace App\Models\Magang;

use App\Models\BaseModel;
use App\Models\User;
use App\Support\Enums\MagangSeminarEvent;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Log aktivitas seminar magang (append-only): pilihan, pengajuan, verifikasi, jadwal, kehadiran, penyelesaian.
 */
class MagangSeminarHistory extends BaseModel
{
    protected $table = 'magang_seminar_histories';

    protected $dateFormat = 'Y-m-d H:i:s.u';

    protected $fillable = [
        'peserta_id',
        'pengajuan_id',
        'jadwal_id',
        'event',
        'subject',
        'notes',
        'changes',
        'actor_id',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'event' => MagangSeminarEvent::class,
            'changes' => 'array',
            'occurred_at' => 'datetime',
        ];
    }

    public function peserta(): BelongsTo
    {
        return $this->belongsTo(MagangPeserta::class, 'peserta_id');
    }

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(MagangSeminarPengajuan::class, 'pengajuan_id')->withTrashed();
    }

    public function jadwal(): BelongsTo
    {
        return $this->belongsTo(MagangSeminarJadwal::class, 'jadwal_id')->withTrashed();
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
