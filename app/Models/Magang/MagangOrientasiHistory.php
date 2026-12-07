<?php

namespace App\Models\Magang;

use App\Models\BaseModel;
use App\Models\User;
use App\Support\Enums\MagangOrientasiEvent;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Log aktivitas jadwal orientasi magang (append-only).
 */
class MagangOrientasiHistory extends BaseModel
{
    protected $table = 'magang_orientasi_histories';

    protected $dateFormat = 'Y-m-d H:i:s.u';

    protected $fillable = [
        'orientasi_id',
        'peserta_id',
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
            'event' => MagangOrientasiEvent::class,
            'changes' => 'array',
            'occurred_at' => 'datetime',
        ];
    }

    public function orientasi(): BelongsTo
    {
        return $this->belongsTo(MagangOrientasi::class, 'orientasi_id')->withTrashed();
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
