<?php

namespace App\Models\Magang;

use App\Models\BaseModel;
use App\Models\User;
use App\Support\Enums\MagangPenilaianAkhirEvent;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MagangPenilaianAkhirHistory extends BaseModel
{
    protected $table = 'magang_penilaian_akhir_histories';

    protected $dateFormat = 'Y-m-d H:i:s.u';

    protected $fillable = [
        'penilaian_id',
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
            'event' => MagangPenilaianAkhirEvent::class,
            'changes' => 'array',
            'occurred_at' => 'datetime',
        ];
    }

    public function penilaian(): BelongsTo
    {
        return $this->belongsTo(MagangPenilaianAkhir::class, 'penilaian_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
