<?php

namespace App\Models\Magang;

use App\Models\BaseModel;
use App\Models\User;
use App\Support\Enums\MagangPenempatanEvent;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Log aktivitas penempatan magang (append-only), termasuk data sebelum/sesudah perubahan.
 */
class MagangPenempatanHistory extends BaseModel
{
    protected $table = 'magang_penempatan_histories';

    protected $dateFormat = 'Y-m-d H:i:s.u';

    protected $fillable = [
        'penempatan_id',
        'peserta_id',
        'event',
        'subject',
        'notes',
        'changes',
        'batch_id',
        'actor_id',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'event' => MagangPenempatanEvent::class,
            'changes' => 'array',
            'occurred_at' => 'datetime',
        ];
    }

    public function penempatan(): BelongsTo
    {
        return $this->belongsTo(MagangPenempatan::class, 'penempatan_id')->withTrashed();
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
